<?php

namespace App\Support\Ui;

use Composer\InstalledVersions;
use InvalidArgumentException;

/**
 * Resuelve claves semánticas de icono (config/ui_icons.php) a nombres de Lucide.
 * Las vistas piden 'nav.dashboard', nunca 'layout-dashboard'. Cambiar un icono = editar el config.
 */
final class Icons
{
    private const FALLBACK = 'circle-help';

    public static function name(string $key): string
    {
        $name = config('ui_icons.'.$key);

        if (is_string($name) && $name !== '') {
            return $name;
        }
        if (app()->isProduction()) {
            return self::FALLBACK;
        }

        throw new InvalidArgumentException("Icono no registrado en config/ui_icons.php: {$key}");
    }

    /** Nombre del componente Blade Icons: 'lucide-flame' → <x-lucide-flame />. */
    public static function component(string $key): string
    {
        return 'lucide-'.self::name($key);
    }

    /** false mientras no esté instalado mallardduck/blade-lucide-icons (Fase 1). */
    public static function available(): bool
    {
        return InstalledVersions::isInstalled('mallardduck/blade-lucide-icons');
    }
}
