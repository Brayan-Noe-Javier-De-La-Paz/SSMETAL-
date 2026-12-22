<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $empresa_id
 * @property int $pedido_id
 * @property int|null $orden_trabajo_id
 * @property string $tipo_formato
 * @property string $version_formato
 * @property string|null $fecha_revision
 * @property string $folio
 * @property Carbon|null $fecha_inspeccion
 * @property string $estatus
 * @property bool $fuera_de_tolerancia
 * @property array<int, array<string, mixed>>|null $cotas_fuera_json
 * @property array<string, mixed>|null $datos_json
 * @property string|null $observaciones
 * @property int|null $adjunto_firmado_id
 * @property int|null $creado_por
 * @property int|null $actualizado_por
 * @property DateTimeInterface|null $creado_en
 * @property DateTimeInterface|null $actualizado_en
 * @property-read Company|null $company
 * @property-read Order|null $order
 * @property-read WorkOrder|null $workOrder
 * @property-read Attachment|null $signedAttachment
 * @property-read User|null $creator
 * @property-read User|null $updater
 */
class ValidationForm extends Model
{
    use HasUuid;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    public const TYPE_ING_RDM = 'F-ING-RDM';

    public const TYPE_CCL_RDM = 'F-CCL-RDM';

    public const TYPE_CCL_LDM = 'F-CCL-LDM';

    public const TYPE_CCL_MTL = 'F-CCL-MTL';

    public const TYPE_CCL_RRI = 'F-CCL-RRI';

    public const STATUS_DRAFT = 'borrador';

    public const STATUS_GENERATED = 'generado';

    public const STATUS_SIGNED = 'firmado';

    /** @var array<string, array{title: string, version: string, revision: string, series: string, attachment_category: string}> */
    public const METADATA = [
        self::TYPE_ING_RDM => [
            'title' => 'REPORTE DIMENSIONAL DE MODELO',
            'subtitle' => 'INSPECCIÓN DIMENSIONAL DE MODELO · INGENIERÍA',
            'version' => 'C',
            'revision' => '03 - Octubre - 2017',
            'series' => 'F-ING-RDM',
            'attachment_category' => 'formato_f_ing_rdm_firmado',
        ],
        self::TYPE_CCL_RDM => [
            'title' => 'REPORTE DIMENSIONAL DE MODELO',
            'subtitle' => 'INSPECCIÓN DIMENSIONAL DE MODELO · CONTROL DE CALIDAD',
            'version' => 'C',
            'revision' => '03 - Octubre - 2017',
            'series' => 'F-CCL-RDM',
            'attachment_category' => 'formato_f_ccl_rdm_firmado',
        ],
        self::TYPE_CCL_LDM => [
            'title' => 'LIBERACIÓN DE MOLDE',
            'subtitle' => 'INSPECCIÓN DIMENSIONAL DE MOLDE Y PLANTILLAS',
            'version' => 'B',
            'revision' => '17 - Enero - 2024',
            'series' => 'F-CCL-LDM',
            'attachment_category' => 'formato_f_ccl_ldm_firmado',
        ],
        self::TYPE_CCL_MTL => [
            'title' => 'CONTROL DE CALIDAD · MATERIAL LIBERADO',
            'subtitle' => 'LIBERACIÓN DE MATERIAL Y DOCUMENTACIÓN DE ENTREGA',
            'version' => 'E',
            'revision' => '12 - Noviembre - 2026',
            'series' => 'F-CCL-MTL',
            'attachment_category' => 'formato_f_ccl_mtl_firmado',
        ],
        self::TYPE_CCL_RRI => [
            'title' => 'REPORTE DE RECHAZO INTERNO',
            'subtitle' => 'CONTROL DE CALIDAD · NO CONFORMIDAD INTERNA',
            'version' => 'B',
            'revision' => '28 - Agosto - 2013',
            'series' => 'F-CCL-RRI',
            'attachment_category' => 'formato_f_ccl_rri_firmado',
        ],
    ];

    protected $table = 'formatos_validacion';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_inspeccion' => 'date',
            'fuera_de_tolerancia' => 'boolean',
            'cotas_fuera_json' => 'array',
            'datos_json' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'empresa_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'pedido_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'orden_trabajo_id');
    }

    public function signedAttachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'adjunto_firmado_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }

    public function isSigned(): bool
    {
        return $this->estatus === self::STATUS_SIGNED && $this->adjunto_firmado_id !== null;
    }

    /** @return array{title: string, subtitle: string, version: string, revision: string, series: string, attachment_category: string} */
    public static function metaFor(string $type): array
    {
        return self::METADATA[$type] ?? self::METADATA[self::TYPE_ING_RDM];
    }

    public static function attachmentCategoryFor(string $type): string
    {
        return self::metaFor($type)['attachment_category'];
    }

    public static function generatedAttachmentCategoryFor(string $type): string
    {
        return str_replace('_firmado', '_generado', self::attachmentCategoryFor($type));
    }

    /** Normaliza folios legados sin guiones (ej. SFS-CCLRDM-2026-00003 -> SFS-F-CCL-RDM-2026-00003). */
    public static function formatFolio(?string $folio): string
    {
        $value = (string) $folio;
        if ($value === '') {
            return '';
        }

        return strtr($value, [
            '-INGRDM-' => '-F-ING-RDM-',
            '-CCLRDM-' => '-F-CCL-RDM-',
            '-CCLLDM-' => '-F-CCL-LDM-',
            '-CCLMTL-' => '-F-CCL-MTL-',
            '-CCLRRI-' => '-F-CCL-RRI-',
        ]);
    }

    public function displayFolio(): string
    {
        return self::formatFolio($this->folio);
    }
}

