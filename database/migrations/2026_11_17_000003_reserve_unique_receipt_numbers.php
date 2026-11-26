<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('comprobantes_pago')) {
            Schema::create('comprobantes_pago', function (Blueprint $table): void {
                $table->id();
                $table->char('nro_comprobante', 8)->unique();
                $table->unsignedBigInteger('user_id');
                $table->timestamps();
            });
        }

        $receipts = DB::table('inscripciones_individuales')
            ->whereNotNull('nro_comprobante')
            ->get(['nro_comprobante', 'user_id'])
            ->concat(
                DB::table('inscripciones_grupales')
                    ->join('equipos', 'equipos.id', '=', 'inscripciones_grupales.id_equipo')
                    ->whereNotNull('inscripciones_grupales.nro_comprobante')
                    ->get([
                        'inscripciones_grupales.nro_comprobante',
                        'equipos.user_id',
                    ]),
            );

        foreach ($receipts as $receipt) {
            $number = trim((string) $receipt->nro_comprobante);

            if (! preg_match('/\A[0-9]{8}\z/', $number)) {
                continue;
            }

            $alreadyImported = DB::table('comprobantes_pago')
                ->where('nro_comprobante', $number)
                ->exists();

            if ($alreadyImported) {
                continue;
            }

            DB::table('comprobantes_pago')->insert([
                'nro_comprobante' => $number,
                'user_id' => $receipt->user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_pago');
    }
};
