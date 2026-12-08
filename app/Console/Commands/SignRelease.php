<?php

namespace App\Console\Commands;

use App\Support\ReleaseManifest;
use Illuminate\Console\Command;
use Throwable;

class SignRelease extends Command
{
    protected $signature = 'release:sign {zip : Caminho do pacote ZIP} {version : Versão da release} {--channel=stable : stable, rc, beta ou alpha}';
    protected $description = 'Gera manifesto com SHA-256 e assinatura Ed25519 para uma release do RZKStore.';

    public function handle(ReleaseManifest $releases): int
    {
        $secretPath = (string) env('RZKSTORE_RELEASE_SIGNING_KEY_PATH', '');
        if ($secretPath === '') {
            $this->error('Defina RZKSTORE_RELEASE_SIGNING_KEY_PATH em uma máquina segura de build.');
            return self::FAILURE;
        }
        try {
            $result = $releases->create((string) $this->argument('zip'), (string) $this->argument('version'), (string) $this->option('channel'), $secretPath);
            $base = preg_replace('/\.zip$/i', '', (string) $this->argument('zip'));
            $manifestPath = dirname((string) $this->argument('zip')) . DIRECTORY_SEPARATOR . 'rzkstore.manifest.json';
            $signaturePath = $manifestPath . '.sig';
            file_put_contents($manifestPath, json_encode($result['manifest'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL, LOCK_EX);
            file_put_contents($signaturePath, $result['signature'] . PHP_EOL, LOCK_EX);
            $this->info("Manifesto: {$manifestPath}");
            $this->info("Assinatura: {$signaturePath}");
            $this->line('SHA-256: ' . $result['manifest']['sha256']);
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
