<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('checklist_procesos')) {
            Schema::table('checklist_procesos', function (Blueprint $table): void {
                $table->index(['numero', 'estado', 'pedido_id'], 'checklist_procesos_numero_estado_pedido_indice');
            });
        }

        if (Schema::hasTable('pedidos')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->index(['pedido_padre_id', 'actualizado_en'], 'pedidos_padre_actualizado_indice');
                $table->index(['cantidad_pendiente', 'inicio_programacion'], 'pedidos_pendiente_inicio_indice');
            });
        }

        if (Schema::hasTable('ordenes_compra')) {
            Schema::table('ordenes_compra', function (Blueprint $table): void {
                $table->index(['empresa_id', 'fecha_compromiso'], 'ordenes_compra_empresa_compromiso_indice');
            });
        }

        if (Schema::hasTable('ordenes_trabajo')) {
            Schema::table('ordenes_trabajo', function (Blueprint $table): void {
                $table->index(['estado', 'terminado_en'], 'ordenes_trabajo_estado_terminado_indice');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ordenes_trabajo')) {
            Schema::table('ordenes_trabajo', function (Blueprint $table): void {
                $table->dropIndex('ordenes_trabajo_estado_terminado_indice');
            });
        }

        if (Schema::hasTable('ordenes_compra')) {
            Schema::table('ordenes_compra', function (Blueprint $table): void {
                $table->dropIndex('ordenes_compra_empresa_compromiso_indice');
            });
        }

        if (Schema::hasTable('pedidos')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->dropIndex('pedidos_pendiente_inicio_indice');
                $table->dropIndex('pedidos_padre_actualizado_indice');
            });
        }

        if (Schema::hasTable('checklist_procesos')) {
            Schema::table('checklist_procesos', function (Blueprint $table): void {
                $table->dropIndex('checklist_procesos_numero_estado_pedido_indice');
            });
        }
    }
};

