<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class CastingLevel extends Model
{
    use HasUuid;
    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'niveles_fundicion';

    protected $guarded = ['id'];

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
    public static function dropdownOptions(): array
    {
        $options = [];
        foreach (self::query()->orderBy('nivel')->orderBy('nombre')->get(['id', 'nivel', 'nombre']) as $row) {
            $options[$row->id] = self::formatLabel((int) $row->nivel, (string) $row->nombre);
        }

        return $options;
    }
}
