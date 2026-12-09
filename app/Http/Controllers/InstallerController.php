<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InstallerController
{
    private string $lockPath;

    public function __construct()
    {
        $this->lockPath = storage_path('app/installed.lock');
    }

    public function index()
    {
        abort_if(is_file($this->lockPath), 404);

        $requirements = [
            'PHP 8.3+' => PHP_VERSION_ID >= 80300,
            'PDO' => extension_loaded('pdo'),
            'PDO MySQL' => extension_loaded('pdo_mysql'),
            'OpenSSL' => extension_loaded('openssl'),
            'Mbstring' => extension_loaded('mbstring'),
            'Fileinfo' => extension_loaded('fileinfo'),
            'cURL' => extension_loaded('curl'),
            'ZIP' => extension_loaded('zip'),
            'Sodium' => extension_loaded('sodium'),
            'Storage gravável' => is_writable(storage_path()),
            'Raiz gravável durante instalação' => is_writable(base_path()),
        ];

        return view('installer', compact('requirements'));
    }

    public function install(Request $request)
    {
        abort_if(is_file($this->lockPath), 404);

        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'db_host' => ['required', 'string', 'max:190'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:100'],
            'db_username' => ['required', 'string', 'max:100'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:190'],
            'admin_password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        try {
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.host' => $data['db_host'],
                'database.connections.mysql.port' => (string) $data['db_port'],
                'database.connections.mysql.database' => $data['db_database'],
                'database.connections.mysql.username' => $data['db_username'],
                'database.connections.mysql.password' => $data['db_password'] ?? '',
            ]);
            DB::purge('mysql');
            DB::connection('mysql')->getPdo();
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['database' => 'Não foi possível conectar ao banco com esses dados. Confira host, banco, usuário e senha.']);
        }

        $environmentPath = base_path('.env');
        $previousEnvironment = is_file($environmentPath) ? file_get_contents($environmentPath) : null;
        if ($previousEnvironment === false) {
            throw new \RuntimeException('Não foi possível ler a configuração .env atual.');
        }
        if (! is_dir(dirname($this->lockPath)) && ! @mkdir(dirname($this->lockPath), 0750, true) && ! is_dir(dirname($this->lockPath))) {
            throw new \RuntimeException('Não foi possível preparar o diretório privado de instalação.');
        }
        $lockHandle = @fopen($this->lockPath, 'x');
        if ($lockHandle === false) {
            abort(409, 'A instalação já está em andamento ou foi concluída.');
        }
        fwrite($lockHandle, 'installing ' . now()->toIso8601String());
        fflush($lockHandle);
        fclose($lockHandle);
        @chmod($this->lockPath, 0600);

        try {
            $existingAppKey = (string) config('app.key');
            $decodedAppKey = str_starts_with($existingAppKey, 'base64:')
                ? base64_decode(substr($existingAppKey, 7), true)
                : $existingAppKey;
            $data['app_key'] = is_string($decodedAppKey) && strlen($decodedAppKey) === 32
                ? $existingAppKey
                : 'base64:' . base64_encode(random_bytes(32));
            $this->writeEnvironment($data);
            Artisan::call('config:clear');
            DB::purge('mysql');
            Artisan::call('migrate', ['--force' => true]);
            DB::purge();
            DB::table('users')->insert([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (file_put_contents($this->lockPath, 'installed ' . now()->toIso8601String(), LOCK_EX) === false) {
                // The exclusive lock already exists, so keep installation blocked even if its status text cannot be updated.
                Log::warning('RZKStore installed, but the installer lock status could not be updated.');
            }
        } catch (\Throwable $exception) {
            @unlink($this->lockPath);
            if ($previousEnvironment === null) {
                @unlink($environmentPath);
            } else {
                try {
                    $this->writeEnvironmentContents($environmentPath, $previousEnvironment);
                } catch (\Throwable $restoreException) {
                    report($restoreException);
                }
            }
            Artisan::call('config:clear');
            DB::purge();
            report($exception);
            throw ValidationException::withMessages(['installation' => 'A instalação não foi concluída. Confira os requisitos e permissões e tente novamente.']);
        }

        return redirect('/')->with('status', 'Instalação concluída. O instalador foi bloqueado.');
    }

    private function writeEnvironment(array $data): void
    {
        $path = base_path('.env');
        $contents = file_exists($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));
        $values = [
            'APP_NAME' => $data['app_name'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_KEY' => $data['app_key'],
            'APP_URL' => request()->getSchemeAndHttpHost(),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ];
        foreach ($values as $key => $value) {
            $pattern = '/^' . preg_quote($key, '/') . '=.*/m';
            $encoded = '"' . addcslashes((string) $value, "\\\"\n\r") . '"';
            if (preg_match($pattern, $contents)) {
                $contents = preg_replace_callback($pattern, static fn (): string => $key . '=' . $encoded, $contents, 1);
            } else {
                $contents .= "\n" . $key . '=' . $encoded;
            }
        }
        $this->writeEnvironmentContents($path, $contents);
    }

    private function writeEnvironmentContents(string $path, string $contents): void
    {
        $temporaryPath = tempnam(dirname($path), '.env-install-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Não foi possível preparar a gravação segura do .env.');
        }

        try {
            if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false) {
                throw new \RuntimeException('Não foi possível gravar a configuração .env.');
            }
            @chmod($temporaryPath, 0600);
            if (! rename($temporaryPath, $path)) {
                throw new \RuntimeException('Não foi possível substituir a configuração .env.');
            }
            @chmod($path, 0600);
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }
}
