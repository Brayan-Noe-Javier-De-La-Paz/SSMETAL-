<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('archivos_adjuntos')) {
            Schema::table('archivos_adjuntos', function (Blueprint $table): void {
                $table->index(['entidad_tipo', 'entidad_id', 'categoria'], 'idx_adjuntos_entidad_cat');
            });
        }

        if (Schema::hasTable('checklist_procesos')) {
            Schema::table('checklist_procesos', function (Blueprint $table): void {
                $table->index(['pedido_id', 'numero', 'estado'], 'idx_checklist_pedido_num_est');
            });
        }

        if (Schema::hasTable('solicitudes_car')) {
            Schema::table('solicitudes_car', function (Blueprint $table): void {
                $table->index(['pedido_id', 'estado'], 'idx_car_pedido_estado');
            });
        }

        if (Schema::hasTable('pedidos')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->index(['pedido_padre_id', 'modelo_estado', 'actualizado_en'], 'idx_pedidos_padre_modelo_act');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('archivos_adjuntos')) {
            Schema::table('archivos_adjuntos', function (Blueprint $table): void {
                $table->dropIndex('idx_adjuntos_entidad_cat');
            });
        }

        if (Schema::hasTable('checklist_procesos')) {
            Schema::table('checklist_procesos', function (Blueprint $table): void {
                $table->dropIndex('idx_checklist_pedido_num_est');
            });
        }

        if (Schema::hasTable('solicitudes_car')) {
            Schema::table('solicitudes_car', function (Blueprint $table): void {
                $table->dropIndex('idx_car_pedido_estado');
            });
        }

        if (Schema::hasTable('pedidos')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->dropIndex('idx_pedidos_padre_modelo_act');
            });
        }
    }
};

