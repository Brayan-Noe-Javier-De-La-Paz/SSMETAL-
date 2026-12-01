<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            if (! Schema::hasColumn('pedidos', 'bloqueo_motivo')) {
                $table->string('bloqueo_motivo', 140)->nullable()->after('observaciones');
            }
            if (! Schema::hasColumn('pedidos', 'bloqueo_desde')) {
                $table->timestamp('bloqueo_desde')->nullable()->after('bloqueo_motivo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            if (Schema::hasColumn('pedidos', 'bloqueo_desde')) {
                $table->dropColumn('bloqueo_desde');
            }
            if (Schema::hasColumn('pedidos', 'bloqueo_motivo')) {
                $table->dropColumn('bloqueo_motivo');
            }
        });
    }
};

