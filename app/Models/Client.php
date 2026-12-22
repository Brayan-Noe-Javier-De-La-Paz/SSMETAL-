<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Support\Labels;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property bool $exists
 * @property string|null $uuid
 * @property string $nombre
 * @property string|null $razon_social
 * @property string|null $rfc
 * @property string|null $uso_cfdi
 * @property string|null $correo_empresa
 * @property Carbon|null $fecha_constancia_fiscal
 * @property string|null $correo
 * @property string|null $telefono
 * @property string|null $contacto_titulo
 * @property string|null $contacto_nombres
 * @property string|null $contacto_apellido_paterno
 * @property string|null $contacto_apellido_materno
 * @property string|null $contacto_nombre
 * @property string|null $contacto_puesto
 * @property string|null $direccion_fiscal
 * @property array<string, string>|null $direccion_fiscal_datos
 * @property string|null $direccion_entrega
 * @property array<string, string>|null $direccion_entrega_datos
 * @property string|null $ciudad_estado
 * @property string|null $condiciones_pago
 * @property string|null $notas
 */
class Client extends Model
{
    use HasUuid;

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    /** Vigencia comercial estándar de la Constancia de Situación Fiscal en meses. */
    public const CSF_VALIDITY_MONTHS = 3;

    /** Días previos al vencimiento en que se muestra alerta preventiva. */
    public const CSF_SOON_DAYS = 15;

    protected $table = 'clientes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_constancia_fiscal' => 'date',
            'direccion_fiscal_datos' => 'array',
            'direccion_entrega_datos' => 'array',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'cliente_id');
    }

    public static function composeContactFullName(
        ?string $title,
        ?string $firstNames,
        ?string $paternal,
        ?string $maternal,
    ): ?string {
        $parts = array_values(array_filter([
            self::cleanContactPart($title),
            self::cleanContactPart($firstNames),
            self::cleanContactPart($paternal),
            self::cleanContactPart($maternal),
        ], fn (?string $part): bool => $part !== null));

        return $parts !== [] ? implode(' ', $parts) : null;
    }

    /** @return array{titulo: ?string, nombres: ?string, apellido_paterno: ?string, apellido_materno: ?string} */
    public function resolvedContactParts(): array
    {
        $hasStructured = filled($this->contacto_titulo)
            || filled($this->contacto_nombres)
            || filled($this->contacto_apellido_paterno)
            || filled($this->contacto_apellido_materno);

        if ($hasStructured) {
            return [
                'titulo' => self::cleanContactPart($this->contacto_titulo),
                'nombres' => self::cleanContactPart($this->contacto_nombres),
                'apellido_paterno' => self::cleanContactPart($this->contacto_apellido_paterno),
                'apellido_materno' => self::cleanContactPart($this->contacto_apellido_materno),
            ];
        }

        $legacy = self::cleanContactPart($this->contacto_nombre);
        if ($legacy === null) {
            return [
                'titulo' => null,
                'nombres' => null,
                'apellido_paterno' => null,
                'apellido_materno' => null,
            ];
        }

        foreach (array_keys(Labels::options('contact_title')) as $abbr) {
            if (str_starts_with($legacy, $abbr.' ')) {
                return [
                    'titulo' => $abbr,
                    'nombres' => self::cleanContactPart(substr($legacy, strlen($abbr) + 1)),
                    'apellido_paterno' => null,
                    'apellido_materno' => null,
                ];
            }
        }

        return [
            'titulo' => null,
            'nombres' => $legacy,
            'apellido_paterno' => null,
            'apellido_materno' => null,
        ];
    }

    private static function cleanContactPart(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>|null
     */
    public static function normalizeAddress(array $input, bool $withReferences = false): ?array
    {
        $keys = ['calle', 'numero', 'colonia', 'codigo_postal', 'ciudad', 'estado'];
        if ($withReferences) {
            $keys[] = 'referencias';
        }

        $clean = [];
        foreach ($keys as $key) {
            $raw = $input[$key] ?? null;
            $val = is_string($raw) ? self::cleanContactPart($raw) : null;
            if ($val !== null) {
                $clean[$key] = $key === 'codigo_postal' ? mb_strtoupper($val) : $val;
            }
        }

        return $clean !== [] ? $clean : null;
    }

    /** @param array<string, string>|null $parts */
    public static function composeAddress(?array $parts): ?string
    {
        if (! is_array($parts) || $parts === []) {
            return null;
        }

        $street = trim(implode(' ', array_filter([
            $parts['calle'] ?? null,
            $parts['numero'] ?? null,
        ])));

        $segments = array_values(array_filter([
            $street !== '' ? $street : null,
            isset($parts['colonia']) ? 'Col. '.$parts['colonia'] : null,
            isset($parts['codigo_postal']) ? 'C.P. '.$parts['codigo_postal'] : null,
            $parts['ciudad'] ?? null,
            $parts['estado'] ?? null,
        ], fn (?string $s): bool => $s !== null));

        $text = implode(', ', $segments);
        if (! empty($parts['referencias'])) {
            $ref = $parts['referencias'];
            $text = $text !== '' ? "{$text} ({$ref})" : $ref;
        }

        return $text !== '' ? $text : null;
    }

    public static function composeCityState(?string $city, ?string $state): ?string
    {
        $parts = array_values(array_filter([
            self::cleanContactPart($city),
            self::cleanContactPart($state),
        ], fn (?string $s): bool => $s !== null));

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     direccion_fiscal_datos: array<string, string>|null,
     *     direccion_entrega_datos: array<string, string>|null,
     *     direccion_fiscal: ?string,
     *     direccion_entrega: ?string,
     *     ciudad_estado: ?string,
     * }
     */
    public static function resolveAddressesForSave(array $payload, bool $hasStructuredInput): array
    {
        $fiscal = self::normalizeAddress(
            is_array($payload['direccion_fiscal_datos'] ?? null) ? $payload['direccion_fiscal_datos'] : [],
            false,
        );
        $delivery = self::normalizeAddress(
            is_array($payload['direccion_entrega_datos'] ?? null) ? $payload['direccion_entrega_datos'] : [],
            true,
        );

        if (! empty($payload['misma_direccion_entrega']) && $fiscal !== null) {
            $delivery = self::normalizeAddress(
                array_merge($fiscal, ['referencias' => $delivery['referencias'] ?? null]),
                true,
            );
        }

        $legacyFiscal = is_string($payload['direccion_fiscal'] ?? null) ? self::cleanContactPart($payload['direccion_fiscal']) : null;
        $legacyDelivery = is_string($payload['direccion_entrega'] ?? null) ? self::cleanContactPart($payload['direccion_entrega']) : null;
        $legacyCityState = is_string($payload['ciudad_estado'] ?? null) ? self::cleanContactPart($payload['ciudad_estado']) : null;

        if (! $hasStructuredInput) {
            return [
                'direccion_fiscal_datos' => $fiscal,
                'direccion_entrega_datos' => $delivery,
                'direccion_fiscal' => $legacyFiscal,
                'direccion_entrega' => $legacyDelivery,
                'ciudad_estado' => $legacyCityState,
            ];
        }

        return [
            'direccion_fiscal_datos' => $fiscal,
            'direccion_entrega_datos' => $delivery,
            'direccion_fiscal' => self::composeAddress($fiscal) ?? $legacyFiscal,
            'direccion_entrega' => self::composeAddress($delivery) ?? $legacyDelivery,
            'ciudad_estado' => self::composeCityState(
                $delivery['ciudad'] ?? $fiscal['ciudad'] ?? null,
                $delivery['estado'] ?? $fiscal['estado'] ?? null,
            ) ?? $legacyCityState,
        ];
    }

    /** @return array{calle: string, numero: string, colonia: string, codigo_postal: string, ciudad: string, estado: string} */
    public function resolvedFiscalAddress(): array
    {
        $stored = is_array($this->direccion_fiscal_datos) ? $this->direccion_fiscal_datos : [];
        if ($stored !== []) {
            return [
                'calle' => (string) ($stored['calle'] ?? ''),
                'numero' => (string) ($stored['numero'] ?? ''),
                'colonia' => (string) ($stored['colonia'] ?? ''),
                'codigo_postal' => (string) ($stored['codigo_postal'] ?? ''),
                'ciudad' => (string) ($stored['ciudad'] ?? ''),
                'estado' => (string) ($stored['estado'] ?? ''),
            ];
        }

        return [
            'calle' => (string) ($this->direccion_fiscal ?? ''),
            'numero' => '',
            'colonia' => '',
            'codigo_postal' => '',
            'ciudad' => (string) ($this->ciudad_estado ?? ''),
            'estado' => '',
        ];
    }

    /** @return array{calle: string, numero: string, colonia: string, codigo_postal: string, ciudad: string, estado: string, referencias: string} */
    public function resolvedDeliveryAddress(): array
    {
        $stored = is_array($this->direccion_entrega_datos) ? $this->direccion_entrega_datos : [];
        if ($stored !== []) {
            return [
                'calle' => (string) ($stored['calle'] ?? ''),
                'numero' => (string) ($stored['numero'] ?? ''),
                'colonia' => (string) ($stored['colonia'] ?? ''),
                'codigo_postal' => (string) ($stored['codigo_postal'] ?? ''),
                'ciudad' => (string) ($stored['ciudad'] ?? ''),
                'estado' => (string) ($stored['estado'] ?? ''),
                'referencias' => (string) ($stored['referencias'] ?? ''),
            ];
        }

        return [
            'calle' => (string) ($this->direccion_entrega ?? ''),
            'numero' => '',
            'colonia' => '',
            'codigo_postal' => '',
            'ciudad' => (string) ($this->ciudad_estado ?? ''),
            'estado' => '',
            'referencias' => '',
        ];
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'entidad', 'entidad_tipo', 'entidad_id');
    }

    public function fiscalCertificates(): MorphMany
    {
        return $this->attachments()
            ->where('categoria', 'constancia_situacion_fiscal')
            ->orderByDesc('creado_en')
            ->orderByDesc('id');
    }

    public function latestFiscalCertificate(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'entidad', 'entidad_tipo', 'entidad_id')
            ->where('categoria', 'constancia_situacion_fiscal')
            ->latestOfMany('id');
    }

    public function fiscalCertificateExpiresAt(): ?CarbonImmutable
    {
        if (! $this->fecha_constancia_fiscal) {
            return null;
        }

        return CarbonImmutable::parse($this->fecha_constancia_fiscal)
            ->startOfDay()
            ->addMonthsNoOverflow(self::CSF_VALIDITY_MONTHS);
    }

    public function fiscalCertificateDaysRemaining(?CarbonInterface $referenceDate = null): ?int
    {
        $expiresAt = $this->fiscalCertificateExpiresAt();
        if (! $expiresAt) {
            return null;
        }

        $ref = ($referenceDate ? CarbonImmutable::parse($referenceDate) : CarbonImmutable::today())->startOfDay();

        return (int) round($ref->diffInDays($expiresAt, false));
    }

    public function fiscalCertificateStatus(?CarbonInterface $referenceDate = null): string
    {
        $days = $this->fiscalCertificateDaysRemaining($referenceDate);

        if ($days === null) {
            return 'sin_constancia';
        }

        if ($days <= 0) {
            return 'vencida';
        }

        if ($days <= self::CSF_SOON_DAYS) {
            return 'por_vencer';
        }

        return 'vigente';
    }

    public function isFiscalCertificateExpired(?CarbonInterface $referenceDate = null): bool
    {
        return $this->fiscalCertificateStatus($referenceDate) === 'vencida';
    }

    public function isFiscalCertificateExpiringSoon(?CarbonInterface $referenceDate = null): bool
    {
        return $this->fiscalCertificateStatus($referenceDate) === 'por_vencer';
    }

    public function scopeWithExpiredFiscalCertificate(Builder $query): Builder
    {
        $cutoff = CarbonImmutable::today()
            ->subMonthsNoOverflow(self::CSF_VALIDITY_MONTHS)
            ->toDateString();

        return $query
            ->whereNotNull('fecha_constancia_fiscal')
            ->whereDate('fecha_constancia_fiscal', '<=', $cutoff);
    }

    public function scopeWithFiscalCertificateAlert(Builder $query): Builder
    {
        $cutoff = CarbonImmutable::today()
            ->subMonthsNoOverflow(self::CSF_VALIDITY_MONTHS)
            ->addDays(self::CSF_SOON_DAYS)
            ->toDateString();

        return $query
            ->whereNotNull('fecha_constancia_fiscal')
            ->whereDate('fecha_constancia_fiscal', '<=', $cutoff)
            ->orderBy('fecha_constancia_fiscal')
            ->orderBy('nombre');
    }
}
