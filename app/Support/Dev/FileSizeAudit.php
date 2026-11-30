<?php

namespace App\Support\Dev;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Auditoría de tamaño de archivos de código (regla de modularidad).
 * La usan tests/Unit/FileSizeLimitTest.php y tools/file-sizes.php.
 */
final class FileSizeAudit
{
    /** Pasado este tamaño el archivo se divide en la misma tarea. */
    public const SOFT_LIMIT = 500;

    /** Tope absoluto: un test falla si se supera. */
    public const HARD_LIMIT = 2000;

    private const DIRS = ['app', 'config', 'database/migrations', 'database/seeders', 'resources', 'routes', 'tests', 'tools', 'public/css', 'public/js'];

    private const EXTENSIONS = ['php', 'css', 'js'];

    /** @return array<string, int> ruta relativa => líneas, de mayor a menor */
    public static function scan(string $root): array
    {
        $sizes = [];
        foreach (self::DIRS as $dir) {
            $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (is_dir($path)) {
                $sizes += self::scanDirectory($root, $path);
            }
        }
        arsort($sizes);

        return $sizes;
    }

    /** @return array<string, int> */
    public static function above(array $sizes, int $limit): array
    {
        return array_filter($sizes, fn (int $lines) => $lines > $limit);
    }

    /** @return array<string, int> */
    private static function scanDirectory(string $root, string $path): array
    {
        $sizes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile() || ! in_array($file->getExtension(), self::EXTENSIONS, true)) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $sizes[$relative] = substr_count((string) file_get_contents($file->getPathname()), "\n") + 1;
        }

        return $sizes;
    }
}
