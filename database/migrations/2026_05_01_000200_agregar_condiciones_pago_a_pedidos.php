<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pedidos')) {
            return;
        }

        if (! Schema::hasColumn('pedidos', 'tipo_pago')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->string('tipo_pago', 40)->nullable()->after('observaciones');
            });
        }

        if (! Schema::hasColumn('pedidos', 'monto_total')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->decimal('monto_total', 12, 2)->nullable()->after('tipo_pago');
            });
        }

        if (! Schema::hasColumn('pedidos', 'monto_anticipo')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->decimal('monto_anticipo', 12, 2)->nullable()->after('monto_total');
            });
        }

        if (! Schema::hasColumn('pedidos', 'saldo_pendiente')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->decimal('saldo_pendiente', 12, 2)->nullable()->after('monto_anticipo');
            });
        }

        if (! Schema::hasColumn('pedidos', 'fecha_proximo_pago')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->date('fecha_proximo_pago')->nullable()->after('saldo_pendiente');
                $table->index('fecha_proximo_pago', 'pedidos_fecha_proximo_pago_indice');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pedidos')) {
            return;
        }

        Schema::table('pedidos', function (Blueprint $table): void {
            if (Schema::hasColumn('pedidos', 'fecha_proximo_pago')) {
                $table->dropIndex('pedidos_fecha_proximo_pago_indice');
                $table->dropColumn('fecha_proximo_pago');
            }
            if (Schema::hasColumn('pedidos', 'saldo_pendiente')) {
                $table->dropColumn('saldo_pendiente');
            }
            if (Schema::hasColumn('pedidos', 'monto_anticipo')) {
                $table->dropColumn('monto_anticipo');
            }
            if (Schema::hasColumn('pedidos', 'monto_total')) {
                $table->dropColumn('monto_total');
            }
            if (Schema::hasColumn('pedidos', 'tipo_pago')) {
                $table->dropColumn('tipo_pago');
            }
        });
    }
};

