<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $poIndexes = array_column(Schema::getIndexes('ordenes_compra'), 'name');

        Schema::table('ordenes_compra', function (Blueprint $table) use ($poIndexes): void {
            if (in_array('ordenes_compra_empresa_id_numero_interno_unico', $poIndexes, true)) {
                $table->dropUnique('ordenes_compra_empresa_id_numero_interno_unico');
            }
            if (! in_array('ordenes_compra_numero_interno_unico', $poIndexes, true)) {
                $table->unique('numero_interno', 'ordenes_compra_numero_interno_unico');
            }
        });

        Schema::table('pedidos', function (Blueprint $table): void {
            if (! Schema::hasColumn('pedidos', 'dibujo_estado')) {
                $table->string('dibujo_estado', 30)->default('pendiente')->after('modelo_recibido');
            }
            if (! Schema::hasColumn('pedidos', 'dibujo_acreditado_en')) {
                $table->timestamp('dibujo_acreditado_en')->nullable()->after('dibujo_estado');
            }
            if (! Schema::hasColumn('pedidos', 'dibujo_acreditado_por')) {
                $table->foreignId('dibujo_acreditado_por')
                    ->nullable()
                    ->after('dibujo_acreditado_en')
                    ->constrained('usuarios')
                    ->restrictOnDelete();
            }
            if (! Schema::hasColumn('pedidos', 'modelo_estado')) {
                $table->string('modelo_estado', 30)->default('pendiente')->after('dibujo_acreditado_por');
            }
            if (! Schema::hasColumn('pedidos', 'modelo_origen')) {
                $table->string('modelo_origen', 20)->nullable()->after('modelo_estado');
            }
            if (! Schema::hasColumn('pedidos', 'modelo_acreditado_en')) {
                $table->timestamp('modelo_acreditado_en')->nullable()->after('modelo_origen');
            }
        });

        $orderIndexes = array_column(Schema::getIndexes('pedidos'), 'name');
        if (! in_array('pedidos_flujo_modelo_indice', $orderIndexes, true)) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->index(['dibujo_estado', 'modelo_estado'], 'pedidos_flujo_modelo_indice');
            });
        }

        Schema::table('solicitudes_car', function (Blueprint $table): void {
            if (! Schema::hasColumn('solicitudes_car', 'tipo')) {
                $table->string('tipo', 10)->default('CAR')->after('numero_ciclo');
            }
            if (! Schema::hasColumn('solicitudes_car', 'categoria_origen')) {
                $table->string('categoria_origen', 30)->default('fabricacion_interna')->after('tipo');
            }
            if (! Schema::hasColumn('solicitudes_car', 'proveedor_externo')) {
                $table->string('proveedor_externo', 160)->nullable()->after('categoria_origen');
            }
        });

        $carIndexes = array_column(Schema::getIndexes('solicitudes_car'), 'name');
        if (! in_array('solicitudes_car_tipo_estado_indice', $carIndexes, true)) {
            Schema::table('solicitudes_car', function (Blueprint $table): void {
                $table->index(['tipo', 'estado'], 'solicitudes_car_tipo_estado_indice');
            });
        }

        Schema::table('materiales', function (Blueprint $table): void {
            if (! Schema::hasColumn('materiales', 'familia_carga')) {
                $table->string('familia_carga', 20)->nullable()->after('tipo');
            }
        });

        $materialIndexes = array_column(Schema::getIndexes('materiales'), 'name');
        if (! in_array('materiales_tipo_familia_indice', $materialIndexes, true)) {
            Schema::table('materiales', function (Blueprint $table): void {
                $table->index(['tipo', 'familia_carga'], 'materiales_tipo_familia_indice');
            });
        }

        $this->backfillMaterialFamilies();
    }

    public function down(): void
    {
        $materialIndexes = array_column(Schema::getIndexes('materiales'), 'name');
        Schema::table('materiales', function (Blueprint $table) use ($materialIndexes): void {
            if (in_array('materiales_tipo_familia_indice', $materialIndexes, true)) {
                $table->dropIndex('materiales_tipo_familia_indice');
            }
            if (Schema::hasColumn('materiales', 'familia_carga')) {
                $table->dropColumn('familia_carga');
            }
        });

        $carIndexes = array_column(Schema::getIndexes('solicitudes_car'), 'name');
        Schema::table('solicitudes_car', function (Blueprint $table) use ($carIndexes): void {
            if (in_array('solicitudes_car_tipo_estado_indice', $carIndexes, true)) {
                $table->dropIndex('solicitudes_car_tipo_estado_indice');
            }
            foreach (['proveedor_externo', 'categoria_origen', 'tipo'] as $column) {
                if (Schema::hasColumn('solicitudes_car', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        $orderIndexes = array_column(Schema::getIndexes('pedidos'), 'name');
        Schema::table('pedidos', function (Blueprint $table) use ($orderIndexes): void {
            if (in_array('pedidos_flujo_modelo_indice', $orderIndexes, true)) {
                $table->dropIndex('pedidos_flujo_modelo_indice');
            }
            if (Schema::hasColumn('pedidos', 'dibujo_acreditado_por')) {
                $table->dropConstrainedForeignId('dibujo_acreditado_por');
            }
            foreach (['modelo_acreditado_en', 'modelo_origen', 'modelo_estado', 'dibujo_acreditado_en', 'dibujo_estado'] as $column) {
                if (Schema::hasColumn('pedidos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        $poIndexes = array_column(Schema::getIndexes('ordenes_compra'), 'name');
        Schema::table('ordenes_compra', function (Blueprint $table) use ($poIndexes): void {
            if (in_array('ordenes_compra_numero_interno_unico', $poIndexes, true)) {
                $table->dropUnique('ordenes_compra_numero_interno_unico');
            }
            if (! in_array('ordenes_compra_empresa_id_numero_interno_unico', $poIndexes, true)) {
                $table->unique(['empresa_id', 'numero_interno'], 'ordenes_compra_empresa_id_numero_interno_unico');
            }
        });
    }

    private function backfillMaterialFamilies(): void
    {
        $rows = DB::table('materiales')
            ->where('tipo', 'fundicion')
            ->whereNull('familia_carga')
            ->get(['id', 'nombre']);

        foreach ($rows as $row) {
            $name = mb_strtolower((string) $row->nombre);
            $family = (str_contains($name, 'hierro') || str_contains($name, 'nodular'))
                ? 'hierro_gris'
                : 'acero';

            DB::table('materiales')
                ->where('id', $row->id)
                ->update(['familia_carga' => $family]);
        }
    }
};

