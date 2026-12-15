<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Catalogs\MaterialSpecService;
use Illuminate\Console\Command;

/**
 * Importa fichas técnicas de materiales en formato Markdown (F-CCL-EST) desde una carpeta o archivo.
 * Prioriza archivos WORD, omite copias idénticas por hash SHA-256 y descarta borradores INCOMPLETO.
 */
class ImportMaterialSpecsCommand extends Command
{
    protected $signature = 'foundry:import-material-specs
        {path : Ruta de archivo .md o carpeta con fichas Markdown}
        {--master= : Usuario master que autoriza la carga (opcional; usa el primer master activo)}';

    protected $description = 'Importa fichas técnicas de materiales en Markdown (versión WORD) con deduplicación y autorización Master';

    public function handle(MaterialSpecService $service): int
    {
        $path = (string) $this->argument('path');
        if (! file_exists($path)) {
            $this->error("La ruta no existe: {$path}");

            return self::FAILURE;
        }

        $master = $this->resolveMasterUser();
        $files = $this->collectMarkdownFiles($path);
        if ($files === []) {
            $this->warn('No se encontraron archivos Markdown válidos para importar.');

            return self::SUCCESS;
        }

        $seenHashes = [];
        $createdMaterials = 0;
        $importedSpecs = 0;
        $skippedDuplicates = 0;

        foreach ($files as $filePath) {
            $contents = file_get_contents($filePath);
            if ($contents === false || trim($contents) === '') {
                continue;
            }

            $hash = hash('sha256', $contents);
            if (isset($seenHashes[$hash])) {
                $skippedDuplicates++;

                continue;
            }
            $seenHashes[$hash] = $filePath;

            $fallbackName = trim((string) preg_replace('/\s*(PDF|WORD|copia|\.|\-)+$/iu', '', pathinfo($filePath, PATHINFO_FILENAME)));
            $res = $service->importFromMarkdown(
                $contents,
                $master,
                null,
                $fallbackName,
                'Carga inicial desde ficha oficial '.basename($filePath),
                true,
            );

            if ($res['created_material']) {
                $createdMaterials++;
            }
            $importedSpecs++;
            $this->line(sprintf(
                '  ✓ %-22s | v%d (%s) | %d elem. químicos',
                $res['material']->nombre,
                $res['spec']->numero_version,
                $res['spec']->norma ?? 'Sin norma',
                count($res['spec']->composicion_quimica ?? []),
            ));
        }

        $this->info("Importación lista: {$importedSpecs} especificaciones cargadas ({$createdMaterials} materiales nuevos, {$skippedDuplicates} copias idénticas omitidas).");

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function collectMarkdownFiles(string $path): array
    {
        if (is_file($path)) {
            return [$path];
        }

        $all = glob(rtrim($path, '/\\').DIRECTORY_SEPARATOR.'*.md') ?: [];
        sort($all, SORT_NATURAL | SORT_FLAG_CASE);

        $wordFiles = array_values(array_filter($all, static function (string $file): bool {
            $name = mb_strtoupper(basename($file));
            if (str_contains($name, 'INCOMPLETO')) {
                return false;
            }

            return str_contains($name, 'WORD');
        }));

        return $wordFiles !== [] ? $wordFiles : array_values(array_filter($all, static fn (string $f): bool => ! str_contains(mb_strtoupper(basename($f)), 'INCOMPLETO')));
    }

    private function resolveMasterUser(): ?User
    {
        $username = $this->option('master');
        if (is_string($username) && trim($username) !== '') {
            return User::query()->where('usuario', trim($username))->where('activo', true)->first();
        }

        return User::query()->where('perfil', 'master')->where('activo', true)->orderBy('id')->first();
    }
}

