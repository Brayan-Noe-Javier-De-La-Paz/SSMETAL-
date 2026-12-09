<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class CastingLevel extends Model
{
    use HasUuid;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    public const DEFAULT_LEVEL_NUMBER = 3;

    /** @var array<int, string> */
    public const BASE_CHARACTERISTICS = [
        'Análisis químico',
        'Inspección visual',
        'Dureza',
        'Reporte dimensional',
        'Líquidos penetrantes',
        'Partículas magnéticas',
        'Ultrasonido',
        'Rayos X',
    ];

    protected $table = 'niveles_fundicion';

    protected $guarded = ['id'];

    protected $casts = [
        'caracteristicas' => 'array',
        'es_predeterminado' => 'boolean',
    ];

    public static function formatLabel(int $level, string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '' || mb_strtolower($trimmed) === "nivel {$level}") {
            return "Nivel {$level}";
        }

        if (str_starts_with(mb_strtolower($trimmed), "nivel {$level}")) {
            return $trimmed;
        }

        return "Nivel {$level} · {$trimmed}";
    }

    /** @return array<int, string> */
    public static function defaultCharacteristicsForLevel(int $level): array
    {
        return match ($level) {
            1 => array_slice(self::BASE_CHARACTERISTICS, 0, 8),
            2 => array_slice(self::BASE_CHARACTERISTICS, 0, 7),
            3 => array_slice(self::BASE_CHARACTERISTICS, 0, 6),
            4 => array_slice(self::BASE_CHARACTERISTICS, 0, 4),
            5 => array_slice(self::BASE_CHARACTERISTICS, 0, 3),
            default => [],
        };
    }

    /** @return array<int, string> */
    public static function normalizeCharacteristics(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        $seen = [];

        foreach ($raw as $item) {
            if (! is_string($item) && ! is_numeric($item)) {
                continue;
            }

            $collapsed = preg_replace('/\s+/u', ' ', trim((string) $item));
            if ($collapsed === null || $collapsed === '') {
                continue;
            }

            $clean = mb_substr($collapsed, 0, 120);
            $key = mb_strtolower($clean);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $result[] = $clean;
        }

        return $result;
    }

    /** @return array<int, string> */
    public static function availableCharacteristics(): array
    {
        $base = self::BASE_CHARACTERISTICS;
        $seen = [];
        foreach ($base as $item) {
            $seen[mb_strtolower($item)] = true;
        }

        $custom = [];
        $rows = self::query()->whereNotNull('caracteristicas')->pluck('caracteristicas');
        foreach ($rows as $list) {
            foreach (self::normalizeCharacteristics($list) as $item) {
                $key = mb_strtolower($item);
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $custom[] = $item;
                }
            }
        }

        natcasesort($custom);

        return array_values(array_merge($base, $custom));
    }

    public static function defaultLevelId(): ?int
    {
        $id = self::query()
            ->where('es_predeterminado', true)
            ->orderBy('nivel')
            ->orderBy('id')
            ->value('id');

        if ($id === null) {
            $id = self::query()
                ->where('nivel', self::DEFAULT_LEVEL_NUMBER)
                ->orderBy('id')
                ->value('id');
        }

        return $id !== null ? (int) $id : null;
    }

    /** @return array<int, string> */
    public function characteristicsList(): array
    {
        return self::normalizeCharacteristics($this->caracteristicas);
    }

    /** @return array<int, string> */
    public static function dropdownOptions(): array
    {
        $options = [];
        foreach (self::query()->orderBy('nivel')->orderBy('nombre')->get(['id', 'nivel', 'nombre']) as $row) {
            $options[$row->id] = self::formatLabel((int) $row->nivel, (string) $row->nombre);
        }

        return $options;
    }
}
