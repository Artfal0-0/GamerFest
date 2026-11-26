<?php

namespace Database\Seeders;

use App\Models\Juego;
use Illuminate\Database\Seeder;

class GamesSeeder extends Seeder
{
    public function run(): void
    {
        $fechaLimite = '2026-12-07';
        $juegos = [
            [
                'nombre' => 'COD Mobile',
                'genero' => 'Shooter',
                'costo_inscripcion' => 25.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'grupo',
                'img_id' => '/imgGames/cod-mobile.webp',
                'reglamentos_pdf' => '/reglamento/cod-mobile.pdf',
                'max_participantes' => 12,
            ],
            [
                'nombre' => 'Valorant',
                'genero' => 'Shooter',
                'costo_inscripcion' => 25.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'grupo',
                'img_id' => '/imgGames/valorant.webp',
                'reglamentos_pdf' => '/reglamento/valorant.pdf',
                'legacy_img_ids' => ['valorant'],
                'max_participantes' => 8,
            ],
            [
                'nombre' => 'Left 4 Dead 2',
                'genero' => 'Shooter',
                'costo_inscripcion' => 25.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'grupo',
                'img_id' => '/imgGames/left-4-dead-2.webp',
                'reglamentos_pdf' => '/reglamento/left-4-dead-2.pdf',
                'max_participantes' => 16,
            ],
            [
                'nombre' => 'FIFA 26',
                'genero' => 'Deportes',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/fifa-26.webp',
                'reglamentos_pdf' => '/reglamento/fifa-26.pdf',
                'legacy_img_ids' => ['fifa'],
                'max_participantes' => 32,
            ],
            [
                'nombre' => 'Clash Royale',
                'genero' => 'Estrategia',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/clash-royale.webp',
                'reglamentos_pdf' => '/reglamento/clash-royale.pdf',
                'legacy_img_ids' => ['clash'],
                'max_participantes' => 64,
            ],
            [
                'nombre' => 'Dragon Ball Sparking Zero',
                'genero' => 'Peleas',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/dragon-ball-sparking-zero.webp',
                'reglamentos_pdf' => '/reglamento/dragon-ball-sparking-zero.pdf',
                'legacy_img_ids' => ['dragon_ball'],
                'max_participantes' => 32,
            ],
            [
                'nombre' => 'Mortal Kombat XL',
                'genero' => 'Peleas',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/mortal-kombat-xl.webp',
                'reglamentos_pdf' => '/reglamento/mortal-kombat-xl.pdf',
                'legacy_img_ids' => ['mortal'],
                'max_participantes' => 32,
            ],
            [
                'nombre' => 'Fortnite',
                'genero' => 'Battle Royale',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/fortnite.webp',
                'reglamentos_pdf' => '/reglamento/fortnite.pdf',
                'legacy_img_ids' => ['fornite'],
                'max_participantes' => 100,
            ],
            [
                'nombre' => 'Free Fire',
                'genero' => 'Battle Royale',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/free-fire.webp',
                'reglamentos_pdf' => '/reglamento/free-fire.pdf',
                'legacy_img_ids' => ['free_ind'],
                'max_participantes' => 32,
            ],
            [
                'nombre' => 'King of Fighters',
                'genero' => 'Peleas',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/king-of-fighters.webp',
                'reglamentos_pdf' => '/reglamento/king-of-fighters.pdf',
                'max_participantes' => null,
            ],
            [
                'nombre' => 'Smash Bros Ultimate',
                'genero' => 'Peleas',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'individual',
                'img_id' => '/imgGames/smash-bros-ultimate.webp',
                'reglamentos_pdf' => '/reglamento/smash-bros-ultimate.pdf',
                'max_participantes' => 16,
            ],
            [
                'nombre' => '40 (cartas físicas)',
                'genero' => 'Cartas',
                'costo_inscripcion' => 3.00,
                'fecha_limite_inscripcion' => $fechaLimite,
                'modalidad' => 'grupo',
                'img_id' => '/imgGames/juego-de-40.webp',
                'reglamentos_pdf' => '/reglamento/juego-de-40.pdf',
                'max_participantes' => null,
            ],
        ];

        $activeGameIds = [];

        foreach ($juegos as $datosJuego) {
            $legacyImageIds = $datosJuego['legacy_img_ids'] ?? [];
            unset($datosJuego['legacy_img_ids']);

            $juego = Juego::query()
                ->where(function ($query) use ($datosJuego, $legacyImageIds): void {
                    $query->where('img_id', $datosJuego['img_id']);

                    if ($legacyImageIds !== []) {
                        $query->orWhereIn('img_id', $legacyImageIds);
                    }
                })
                ->first();

            $juego ??= new Juego;
            $juego->fill($datosJuego);
            $juego->active = true;
            $juego->save();

            $activeGameIds[] = $juego->id;
        }

        Juego::query()
            ->whereNotIn('id', $activeGameIds)
            ->update(['active' => false]);
    }
}
