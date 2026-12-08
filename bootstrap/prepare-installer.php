<?php

declare(strict_types=1);

// The first HTTP request must have a stable Laravel key and file-backed state
// before the installer can render its form and establish a CSRF session.
$basePath = dirname(__DIR__);
$installedLock = $basePath . '/storage/app/installed.lock';

if (is_file($installedLock)) {
    return;
}

$environmentPath = $basePath . '/.env';
$lockPath = $basePath . '/storage/app/.installer-environment.lock';
$lockHandle = @fopen($lockPath, 'c');

if ($lockHandle === false || ! flock($lockHandle, LOCK_EX)) {
    if (is_resource($lockHandle)) {
        fclose($lockHandle);
    }

    throw new RuntimeException('Não foi possível inicializar a configuração segura do instalador. Verifique a permissão de escrita na raiz privada do projeto e em storage/app/.');
}

try {
    if (is_file($installedLock)) {
        return;
    }

    $contents = is_file($environmentPath)
        ? file_get_contents($environmentPath)
        : file_get_contents($basePath . '/.env.example');

    if ($contents === false) {
        throw new RuntimeException('Não foi possível ler a configuração de exemplo do instalador.');
    }

    $keyFromEnvironment = getenv('APP_KEY');
    $key = is_string($keyFromEnvironment) && $keyFromEnvironment !== ''
        ? $keyFromEnvironment
        : '';

    if (! isValidInstallerKey($key)) {
        preg_match('/^APP_KEY=(.*)$/m', $contents, $matches);
        $configuredKey = isset($matches[1]) ? trim($matches[1], " \t\n\r\0\x0B\"'") : '';
        $key = isValidInstallerKey($configuredKey)
            ? $configuredKey
            : 'base64:' . base64_encode(random_bytes(32));
    }

    $values = [
        'APP_ENV' => 'production',
        'APP_KEY' => $key,
        'APP_DEBUG' => 'false',
        'SESSION_DRIVER' => 'file',
        'CACHE_STORE' => 'file',
        'QUEUE_CONNECTION' => 'sync',
    ];

    foreach ($values as $name => $value) {
        $line = $name . '=' . $value;
        $pattern = '/^' . preg_quote($name, '/') . '=.*/m';

        if (preg_match($pattern, $contents)) {
            $contents = preg_replace($pattern, $line, $contents, 1) ?? $contents;
        } else {
            $contents .= "\n" . $line;
        }
    }

    $temporaryPath = $environmentPath . '.' . bin2hex(random_bytes(6)) . '.tmp';

    if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false || ! rename($temporaryPath, $environmentPath)) {
        @unlink($temporaryPath);
        throw new RuntimeException('Não foi possível criar o arquivo .env. Verifique a permissão de escrita na raiz privada do projeto.');
    }

    @chmod($environmentPath, 0600);
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}

function isValidInstallerKey(string $key): bool
{
    $decoded = str_starts_with($key, 'base64:')
        ? base64_decode(substr($key, 7), true)
        : $key;

    return is_string($decoded) && strlen($decoded) === 32;
}
