<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Furnace;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Services\DocumentCode;
use App\Support\AuditLogPresenter;
use App\Support\Labels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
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
                    'correo' => 'Correo',
                    'ciudad_estado' => 'Ciudad / Estado',
                    'condiciones_pago' => 'Condiciones de pago',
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
            'levels' => [CastingLevel::class, 'Niveles de fundición', ['nivel' => 'Nivel', 'nombre' => 'Nombre']],
            default => abort(404),
        };
    }

    public function index(Request $r, string $catalog)
    {
        abort_unless($r->user()->canManage(), 403);
        [$class, $title, $fields] = $this->definition($catalog);
        $editing = $r->filled('edit') ? $class::findOrFail($r->integer('edit')) : new $class;
        $q = trim((string) $r->query('q', ''));

        /** @var Builder $query */
        $query = $class::query();
        if ($q !== '') {
            $this->applySearch($query, $catalog, $q);
        }

        return view(
            'catalogs.index',
            compact('catalog', 'title', 'fields', 'editing', 'q') + [
                'records' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
                'empresas' => Company::all(),
                'clientes' => Client::orderBy('nombre')->get(),
                'materiales' => Material::orderBy('nombre')->get(),
                'materialKindOptions' => Labels::options('material_kind'),
                'materialLoadFamilyOptions' => Material::loadGroupOptions(),
                'furnaceStatusOptions' => Labels::options('furnace_status'),
                'counts' => [
                    'clientes' => Client::count(),
                    'materiales' => Material::count(),
                    'productos' => Product::count(),
                    'hornos' => Furnace::count(),
                    'purchases' => PurchaseOrder::count(),
                    'levels' => CastingLevel::count(),
                ],
            ],
        );
    }

    public function save(Request $r, string $catalog, ?int $id = null)
    {
        abort_unless($r->user()->canManage(), 403);
        [$class] = $this->definition($catalog);
        $record = $id ? $class::findOrFail($id) : new $class;
        $rules = match ($catalog) {
            'clientes' => [
                'nombre' => ['required', 'string', 'max:255', Rule::unique('clientes')->ignore($id)],
                'razon_social' => 'nullable|string|max:255',
                'rfc' => 'nullable|string|max:30',
                'correo' => 'nullable|email|max:255',
                'telefono' => 'nullable|string|max:40',
                'contacto_nombre' => 'nullable|string|max:180',
                'contacto_puesto' => 'nullable|string|max:120',
                'direccion_fiscal' => 'nullable|string|max:500',
                'direccion_entrega' => 'nullable|string|max:500',
                'ciudad_estado' => 'nullable|string|max:160',
                'condiciones_pago' => 'nullable|string|max:120',
                'notas' => 'nullable|string|max:3000',
            ],
            'materiales' => [
                'nombre' => ['required', 'string', 'max:255', Rule::unique('materiales')->ignore($id)],
                'tipo' => ['nullable', Rule::in(['fundicion', 'modelo'])],
                'familia_carga' => ['nullable', 'string', 'max:60'],
                'nuevo_grupo_carga' => ['nullable', 'string', 'max:60'],
                'descripcion' => 'nullable|string|max:3000',
            ],
            'productos' => [
                'codigo_interno' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('productos')
                        ->where('nombre', $r->nombre)
                        ->where('material_id', $r->material_id)
                        ->ignore($id),
                ],
                'codigo_cliente' => 'nullable|string|max:120',
                'nombre' => 'required|string|max:500',
                'material_id' => 'required|exists:materiales,id',
                'peso_unitario_kg' => 'required|numeric|min:0|max:999999999',
                'requiere_maquinado' => 'nullable|boolean',
            ],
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
            ],
            default => abort(404),
        };
        $data = $r->validate($rules);
        if ($catalog === 'productos') {
            $data['requiere_maquinado'] = $r->boolean('requiere_maquinado');
        }
        if ($catalog === 'materiales') {
            $data['tipo'] = $data['tipo'] ?: 'fundicion';
            $rawGroup = $r->filled('nuevo_grupo_carga')
                ? $r->string('nuevo_grupo_carga')->toString()
                : ($data['familia_carga'] ?? null);
            unset($data['nuevo_grupo_carga']);
            $data['familia_carga'] = $data['tipo'] === 'modelo'
                ? null
                : Material::normalizeLoadGroup($rawGroup);
        }
        if ($catalog === 'levels') {
            $nivelNum = (int) $data['nivel'];
            $trimmedName = trim((string) ($data['nombre'] ?? ''));
            $data['nombre'] = $trimmedName !== '' ? $trimmedName : "Nivel {$nivelNum}";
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
        DB::transaction(function () use ($record, $data, $catalog, $r) {
            if ($catalog === 'purchases' && $record->exists) {
                $record = PurchaseOrder::lockForUpdate()->findOrFail($record->id);
                $companyChanged = (int) $record->empresa_id !== (int) $data['empresa_id'];
                $identityChanged = $companyChanged || (int) $record->cliente_id !== (int) $data['cliente_id'];
                if ($identityChanged) {
                    $pedidos = $record->orders()->with('workOrders')->lockForUpdate()->get();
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
                }
            }
            $wasNew = ! $record->exists;
            $record->fill($data)->save();
            AuditLog::create([
                'usuario_id' => $r->user()->id,
                'accion' => 'catalogo.guardado',
                'entidad' => $catalog,
                'entidad_id' => $record->id,
                'detalles' => AuditLogPresenter::catalogDetails($catalog, $record, $wasNew, 'Catálogos'),
            ]);
        });

        return redirect()->route('catalogs.index', $catalog)->with('success', 'Registro guardado.');
    }

    private function applySearch(Builder $query, string $catalog, string $term): void
    {
        $like = "%{$term}%";

        match ($catalog) {
            'clientes' => $query->where(fn (Builder $q) => $q->whereLike('nombre', $like)
                ->orWhereLike('razon_social', $like)
                ->orWhereLike('rfc', $like)
                ->orWhereLike('correo', $like)
                ->orWhereLike('telefono', $like)
                ->orWhereLike('contacto_nombre', $like)
                ->orWhereLike('ciudad_estado', $like)),
            'materiales' => $query->where(fn (Builder $q) => $q->whereLike('nombre', $like)
                ->orWhereLike('tipo', $like)
                ->orWhereLike('descripcion', $like)),
            'productos' => $query->where(fn (Builder $q) => $q->whereLike('codigo_interno', $like)
                ->orWhereLike('codigo_cliente', $like)
                ->orWhereLike('nombre', $like)
                ->orWhereHas('material', fn (Builder $m) => $m->whereLike('nombre', $like))),
            'hornos' => $query->where(fn (Builder $q) => $q->whereLike('nombre', $like)
                ->orWhereLike('estado', $like)),
            'purchases' => $query->where(fn (Builder $q) => $q->whereLike('numero_interno', $like)
                ->orWhereLike('numero_externo', $like)
                ->orWhereHas('client', fn (Builder $c) => $c->whereLike('nombre', $like))),
            'levels' => $query->where(function (Builder $q) use ($like, $term): void {
                $q->whereLike('nombre', $like);
                if (ctype_digit($term)) {
                    $q->orWhere('nivel', (int) $term);
                }
            }),
            default => null,
        };
    }
}
