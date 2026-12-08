<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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

        $this->writeEnvironment($data);
        Artisan::call('config:clear');
        Artisan::call('migrate', ['--force' => true]);
        DB::purge();
        DB::table('users')->insert([
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => Hash::make($data['admin_password']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (file_put_contents($this->lockPath, 'installed ' . now()->toIso8601String(), LOCK_EX) === false) {
            throw new \RuntimeException('Instalação concluída, mas não foi possível bloquear o instalador. Restrinja o acesso imediatamente.');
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
            'APP_URL' => request()->getSchemeAndHttpHost(),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ];
        foreach ($values as $key => $value) {
            $encoded = '"' . addcslashes((string) $value, "\\\"\n\r") . '"';
            $pattern = '/^' . preg_quote($key, '/') . '=.*/m';
            if (preg_match($pattern, $contents)) {
                $contents = preg_replace($pattern, $key . '=' . $encoded, $contents, 1);
            } else {
                $contents .= "\n" . $key . '=' . $encoded;
            }
        }
        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Não foi possível gravar a configuração .env.');
        }
    }
}
