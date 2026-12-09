<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

/**
 * Fuente única de normalización y validación estricta para formularios (RFC, teléfono con LADA, correo, nombres).
 */
final class InputRules
{
    /** RFC mexicano: 3 letras (moral) o 4 letras (física) + YYMMDD válido + 3 caracteres de homoclave. */
    public const RFC_REGEX = '/^[A-ZÑ&]{3,4}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[A-Z0-9]{3}$/u';

    /** Nombres de personas físicas: letras Unicode, espacios, punto, apóstrofo y guion. */
    public const PERSON_NAME_REGEX = '/^[\p{L}\s.\'-]+$/u';

    /** LADAs mexicanas de 2 dígitos (CDMX, Guadalajara, Monterrey). */
    private const TWO_DIGIT_MX_LADAS = ['33', '55', '81'];

    public static function normalizeRfc(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $clean = preg_replace('/[\s\-]+/u', '', trim($raw));
        if ($clean === null || $clean === '') {
            return null;
        }

        return mb_strtoupper($clean);
    }

    public static function normalizePhone(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (! preg_match('/^\+?[\d\s\-()]+$/', $trimmed)) {
            return $trimmed;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($hasPlus) {
            if (str_starts_with($digits, '52') && strlen($digits) === 12) {
                return '+52 '.self::formatMexicanTenDigits(substr($digits, 2));
            }
            if (str_starts_with($digits, '1') && strlen($digits) === 11) {
                $local = substr($digits, 1);

                return '+1 '.substr($local, 0, 3).' '.substr($local, 3, 3).' '.substr($local, 6, 4);
            }
            foreach (self::sortedCountryDialCodes() as $dialCode) {
                $dialDigits = substr($dialCode, 1);
                if (str_starts_with($digits, $dialDigits) && strlen($digits) > strlen($dialDigits)) {
                    return $dialCode.' '.substr($digits, strlen($dialDigits));
                }
            }

            return '+'.$digits;
        }

        if (strlen($digits) === 10) {
            return self::formatMexicanTenDigits($digits);
        }

        return $trimmed;
    }

    /** @return array{dial_code: string, local: string} */
    public static function splitPhone(?string $raw, string $defaultDialCode = '+52'): array
    {
        if ($raw === null || trim($raw) === '') {
            return ['dial_code' => $defaultDialCode, 'local' => ''];
        }

        $trimmed = trim($raw);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if (str_starts_with($trimmed, '+') && $digits !== '') {
            foreach (self::sortedCountryDialCodes() as $dialCode) {
                $dialDigits = substr($dialCode, 1);
                if (str_starts_with($digits, $dialDigits)) {
                    $localDigits = substr($digits, strlen($dialDigits));

                    return [
                        'dial_code' => $dialCode,
                        'local' => $dialCode === '+52' && strlen($localDigits) === 10
                            ? self::formatMexicanTenDigits($localDigits)
                            : $localDigits,
                    ];
                }
            }
        }

        return [
            'dial_code' => $defaultDialCode,
            'local' => strlen($digits) === 10 ? self::formatMexicanTenDigits($digits) : $trimmed,
        ];
    }

    public static function isValidPhone(string $value): bool
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! preg_match('/^\+?[\d\s\-()]+$/', $trimmed)) {
            return false;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        $length = strlen($digits);

        if ($hasPlus) {
            return $length >= 10 && $length <= 15;
        }

        return $length === 10;
    }

    public static function normalizeEmail(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);

        return $trimmed !== '' ? mb_strtolower($trimmed) : null;
    }

    /** @return array<string, mixed> */
    public static function clientRules(?int $ignoreId = null, bool $hasFiscalCertificateFile = false): array
    {
        $uniqueName = Rule::unique('clientes', 'nombre');
        if ($ignoreId !== null) {
            $uniqueName = $uniqueName->ignore($ignoreId);
        }

        return [
            'nombre' => ['required', 'string', 'max:255', $uniqueName],
            'razon_social' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'regex:'.self::RFC_REGEX],
            'uso_cfdi' => ['nullable', 'string', 'max:10', Rule::in(array_keys(Labels::options('cfdi_use')))],
            'correo_empresa' => ['nullable', 'email', 'max:255'],
            'fecha_constancia_fiscal' => ['nullable', 'date', 'before_or_equal:today'],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => [
                'nullable',
                'string',
                'max:25',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! self::isValidPhone($value)) {
                        $fail('El teléfono debe tener 10 dígitos con LADA (ej. 81 1234 5678) o lada internacional (+52 + 10 dígitos).');
                    }
                },
            ],
            'contacto_titulo' => ['nullable', 'string', 'max:15', Rule::in(array_keys(Labels::options('contact_title')))],
            'contacto_nombres' => ['nullable', 'string', 'max:120', 'regex:'.self::PERSON_NAME_REGEX],
            'contacto_apellido_paterno' => ['nullable', 'string', 'max:80', 'regex:'.self::PERSON_NAME_REGEX],
            'contacto_apellido_materno' => ['nullable', 'string', 'max:80', 'regex:'.self::PERSON_NAME_REGEX],
            'contacto_nombre' => ['nullable', 'string', 'max:180', 'regex:'.self::PERSON_NAME_REGEX],
            'contacto_puesto' => ['nullable', 'string', 'max:120'],
            'direccion_fiscal' => ['nullable', 'string', 'max:500'],
            'direccion_fiscal_datos' => ['nullable', 'array'],
            'direccion_fiscal_datos.calle' => ['nullable', 'string', 'max:160'],
            'direccion_fiscal_datos.numero' => ['nullable', 'string', 'max:40'],
            'direccion_fiscal_datos.colonia' => ['nullable', 'string', 'max:120'],
            'direccion_fiscal_datos.codigo_postal' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z\-\s]{3,10}$/'],
            'direccion_fiscal_datos.ciudad' => ['nullable', 'string', 'max:100'],
            'direccion_fiscal_datos.estado' => ['nullable', 'string', 'max:100'],
            'direccion_entrega' => ['nullable', 'string', 'max:500'],
            'direccion_entrega_datos' => ['nullable', 'array'],
            'direccion_entrega_datos.calle' => ['nullable', 'string', 'max:160'],
            'direccion_entrega_datos.numero' => ['nullable', 'string', 'max:40'],
            'direccion_entrega_datos.colonia' => ['nullable', 'string', 'max:120'],
            'direccion_entrega_datos.codigo_postal' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z\-\s]{3,10}$/'],
            'direccion_entrega_datos.ciudad' => ['nullable', 'string', 'max:100'],
            'direccion_entrega_datos.estado' => ['nullable', 'string', 'max:100'],
            'direccion_entrega_datos.referencias' => ['nullable', 'string', 'max:255'],
            'misma_direccion_entrega' => ['nullable', 'boolean'],
            'ciudad_estado' => ['nullable', 'string', 'max:160'],
            'condiciones_pago' => ['nullable', 'string', 'max:120'],
            'notas' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** @return array<int, string> */
    public static function fiscalCertificateFileRules(): array
    {
        return ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'];
    }

    /** @return array<string, string> */
    public static function clientMessages(): array
    {
        return [
            'nombre.required' => 'Captura el nombre comercial del cliente.',
            'nombre.unique' => 'Ya existe un cliente registrado con ese nombre.',
            'rfc.regex' => 'El RFC debe tener 12 caracteres (empresa) o 13 (persona física), ej. BIN010203ABC.',
            'uso_cfdi.in' => 'Selecciona un Uso de CFDI válido del catálogo SAT.',
            'correo_empresa.email' => 'Captura un correo válido para la empresa (ej. facturacion@empresa.com).',
            'fecha_constancia_fiscal.required' => 'Indica la fecha de emisión de la Constancia de Situación Fiscal al adjuntar el archivo.',
            'fecha_constancia_fiscal.date' => 'Captura una fecha válida para la Constancia de Situación Fiscal.',
            'fecha_constancia_fiscal.before_or_equal' => 'La fecha de emisión de la constancia no puede ser futura.',
            'constancia_fiscal.file' => 'El archivo de la constancia fiscal no es válido.',
            'constancia_fiscal.mimes' => 'La constancia fiscal debe estar en formato PDF o imagen (JPG, PNG, WEBP).',
            'constancia_fiscal.max' => 'La constancia fiscal no debe superar 20 MB.',
            'correo.email' => 'Captura un correo electrónico válido (ej. compras@empresa.com).',
            'direccion_fiscal_datos.codigo_postal.regex' => 'El código postal fiscal debe tener entre 3 y 10 caracteres alfanuméricos.',
            'direccion_entrega_datos.codigo_postal.regex' => 'El código postal de entrega debe tener entre 3 y 10 caracteres alfanuméricos.',
            'contacto_titulo.in' => 'Selecciona un cargo válido de la lista.',
            'contacto_nombres.regex' => 'El nombre del encargado solo puede contener letras y espacios (sin números).',
            'contacto_apellido_paterno.regex' => 'El apellido paterno solo puede contener letras y espacios (sin números).',
            'contacto_apellido_materno.regex' => 'El apellido materno solo puede contener letras y espacios (sin números).',
            'contacto_nombre.regex' => 'El nombre de contacto solo puede contener letras y espacios (sin números).',
        ];
    }

    /** @return array<int, string> */
    private static function sortedCountryDialCodes(): array
    {
        $codes = array_keys(Labels::options('phone_country_codes'));
        usort($codes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $codes;
    }

    private static function formatMexicanTenDigits(string $tenDigits): string
    {
        if (in_array(substr($tenDigits, 0, 2), self::TWO_DIGIT_MX_LADAS, true)) {
            return substr($tenDigits, 0, 2).' '.substr($tenDigits, 2, 4).' '.substr($tenDigits, 6, 4);
        }

        return substr($tenDigits, 0, 3).' '.substr($tenDigits, 3, 3).' '.substr($tenDigits, 6, 4);
    }
}

