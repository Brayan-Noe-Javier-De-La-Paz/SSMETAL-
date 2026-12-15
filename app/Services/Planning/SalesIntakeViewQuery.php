<?php

namespace App\Services\Planning;

use App\Models\CastingLevel;
use App\Models\Client;
use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Labels;
use App\Support\Ui\PaymentAlerts;
use App\Support\Ui\SearchableOptions;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Ensambla los catálogos, opciones de búsqueda y alertas para la vista Nuevo pedido (SalesOrderIntake).
 */
class SalesIntakeViewQuery
{
    public function __construct(
        private readonly OrderIntakeValidator $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $validationState
     * @return array<string, mixed>
     */
    public function build(User $user, array $validationState, string $levelId): array
    {
        $poMode = (string) ($validationState['modo_compra'] ?? 'nueva');
        $poClientId = (string) ($validationState['po_cliente_id'] ?? '');
        $existingPoId = (string) ($validationState['orden_compra_id'] ?? '');
        $productId = (string) ($validationState['producto_id'] ?? '');

        $purchaseData = $this->purchaseOptions($poMode, $poClientId, $existingPoId);
        $clientData = $this->clientOptions($purchaseData['selectedClientId']);
        $productData = $this->productOptions($productId);
        $levelData = $this->levelOptions($levelId);
        $financialData = $this->financialOptions($user);
        $missingFields = $this->validator->missingRequiredFields($validationState);

        return array_merge(
            [
                'companies' => Company::query()->orderBy('codigo')->pluck('nombre', 'id')->all(),
                'missingFields' => $missingFields,
                'canSubmit' => $missingFields === [],
            ],
            $purchaseData['view'],
            $clientData,
            $productData,
            $levelData,
            $financialData,
        );
    }

    /**
     * @return array{selectedClientId: int|null, view: array<string, mixed>}
     */
    private function purchaseOptions(string $poMode, string $poClientId, string $existingPoId): array
    {
        /** @var EloquentCollection<int, PurchaseOrder> $purchases */
        $purchases = PurchaseOrder::query()
            ->with(['company:id,codigo', 'client:id,nombre'])
            ->whereNotNull('numero_interno')
            ->where('numero_interno', '!=', '')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $options = [];
        foreach ($purchases as $po) {
            $ext = $po->numero_externo ? " (Ext: {$po->numero_externo})" : '';
            $options[$po->id] = ($po->company?->codigo ?? '')." · {$po->numero_interno}{$ext} — ".($po->client?->nombre ?? '');
        }

        $selectedClientId = null;
        if ($poMode === 'nueva' && is_numeric($poClientId)) {
            $selectedClientId = (int) $poClientId;
        } elseif ($poMode === 'existente' && is_numeric($existingPoId)) {
            $selectedClientId = $purchases->firstWhere('id', (int) $existingPoId)?->cliente_id;
        }

        return [
            'selectedClientId' => $selectedClientId,
            'view' => [
                'purchases' => $options,
                'purchaseSearchOptions' => SearchableOptions::purchaseOrders($purchases),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function clientOptions(?int $selectedClientId): array
    {
        /** @var EloquentCollection<int, Client> $clients */
        $clients = Client::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'razon_social', 'rfc', 'ciudad_estado', 'fecha_constancia_fiscal']);

        return [
            'clients' => $clients->pluck('nombre', 'id')->all(),
            'clientOptions' => SearchableOptions::clients($clients),
            'selectedClient' => $selectedClientId !== null ? $clients->firstWhere('id', $selectedClientId) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function productOptions(string $productId): array
    {
        /** @var EloquentCollection<int, Product> $products */
        $products = Product::query()
            ->with('material:id,nombre')
            ->orderBy('nombre')
            ->get(['id', 'codigo_interno', 'codigo_cliente', 'nombre', 'material_id']);

        return [
            'products' => $products->pluck('nombre', 'id')->all(),
            'productOptions' => SearchableOptions::products($products),
            'selectedProduct' => is_numeric($productId) ? $products->firstWhere('id', (int) $productId) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function levelOptions(string $levelId): array
    {
        return [
            'levels' => CastingLevel::dropdownOptions(),
            'selectedLevel' => is_numeric($levelId) ? CastingLevel::query()->find((int) $levelId) : null,
            'totalLevelCharacteristics' => count(CastingLevel::availableCharacteristics()),
        ];
    }

    /** @return array<string, mixed> */
    private function financialOptions(User $user): array
    {
        $canView = $user->canViewFinancials();

        return [
            'paymentTermsOptions' => Labels::options('payment_terms'),
            'canViewFinancials' => $canView,
            'paymentAlerts' => $canView
                ? PaymentAlerts::summary(5, 5)
                : ['overdue_count' => 0, 'soon_count' => 0, 'total_count' => 0, 'items' => new EloquentCollection],
        ];
    }
}

