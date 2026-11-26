<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = [
            [
                'table' => 'inscripciones_individuales',
                'name' => 'inscripciones_individuales_user_id_id_juego_unique',
                'columns' => ['user_id', 'id_juego'],
            ],
            [
                'table' => 'inscripciones_grupales',
                'name' => 'inscripciones_grupales_id_equipo_id_juego_unique',
                'columns' => ['id_equipo', 'id_juego'],
            ],
        ];

        foreach ($indexes as $index) {
            if (Schema::hasIndex($index['table'], $index['name'])) {
                continue;
            }

            $duplicate = DB::table($index['table'])
                ->select($index['columns'])
                ->groupBy($index['columns'])
                ->havingRaw('COUNT(*) > 1')
                ->first();

            if ($duplicate !== null) {
                throw new RuntimeException(
                    "No se puede agregar {$index['name']}: existen inscripciones duplicadas en {$index['table']}. "
                    .'Revisa esos registros y conserva o combina manualmente los que correspondan antes de migrar.'
                );
            }

            Schema::table($index['table'], function ($table) use ($index): void {
                $table->unique($index['columns'], $index['name']);
            });
        }
    }

    public function down(): void
    {
        foreach ([
            ['inscripciones_individuales', 'inscripciones_individuales_user_id_id_juego_unique'],
            ['inscripciones_grupales', 'inscripciones_grupales_id_equipo_id_juego_unique'],
        ] as [$table, $index]) {
            if (Schema::hasIndex($table, $index)) {
                Schema::table($table, function ($blueprint) use ($index): void {
                    $blueprint->dropUnique($index);
                });
            }
        }
    }
};
