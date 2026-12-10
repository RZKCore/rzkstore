<?php

namespace App\Support;

use RuntimeException;

final class ReleaseManifest
{
    public function create(string $zipPath, string $version, string $channel, string $privateKeyPath): array
    {
        if (! is_file($zipPath) || ! is_readable($zipPath)) {
            throw new RuntimeException('O ZIP não existe ou não pode ser lido.');
        }
        if (! preg_match('/^[0-9A-Za-z][0-9A-Za-z.+_-]{0,63}$/', $version)) {
            throw new RuntimeException('Versão inválida.');
        }
        if (! in_array($channel, ['stable', 'rc', 'beta', 'alpha'], true)) {
            throw new RuntimeException('Canal inválido.');
        }
        if (! extension_loaded('zip') || ! extension_loaded('sodium')) {
            throw new RuntimeException('As extensões ZIP e Sodium são necessárias.');
        }
        $archive = new \ZipArchive();
        if ($archive->open($zipPath) !== true) {
            throw new RuntimeException('O pacote não é um ZIP válido.');
        }
        $names = [];
        for ($i = 0; $i < $archive->numFiles; $i++) {
            $stat = $archive->statIndex($i);
            $name = str_replace('\\', '/', $stat['name'] ?? '');
            if ($name === '' || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                $archive->close();
                throw new RuntimeException('O pacote contém caminho inseguro.');
            }
            $names[] = $name;
        }
        $archive->close();
        sort($names, SORT_STRING);

        $manifest = [
            'schema' => 1,
            'version' => $version,
            'channel' => $channel,
            'php' => '>=8.3',
            'asset' => basename($zipPath),
            'size' => filesize($zipPath),
            'sha256' => hash_file('sha256', $zipPath),
            'files' => $names,
        ];
        $canonical = $this->canonicalJson($manifest);
        $secretKey = $this->loadSecretKey($privateKeyPath);
        $signature = sodium_crypto_sign_detached($canonical, $secretKey);
        sodium_memzero($secretKey);

        return ['manifest' => $manifest, 'signature' => base64_encode($signature)];
    }

    public function verify(array $manifest, string $signature, string $zipPath, string $publicKey): bool
    {
        if (! extension_loaded('zip') || ! extension_loaded('sodium') || ! is_file($zipPath)) return false;
        if (($manifest['schema'] ?? null) !== 1 || ! is_string($manifest['sha256'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/', $manifest['sha256'])) return false;
        if (! hash_equals($manifest['sha256'], hash_file('sha256', $zipPath))) return false;
        $size = filesize($zipPath);
        if ($size === false || (int) ($manifest['size'] ?? -1) !== $size) return false;
        $key = base64_decode($publicKey, true);
        $sig = base64_decode($signature, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) return false;
        return sodium_crypto_sign_verify_detached($sig, $this->canonicalJson($manifest), $key);
    }

    public function verifyManifestSignature(array $manifest, string $signature, string $publicKey): bool
    {
        if (! extension_loaded('sodium') || ($manifest['schema'] ?? null) !== 1
            || ! is_string($manifest['sha256'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/', $manifest['sha256'])) return false;
        $key = base64_decode($publicKey, true);
        $sig = base64_decode($signature, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) return false;
        return sodium_crypto_sign_verify_detached($sig, $this->canonicalJson($manifest), $key);
    }

    private function loadSecretKey(string $path): string
    {
        if (! is_file($path) || ! is_readable($path)) throw new RuntimeException('Chave privada de assinatura não acessível.');
        $raw = trim((string) file_get_contents($path));
        $decoded = base64_decode($raw, true);
        if ($decoded !== false && strlen($decoded) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) return $decoded;
        if (strlen($raw) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) return $raw;
        throw new RuntimeException('A chave privada deve conter o valor Sodium Ed25519 em base64 ou binário.');
    }

    private function canonicalJson(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
