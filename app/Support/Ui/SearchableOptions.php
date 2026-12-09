<?php

namespace App\Support\Ui;

use App\Models\Client;
use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Support\Labels;

/**
 * Formatea colecciones de catálogos al contrato de <x-ui.searchable-select>
 * (`id`, `label`, `code`, `secondaryCode`, `keywords`) en un único punto.
 */
final class SearchableOptions
{
    /**
     * @param  iterable<int, Client|object>  $clients
     * @return array<int, array{id: string, label: string, code: string, secondaryCode: string, keywords: string}>
     */
    public static function clients(iterable $clients): array
    {
        $items = [];
        foreach ($clients as $client) {
            $name = trim((string) $client->nombre);
            $legalName = trim((string) ($client->razon_social ?? ''));
            $secondary = ($legalName !== '' && mb_strtolower($legalName) !== mb_strtolower($name)) ? $legalName : '';

            $items[] = [
                'id' => (string) $client->id,
                'label' => $name,
                'code' => trim((string) ($client->rfc ?? '')),
                'secondaryCode' => $secondary,
                'keywords' => trim((string) ($client->ciudad_estado ?? '')),
            ];
        }

        return $items;
    }

    /**
     * @param  iterable<int, Product|object>  $products
     * @return array<int, array{id: string, label: string, code: string, secondaryCode: string, keywords: string}>
     */
    public static function products(iterable $products): array
    {
        $items = [];
        foreach ($products as $product) {
            $items[] = [
                'id' => (string) $product->id,
                'label' => trim((string) $product->nombre),
                'code' => trim((string) ($product->codigo_interno ?? '')),
                'secondaryCode' => trim((string) ($product->codigo_cliente ?? '')),
                'keywords' => $product instanceof Product && $product->relationLoaded('material') && $product->material
                    ? trim((string) $product->material->nombre)
                    : '',
            ];
        }

        return $items;
    }

    /**
     * @param  iterable<int, Material|object>  $materials
     * @return array<int, array{id: string, label: string, code: string, secondaryCode: string, keywords: string}>
     */
    public static function materials(iterable $materials, bool $includeKind = false): array
    {
        $items = [];
        foreach ($materials as $material) {
            $loadFamily = trim((string) ($material->familia_carga ?? ''));
            $kind = trim((string) ($material->tipo ?? ''));

            $items[] = [
                'id' => (string) $material->id,
                'label' => trim((string) $material->nombre),
                'code' => $loadFamily !== '' ? Labels::get('material_load_family', $loadFamily) : '',
                'secondaryCode' => ($includeKind && $kind !== '') ? Labels::get('material_kind', $kind) : '',
                'keywords' => trim((string) ($material->descripcion ?? '')),
            ];
        }

        return $items;
    }

    /**
     * @param  iterable<int, PurchaseOrder|object>  $purchases
     * @return array<int, array{id: string, label: string, code: string, secondaryCode: string, keywords: string}>
     */
    public static function purchaseOrders(iterable $purchases): array
    {
        $items = [];
        foreach ($purchases as $po) {
            $companyCode = trim((string) ($po->company?->codigo ?? ''));
            $clientName = trim((string) ($po->client?->nombre ?? 'Sin cliente'));
            $label = $companyCode !== '' ? "{$companyCode} · {$clientName}" : $clientName;

            $items[] = [
                'id' => (string) $po->id,
                'label' => $label,
                'code' => trim((string) ($po->numero_interno ?? '')),
                'secondaryCode' => trim((string) ($po->numero_externo ?? '')),
                'keywords' => '',
            ];
        }

        return $items;
    }
}

