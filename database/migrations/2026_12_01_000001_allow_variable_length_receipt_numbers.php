<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes_pago', function (Blueprint $table): void {
            $table->string('nro_comprobante', 255)->change();
        });
    }

    public function down(): void
    {
        $hasLongReceiptNumbers = DB::table('comprobantes_pago')
            ->whereRaw('LENGTH(TRIM(nro_comprobante)) > 8')
            ->exists();

        if ($hasLongReceiptNumbers) {
            throw new RuntimeException('Cannot restore 8-character receipt numbers while longer numbers exist.');
        }

        Schema::table('comprobantes_pago', function (Blueprint $table): void {
            $table->char('nro_comprobante', 8)->change();
        });
    }
};
