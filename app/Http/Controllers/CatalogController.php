<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\MaterialSpecification;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Services\DocumentCode;
use App\Services\Engineering\AttachmentService;
use App\Support\AuditLogPresenter;
use App\Support\DbSearch;
use App\Support\Format;
use App\Support\InputRules;
use App\Support\Labels;
use App\Support\Ui\FiscalAlerts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    private function definition(string $catalog): array
    {
        return match ($catalog) {
            'clientes' => [
                Client::class,
                'Clientes',
                [
                    'nombre' => 'Nombre comercial',
                    'contacto_nombre' => 'Contacto',
                    'telefono' => 'Teléfono',
                    'rfc' => 'RFC',
                    'fecha_constancia_fiscal' => 'Constancia fiscal',
                    'correo' => 'Correo',
                    'ciudad_estado' => 'Ciudad y estado',
                ],
            ],
            'materiales' => [
                Material::class,
                'Materiales',
                [
                    'nombre' => 'Nombre',
                    'tipo' => 'Tipo',
                    'familia_carga' => 'Grupo de carga',
                    'descripcion' => 'Descripción',
                ],
            ],
            'productos' => [
                Product::class,
                'Productos',
                [
                    'codigo_interno' => 'Código interno',
                    'codigo_cliente' => 'Código cliente',
                    'nombre' => 'Nombre del producto',
                    'material_id' => 'Material',
                    'peso_unitario_kg' => 'Peso por pieza (kg)',
                    'requiere_maquinado' => 'Requiere maquinado',
                ],
            ],
            'hornos' => [
                Furnace::class,
                'Hornos',
                [
                    'nombre' => 'Nombre del horno',
                    'capacidad_kg' => 'Capacidad (kg)',
                    'estado' => 'Estado',
                    'temperatura_actual' => 'Temperatura actual (°C)',
                ],
            ],
            'purchases' => [
                PurchaseOrder::class,
                'Órdenes de compra',
                [
                    'empresa_id' => 'Empresa',
                    'cliente_id' => 'Cliente',
                    'numero_interno' => 'Número de compra interior',
                    'numero_externo' => 'Número de compra exterior',
                    'fecha_compra' => 'Fecha de compra',
                    'fecha_compromiso' => 'Fecha de compromiso',
                ],
            ],
            'levels' => [
                CastingLevel::class,
                'Niveles de fundición',
                [
                    'nivel' => 'Nivel',
                    'nombre' => 'Nombre',
                    'caracteristicas' => 'Pruebas incluidas',
                    'es_predeterminado' => 'Predeterminado',
                ],
            ],
            default => abort(404),
        };
    }

    public function index(Request $r, string $catalog)
    {
        abort_unless($r->user()->canManage(), 403);
        [$class, $title, $fields] = $this->definition($catalog);
        /** @var Model $editing */
        $editing = $r->filled('edit') ? $class::findOrFail($r->integer('edit')) : new $class;
        $q = trim((string) $r->query('q', ''));

        $records = $this->buildCatalogIndexQuery($class, $catalog, $q, $editing)
            ->paginate(30)
            ->withQueryString();

        [$materialPdfById, $editingMaterialPdf] = $this->loadMaterialPdfs(
            $catalog,
            $records->getCollection()->pluck('id')->all(),
            $editing,
        );

        return view(
            'catalogs.index',
            compact('catalog', 'title', 'fields', 'editing', 'q', 'records', 'materialPdfById', 'editingMaterialPdf')
                + $this->catalogViewExtras($catalog),
        );
    }

    /** @param class-string<Model> $class */
    private function buildCatalogIndexQuery(string $class, string $catalog, string $q, Model $editing): Builder
    {
        /** @var Builder $query */
        $query = $class::query();
        if ($q !== '') {
            $this->applySearch($query, $catalog, $q);
        }

        $orderedQuery = $catalog === 'levels'
            ? $query->orderBy('nivel')->orderBy('id')
            : $query->orderByDesc('id');

        if ($catalog === 'clientes') {
            $orderedQuery->with('latestFiscalCertificate');
            if ($editing instanceof Client && $editing->exists) {
                $editing->load(['fiscalCertificates.uploader:id,nombre']);
            }
        } elseif ($catalog === 'materiales') {
            $orderedQuery->with(['activeSpecification:id,material_id,numero_version,norma', 'specifications:id,material_id,numero_version,estado']);
        } elseif ($catalog === 'productos') {
            $orderedQuery->with('material:id,nombre');
        } elseif ($catalog === 'purchases') {
            $orderedQuery->with(['company:id,codigo,nombre', 'client:id,nombre']);
        }

        return $orderedQuery;
    }

    /**
     * @param  array<int, mixed>  $recordIds
     * @return array{0: \Illuminate\Support\Collection<int, Attachment>, 1: Attachment|null}
     */
    private function loadMaterialPdfs(string $catalog, array $recordIds, Model $editing): array
    {
        if ($catalog !== 'materiales') {
            return [collect(), null];
        }

        $byId = $recordIds === []
            ? collect()
            : Attachment::query()
                ->where('entidad_tipo', Material::class)
                ->where('categoria', 'especificacion')
                ->whereIn('entidad_id', $recordIds)
                ->orderByDesc('id')
                ->get()
                ->unique('entidad_id')
                ->keyBy('entidad_id');

        $editingPdf = ($editing instanceof Material && $editing->exists)
            ? Attachment::query()
                ->where('entidad_tipo', Material::class)
                ->where('entidad_id', $editing->id)
                ->where('categoria', 'especificacion')
                ->latest('id')
                ->first()
            : null;

        return [$byId, $editingPdf];
    }

    /** @return array<string, mixed> */
    private function catalogViewExtras(string $catalog): array
    {
        return [
            'empresas' => $catalog === 'purchases' ? Company::query()->orderBy('codigo')->get(['id', 'codigo', 'nombre']) : collect(),
            'clientes' => $catalog === 'purchases' ? Client::query()->orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'materiales' => $catalog === 'productos' ? Material::query()->orderBy('nombre')->get(['id', 'nombre']) : collect(),
            'contactTitleOptions' => Labels::options('contact_title'),
            'fiscalAlerts' => $catalog === 'clientes' ? FiscalAlerts::summary() : ['expired_count' => 0, 'soon_count' => 0, 'total_count' => 0, 'items' => collect()],
            'materialKindOptions' => Labels::options('material_kind'),
            'materialLoadFamilyOptions' => Material::loadGroupOptions(),
            'pendingMaterialSpecs' => $catalog === 'materiales'
                ? MaterialSpecification::query()->with('material:id,nombre')->where('estado', 'pendiente')->latest('id')->limit(20)->get()
                : collect(),
            'levelCharacteristicOptions' => CastingLevel::availableCharacteristics(),
            'furnaceStatusOptions' => Labels::options('furnace_status'),
            'counts' => $this->catalogCounts(),
        ];
    }

    /** @return array<string, int> */
    private function catalogCounts(): array
    {
        $load = static fn (): array => [
            'clientes' => Client::count(),
            'materiales' => Material::count(),
            'productos' => Product::count(),
            'hornos' => Furnace::count(),
            'purchases' => PurchaseOrder::count(),
            'levels' => CastingLevel::count(),
        ];

        return app()->runningUnitTests()
            ? $load()
            : Cache::remember('ssmf_catalog_counts_v1', now()->addSeconds(60), $load);
    }

    public function save(Request $r, string $catalog, ?int $id = null): RedirectResponse
    {
        abort_unless($r->user()->canManage(), 403);
        [$class] = $this->definition($catalog);
        /** @var Model $record */
        $record = $id ? $class::findOrFail($id) : new $class;

        $this->normalizeCatalogInput($r, $catalog);
        $data = $r->validate($this->catalogRules($r, $catalog, $id), $this->catalogMessages($catalog));

        $fiscalCertificateFile = $catalog === 'clientes' && $r->hasFile('constancia_fiscal')
            ? $r->file('constancia_fiscal')
            : null;
        unset($data['constancia_fiscal']);

        $materialSpecPdf = $catalog === 'materiales' && $r->hasFile('ficha_tecnica_pdf')
            ? $r->file('ficha_tecnica_pdf')
            : null;
        unset($data['ficha_tecnica_pdf']);

        $data = $this->transformCatalogData($r, $catalog, $record, $data, $fiscalCertificateFile !== null, $id);
        $this->persistCatalogSave($r, $catalog, $record, $data, $fiscalCertificateFile, $materialSpecPdf);

        if ($catalog === 'clientes') {
            FiscalAlerts::forget();
        }
        Cache::forget('ssmf_catalog_counts_v1');

        return redirect()->route('catalogs.index', $catalog)->with('success', 'Registro guardado.');
    }

    public function uploadMaterialPdf(Request $r, Material $material): RedirectResponse
    {
        abort_unless($r->user()->canManage(), 403);

        $r->validate([
            'ficha_tecnica_pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'ficha_tecnica_pdf.required' => 'Selecciona un archivo PDF para la ficha técnica.',
            'ficha_tecnica_pdf.mimes' => 'La ficha técnica debe estar en formato PDF.',
            'ficha_tecnica_pdf.max' => 'El archivo PDF no puede superar 20 MB.',
        ]);

        $file = $r->file('ficha_tecnica_pdf');
        $existingPdf = Attachment::query()
            ->where('entidad_tipo', Material::class)
            ->where('entidad_id', $material->id)
            ->where('categoria', 'especificacion')
            ->latest('id')
            ->first();

        if ($existingPdf) {
            app(AttachmentService::class)->replace(
                $existingPdf,
                $file,
                $r->user(),
                'Ficha técnica del material',
                ['especificacion'],
            );
        } else {
            app(AttachmentService::class)->store(
                $file,
                Material::class,
                $material->id,
                'especificacion',
                $r->user(),
                'Ficha técnica del material',
            );
        }

        return back()->with('success', "Ficha técnica PDF guardada para {$material->nombre}.");
    }

    public function deleteMaterialPdf(Request $r, Material $material): RedirectResponse
    {
        abort_unless($r->user()->canManage(), 403);

        $existingPdf = Attachment::query()
            ->where('entidad_tipo', Material::class)
            ->where('entidad_id', $material->id)
            ->where('categoria', 'especificacion')
            ->latest('id')
            ->first();

        if ($existingPdf) {
            app(AttachmentService::class)->delete($existingPdf, $r->user());
        }

        return back()->with('success', "Ficha técnica PDF eliminada de {$material->nombre}.");
    }

    private function normalizeCatalogInput(Request $r, string $catalog): void
    {
        if ($catalog === 'clientes') {
            $rawCfdi = trim((string) $r->input('uso_cfdi', ''));
            $trimOrNull = static function (mixed $v): ?string {
                $t = is_string($v) ? trim($v) : '';

                return $t !== '' ? $t : null;
            };
            $r->merge([
                'rfc' => InputRules::normalizeRfc($r->input('rfc')),
                'uso_cfdi' => $rawCfdi !== '' ? mb_strtoupper($rawCfdi) : null,
                'correo_empresa' => InputRules::normalizeEmail($r->input('correo_empresa')),
                'telefono' => InputRules::normalizePhone($r->input('telefono')),
                'correo' => InputRules::normalizeEmail($r->input('correo')),
                'contacto_titulo' => $trimOrNull($r->input('contacto_titulo')),
                'contacto_nombres' => $trimOrNull($r->input('contacto_nombres')),
                'contacto_apellido_paterno' => $trimOrNull($r->input('contacto_apellido_paterno')),
                'contacto_apellido_materno' => $trimOrNull($r->input('contacto_apellido_materno')),
            ]);
        }

        if ($catalog === 'productos') {
            $r->merge([
                'codigo_interno' => mb_strtoupper(trim((string) $r->input('codigo_interno', ''))),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function catalogRules(Request $r, string $catalog, ?int $id): array
    {
        return match ($catalog) {
            'clientes' => InputRules::clientRules($id, $r->hasFile('constancia_fiscal')) + [
                'constancia_fiscal' => InputRules::fiscalCertificateFileRules(),
            ],
            'materiales' => [
                'nombre' => ['required', 'string', 'max:255', Rule::unique('materiales')->ignore($id)],
                'tipo' => ['nullable', Rule::in(['fundicion', 'modelo'])],
                'familia_carga' => ['nullable', 'string', 'max:60'],
                'nuevo_grupo_carga' => ['nullable', 'string', 'max:60'],
                'descripcion' => 'nullable|string|max:3000',
                'ficha_tecnica_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            ],
            'productos' => $this->productCatalogRules($id),
            'hornos' => [
                'nombre' => ['required', 'string', 'max:120', Rule::unique('hornos')->ignore($id)],
                'capacidad_kg' => 'required|numeric|min:1|max:999999',
                'estado' => ['required', Rule::in(array_keys(Labels::options('furnace_status')))],
                'temperatura_actual' => 'nullable|integer|min:0|max:3000',
            ],
            'purchases' => [
                'empresa_id' => 'required|exists:empresas,id',
                'cliente_id' => 'required|exists:clientes,id',
                'numero_interno' => [
                    'required',
                    'string',
                    'max:120',
                    Rule::unique('ordenes_compra', 'numero_interno')->ignore($id),
                ],
                'numero_externo' => 'nullable|string|max:120',
                'fecha_compra' => 'nullable|date',
                'fecha_compromiso' => ['nullable', 'date', Rule::when($r->filled('fecha_compra'), 'after_or_equal:fecha_compra')],
            ],
            'levels' => [
                'nivel' => ['required', 'integer', 'between:1,255'],
                'nombre' => 'nullable|string|max:255',
                'caracteristicas' => 'nullable|array',
                'caracteristicas.*' => 'nullable|string|max:120',
                'es_predeterminado' => 'nullable|boolean',
            ],
            default => abort(404),
        };
    }

    /** @return array<string, mixed> */
    private function productCatalogRules(?int $id): array
    {
        return [
            'codigo_interno' => [
                'required',
                'string',
                'max:255',
                Rule::unique('productos', 'codigo_interno')->ignore($id),
                static function (string $attribute, mixed $value, \Closure $fail) use ($id): void {
                    $code = mb_strtoupper(trim((string) $value));
                    if ($code === '') {
                        return;
                    }
                    $exists = Product::query()
                        ->whereRaw('UPPER(codigo_interno) = ?', [$code])
                        ->when($id, fn (Builder $q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($exists) {
                        $fail('Ese código interno ya está registrado en el sistema. Cada variante o material debe tener un código interno único.');
                    }
                },
            ],
            'codigo_cliente' => 'nullable|string|max:120',
            'nombre' => 'required|string|max:500',
            'material_id' => 'required|exists:materiales,id',
            'peso_unitario_kg' => 'required|numeric|min:0|max:999999999',
            'requiere_maquinado' => 'nullable|boolean',
        ];
    }

    /** @return array<string, string> */
    private function catalogMessages(string $catalog): array
    {
        return match ($catalog) {
            'clientes' => InputRules::clientMessages(),
            'productos' => [
                'codigo_interno.unique' => 'Ese código interno ya está registrado en el sistema. Cada variante o material debe tener un código interno único.',
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function transformCatalogData(Request $r, string $catalog, Model $record, array $data, bool $hasNewCsf, ?int $id): array
    {
        if ($catalog === 'clientes') {
            if ($r->hasAny(['contacto_titulo', 'contacto_nombres', 'contacto_apellido_paterno', 'contacto_apellido_materno'])) {
                $composedContact = Client::composeContactFullName(
                    $data['contacto_titulo'] ?? null,
                    $data['contacto_nombres'] ?? null,
                    $data['contacto_apellido_paterno'] ?? null,
                    $data['contacto_apellido_materno'] ?? null,
                );
                $data['contacto_nombre'] = $composedContact ?? ($data['contacto_nombre'] ?? null);
            }
            if (! $hasNewCsf && ! ($record instanceof Client && $record->exists && $record->fiscalCertificates()->exists())) {
                $data['fecha_constancia_fiscal'] = null;
            }
            $addresses = Client::resolveAddressesForSave(
                $data + ['misma_direccion_entrega' => $r->boolean('misma_direccion_entrega')],
                $r->hasAny(['direccion_fiscal_datos', 'direccion_entrega_datos', 'misma_direccion_entrega']),
            );
            unset($data['misma_direccion_entrega']);

            return array_merge($data, $addresses);
        }

        if ($catalog === 'productos') {
            $data['requiere_maquinado'] = $r->boolean('requiere_maquinado');
        } elseif ($catalog === 'materiales') {
            $data['tipo'] = $data['tipo'] ?: 'fundicion';
            $rawGroup = $r->filled('nuevo_grupo_carga')
                ? $r->string('nuevo_grupo_carga')->toString()
                : ($data['familia_carga'] ?? null);
            unset($data['nuevo_grupo_carga']);
            $data['familia_carga'] = $data['tipo'] === 'modelo'
                ? null
                : Material::normalizeLoadGroup($rawGroup);
        } elseif ($catalog === 'levels') {
            $nivelNum = (int) $data['nivel'];
            $trimmedName = trim((string) ($data['nombre'] ?? ''));
            $data['nombre'] = $trimmedName !== '' ? $trimmedName : "Nivel {$nivelNum}";
            $data['caracteristicas'] = CastingLevel::normalizeCharacteristics($r->input('caracteristicas', []));
            $data['es_predeterminado'] = $r->boolean('es_predeterminado');
            $dupQuery = CastingLevel::query()->where('nivel', $nivelNum)->where('nombre', $data['nombre']);
            if ($id) {
                $dupQuery->where('id', '!=', $id);
            }
            if ($dupQuery->exists()) {
                throw ValidationException::withMessages([
                    'nombre' => "Ya existe el nivel {$nivelNum} con ese mismo nombre o descripción.",
                ]);
            }
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function persistCatalogSave(
        Request $r,
        string $catalog,
        Model $record,
        array $data,
        ?UploadedFile $fiscalCertificateFile,
        ?UploadedFile $materialSpecPdf = null,
    ): void {
        DB::transaction(function () use ($record, $data, $catalog, $r, $fiscalCertificateFile, $materialSpecPdf): void {
            if ($catalog === 'levels' && ! empty($data['es_predeterminado'])) {
                CastingLevel::query()
                    ->when($record->exists, fn (Builder $q) => $q->where('id', '!=', $record->getKey()))
                    ->update(['es_predeterminado' => false]);
            }

            if ($catalog === 'purchases' && $record->exists) {
                $record = $this->syncUpdatedPurchaseOrder((int) $record->getKey(), $data);
            }

            $wasNew = ! $record->exists;
            $record->fill($data)->save();

            if ($catalog === 'clientes' && $fiscalCertificateFile !== null && $record instanceof Client) {
                $note = $record->fecha_constancia_fiscal
                    ? 'Constancia emitida el '.Format::date($record->fecha_constancia_fiscal)
                    : 'Constancia de Situación Fiscal';

                app(AttachmentService::class)->store(
                    $fiscalCertificateFile,
                    Client::class,
                    $record->id,
                    'constancia_situacion_fiscal',
                    $r->user(),
                    $note,
                );
            }

            if ($catalog === 'materiales' && $materialSpecPdf !== null && $record instanceof Material) {
                $existingPdf = Attachment::query()
                    ->where('entidad_tipo', Material::class)
                    ->where('entidad_id', $record->id)
                    ->where('categoria', 'especificacion')
                    ->latest('id')
                    ->first();

                if ($existingPdf) {
                    app(AttachmentService::class)->replace(
                        $existingPdf,
                        $materialSpecPdf,
                        $r->user(),
                        'Ficha técnica del material',
                        ['especificacion'],
                    );
                } else {
                    app(AttachmentService::class)->store(
                        $materialSpecPdf,
                        Material::class,
                        $record->id,
                        'especificacion',
                        $r->user(),
                        'Ficha técnica del material',
                    );
                }
            }

            AuditLog::create([
                'usuario_id' => $r->user()->id,
                'accion' => 'catalogo.guardado',
                'entidad' => $catalog,
                'entidad_id' => $record->getKey(),
                'detalles' => AuditLogPresenter::catalogDetails($catalog, $record, $wasNew, 'Catálogos'),
            ]);
        });
    }

    /** @param array<string, mixed> $data */
    private function syncUpdatedPurchaseOrder(int $purchaseId, array $data): PurchaseOrder
    {
        /** @var PurchaseOrder $po */
        $po = PurchaseOrder::lockForUpdate()->findOrFail($purchaseId);
        $companyChanged = (int) $po->empresa_id !== (int) $data['empresa_id'];
        $identityChanged = $companyChanged || (int) $po->cliente_id !== (int) $data['cliente_id'];

        if (! $identityChanged) {
            return $po;
        }

        $pedidos = $po->orders()->with('workOrders')->lockForUpdate()->get();
        if ($pedidos->contains(fn ($o) => $o->workOrders->isNotEmpty())) {
            throw ValidationException::withMessages([
                'purchase' => 'Una compra con OTs conserva su empresa y cliente para mantener la trazabilidad.',
            ]);
        }

        if ($companyChanged) {
            foreach ($pedidos as $order) {
                $order->update([
                    'codigo' => DocumentCode::next(
                        (int) $data['empresa_id'],
                        $order->tipo_pedido === 'modelo' ? 'PM' : 'PF',
                    ),
                ]);
            }
        }

        return $po;
    }

    private function applySearch(Builder $query, string $catalog, string $term): void
    {
        $like = "%{$term}%";

        match ($catalog) {
            'clientes' => $query->where(function (Builder $q) use ($term): void {
                DbSearch::whereText($q, 'nombre', $term);
                DbSearch::orWhereText($q, 'razon_social', $term);
                DbSearch::orWhereCode($q, 'rfc', $term);
                DbSearch::orWhereCode($q, 'uso_cfdi', $term);
                DbSearch::orWhereCode($q, 'correo_empresa', $term);
                DbSearch::orWhereCode($q, 'correo', $term);
                DbSearch::orWhereCode($q, 'telefono', $term);
                DbSearch::orWhereText($q, 'contacto_nombre', $term);
                DbSearch::orWhereText($q, 'contacto_nombres', $term);
                DbSearch::orWhereText($q, 'contacto_apellido_paterno', $term);
                DbSearch::orWhereText($q, 'contacto_apellido_materno', $term);
                DbSearch::orWhereText($q, 'ciudad_estado', $term);
            }),
            'materiales' => $query->where(function (Builder $q) use ($term): void {
                DbSearch::whereText($q, 'nombre', $term);
                DbSearch::orWhereCode($q, 'tipo', $term);
                DbSearch::orWhereText($q, 'descripcion', $term);
            }),
            'productos' => $query->where(function (Builder $q) use ($term): void {
                DbSearch::whereCode($q, 'codigo_interno', $term);
                DbSearch::orWhereCode($q, 'codigo_cliente', $term);
                DbSearch::orWhereText($q, 'nombre', $term);
                $q->orWhereHas('material', fn (Builder $m) => DbSearch::whereText($m, 'nombre', $term));
            }),
            'hornos' => $query->where(function (Builder $q) use ($term): void {
                DbSearch::whereText($q, 'nombre', $term);
                DbSearch::orWhereCode($q, 'estado', $term);
            }),
            'purchases' => $query->where(function (Builder $q) use ($term): void {
                DbSearch::whereCode($q, 'numero_interno', $term);
                DbSearch::orWhereCode($q, 'numero_externo', $term);
                $q->orWhereHas('client', function (Builder $c) use ($term): void {
                    DbSearch::whereText($c, 'nombre', $term);
                    DbSearch::orWhereText($c, 'razon_social', $term);
                });
            }),
            'levels' => $query->where(function (Builder $q) use ($like, $term): void {
                DbSearch::whereText($q, 'nombre', $term);
                $driver = DB::getDriverName();
                if ($driver === 'pgsql') {
                    $q->orWhereRaw('ssmf_unaccent(CAST(caracteristicas AS TEXT)) ILIKE ssmf_unaccent(?)', [$like]);
                } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                    $q->orWhereRaw('CAST(caracteristicas AS CHAR) LIKE ?', [$like]);
                } else {
                    $q->orWhereRaw('CAST(caracteristicas AS TEXT) LIKE ?', [$like]);
                }
                if (ctype_digit($term)) {
                    $q->orWhere('nivel', (int) $term);
                }
            }),
            default => null,
        };
    }
}
