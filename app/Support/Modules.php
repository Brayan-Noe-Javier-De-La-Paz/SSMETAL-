<?php

namespace App\Support;

/**
 * Fuente única para consultar qué módulos del sistema están activos o pausados
 * según config/ssmf_modules.php.
 */
final class Modules
{
    public static function enabled(string $module): bool
    {
        return (bool) config("ssmf_modules.{$module}", false);
    }

    /** @param array<int, string> $modules */
    public static function anyEnabled(array $modules): bool
    {
        foreach ($modules as $module) {
            if (self::enabled($module)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, bool> */
    public static function all(): array
    {
        return (array) config('ssmf_modules', []);
    }
}

