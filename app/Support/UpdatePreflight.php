<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

final class UpdatePreflight
{
    private const MINIMUM_FREE_BYTES = 134217728; // 128 MiB

    /** @return list<array{name:string,status:string,blocking:bool,details:string}> */
    public function checks(int $packageSize = 0): array
    {
        $checks = [];
        $checks[] = $this->result(
            'Versão do PHP',
            PHP_VERSION_ID >= 80300,
            'PHP ' . PHP_VERSION . (PHP_VERSION_ID >= 80300 ? ' atende ao mínimo 8.3.' : ' é antigo; o mínimo exigido é 8.3.'),
        );

        $requiredExtensions = ['curl', 'fileinfo', 'mbstring', 'openssl', 'sodium', 'zip'];
        if (config('database.default') === 'mysql') {
            $requiredExtensions[] = 'pdo_mysql';
        }
        $missingExtensions = array_values(array_filter($requiredExtensions, fn (string $extension): bool => ! extension_loaded($extension)));
        $checks[] = $this->result(
            'Extensões PHP',
            $missingExtensions === [],
            $missingExtensions === [] ? 'Todas as extensões necessárias estão carregadas.' : 'Faltam: ' . implode(', ', $missingExtensions) . '.',
        );

        try {
            DB::connection()->getPdo();
            $checks[] = $this->result('Banco de dados', true, 'Conexão disponível.');
        } catch (Throwable) {
            $checks[] = $this->result('Banco de dados', false, 'Não foi possível conectar; confira a configuração e a disponibilidade do banco.');
        }

        foreach ([storage_path('app') => 'Armazenamento privado', storage_path('framework') => 'Arquivos temporários', base_path('bootstrap/cache') => 'Cache de inicialização'] as $path => $label) {
            $ready = is_dir($path) && is_writable($path);
            $checks[] = $this->result($label, $ready, $ready ? 'Pasta existente e gravável.' : 'Pasta ausente ou sem permissão de gravação.');
        }

        $freeBytes = @disk_free_space(storage_path('app'));
        $requiredBytes = max(self::MINIMUM_FREE_BYTES, $packageSize > 0 ? $packageSize * 3 : 0);
        if ($freeBytes === false) {
            $checks[] = ['name' => 'Espaço em disco', 'status' => 'warning', 'blocking' => false, 'details' => 'A hospedagem não informou o espaço livre; confira no DirectAdmin antes de atualizar.'];
        } else {
            $enoughSpace = $freeBytes >= $requiredBytes;
            $checks[] = $this->result(
                'Espaço em disco',
                $enoughSpace,
                sprintf('Livre: %s; recomendado: pelo menos %s.', $this->formatBytes((int) $freeBytes), $this->formatBytes($requiredBytes)),
            );
        }

        return $checks;
    }

    /** @param list<array{name:string,status:string,blocking:bool,details:string}> $checks */
    public function blockingFailures(array $checks): array
    {
        return array_values(array_filter($checks, fn (array $check): bool => $check['blocking'] && $check['status'] === 'fail'));
    }

    private function result(string $name, bool $passed, string $details): array
    {
        return ['name' => $name, 'status' => $passed ? 'pass' : 'fail', 'blocking' => true, 'details' => $details];
    }

    private function formatBytes(int $bytes): string
    {
        return number_format($bytes / 1048576, 0, ',', '.') . ' MB';
    }
}
