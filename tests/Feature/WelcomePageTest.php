<?php

use App\Models\Equipo;
use App\Models\InscripcionGrupal;
use App\Models\InscripcionIndividual;
use App\Models\Juego;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('welcome page shows whether the current user is already registered in each game', function () {
    $user = User::factory()->create();

    $individualGame = Juego::create([
        'nombre' => 'Individual test',
        'genero' => 'Test',
        'costo_inscripcion' => 3,
        'fecha_limite_inscripcion' => '2026-12-31',
        'modalidad' => 'individual',
    ]);

    $groupGame = Juego::create([
        'nombre' => 'Group test',
        'genero' => 'Test',
        'costo_inscripcion' => 3,
        'fecha_limite_inscripcion' => '2026-12-31',
        'modalidad' => 'grupo',
    ]);

    InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $individualGame->id,
        'estado' => 'inscrito',
    ]);

    $team = Equipo::create([
        'user_id' => $user->id,
        'id_juego' => $groupGame->id,
        'nombre_equipo' => 'Test team',
        'miembros' => '[]',
    ]);

    InscripcionGrupal::create([
        'id_equipo' => $team->id,
        'id_juego' => $groupGame->id,
        'estado' => 'inscrito',
    ]);

    $gameQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$gameQueries) {
        if (str_contains(strtolower($query->sql), 'from "juegos"')) {
            $gameQueries++;
        }
    });

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('juegosIndividual', 1)
            ->has('juegosGrupo', 1)
            ->where('juegosIndividual.0.estaInscrito', true)
            ->where('juegosGrupo.0.estaInscrito', true));

    expect($gameQueries)->toBe(1);
});

test('cancelled payment registrations do not consume public capacity or block the user', function () {
    $user = User::factory()->create();
    $game = Juego::create([
        'nombre' => 'Cancelled test',
        'genero' => 'Test',
        'costo_inscripcion' => 3,
        'fecha_limite_inscripcion' => '2026-12-31',
        'modalidad' => 'individual',
        'max_participantes' => 1,
    ]);

    $cancelledRegistration = InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $game->id,
        'estado' => 'inscrito',
    ]);
    $cancelledRegistration->estado_pago = 'cancelado';
    $cancelledRegistration->save();

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('juegosIndividual.0.estaInscrito', false)
            ->where('juegosIndividual.0.participantes_inscritos', 0));
});

test('welcome page loads active sponsors from the database, including sponsors without logos', function () {
    Sponsor::create([
        'nombre' => 'Sponsor with logo',
        'url_pagina' => 'https://example.com',
        'url_imagen' => 'https://example.com/logo.png',
        'active' => true,
    ]);

    Sponsor::create([
        'nombre' => 'Sponsor without logo',
        'url_pagina' => null,
        'url_imagen' => null,
        'active' => true,
    ]);

    Sponsor::create([
        'nombre' => 'Inactive sponsor',
        'url_pagina' => null,
        'url_imagen' => null,
        'active' => false,
    ]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('sponsors', 2)
            ->where('sponsors.0.nombre', 'Sponsor with logo')
            ->where('sponsors.1.nombre', 'Sponsor without logo')
            ->where('sponsors.1.url_imagen', null));
});
