<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('juegos')
            ->where('nombre', '40 (cartas físicas)')
            ->orWhere('img_id', '/imgGames/juego-de-40.webp')
            ->update(['modalidad' => 'grupo']);
    }

    public function down(): void
    {
        $gameIds = DB::table('juegos')
            ->where('nombre', '40 (cartas físicas)')
            ->orWhere('img_id', '/imgGames/juego-de-40.webp')
            ->pluck('id');

        if ($gameIds->isNotEmpty() && DB::table('inscripciones_grupales')->whereIn('id_juego', $gameIds)->exists()) {
            throw new \RuntimeException('No se puede revertir la modalidad del juego 40 mientras existan inscripciones grupales.');
        }

        DB::table('juegos')->whereIn('id', $gameIds)->update(['modalidad' => 'individual']);
    }
};
