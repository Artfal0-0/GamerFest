<?php

use App\Models\Equipo;
use App\Models\Juego;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create(['phone' => '555-0101']);
    $this->game = Juego::create([
        'nombre' => 'Juego de prueba',
        'genero' => 'Prueba',
        'costo_inscripcion' => 0,
        'fecha_limite_inscripcion' => '2026-12-01',
        'modalidad' => 'grupo',
    ]);
    $this->team = Equipo::create([
        'user_id' => $this->owner->id,
        'id_juego' => $this->game->id,
        'nombre_equipo' => 'Equipo original',
        'miembros' => json_encode(['Ana', 'Luis']),
    ]);
});

it('allows the owner to rename the team and its existing members', function () {
    $this->actingAs($this->owner)
        ->putJson("/equipos/{$this->team->id}", [
            'nombre_equipo' => 'Equipo actualizado',
            'miembros' => json_encode(['Ana María', 'Luis Alberto']),
        ])
        ->assertOk();

    expect($this->team->fresh()->nombre_equipo)->toBe('Equipo actualizado')
        ->and(json_decode($this->team->fresh()->miembros, true))->toBe(['Ana María', 'Luis Alberto']);
});

it('rejects removing a member from an existing team', function () {
    $this->actingAs($this->owner)
        ->putJson("/equipos/{$this->team->id}", [
            'nombre_equipo' => 'Equipo original',
            'miembros' => json_encode(['Ana']),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('miembros');

    expect(json_decode($this->team->fresh()->miembros, true))->toBe(['Ana', 'Luis']);
});

it('rejects adding a member to an existing team', function () {
    $this->actingAs($this->owner)
        ->putJson("/equipos/{$this->team->id}", [
            'nombre_equipo' => 'Equipo original',
            'miembros' => json_encode(['Ana', 'Luis', 'Eva']),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('miembros');

    expect(json_decode($this->team->fresh()->miembros, true))->toBe(['Ana', 'Luis']);
});

it('prevents a different user from editing the team', function () {
    $otherUser = User::factory()->create(['phone' => '555-0102']);

    $this->actingAs($otherUser)
        ->putJson("/equipos/{$this->team->id}", [
            'nombre_equipo' => 'Equipo ajeno',
            'miembros' => json_encode(['Ana', 'Luis']),
        ])
        ->assertForbidden();

    expect($this->team->fresh()->nombre_equipo)->toBe('Equipo original');
});

it('allows creating a team with the exact required roster size', function (string $gameName, int $memberCount) {
    $this->game->update(['nombre' => $gameName]);

    $this->actingAs($this->owner)
        ->postJson('/equipos', [
            'user_id' => $this->owner->id,
            'id_juego' => $this->game->id,
            'nombre_equipo' => "Equipo {$gameName}",
            'miembros' => json_encode(array_fill(0, $memberCount, 'Integrante')),
        ])
        ->assertCreated();
})->with([
    ['40 (cartas físicas)', 2],
    ['Left 4 Dead 2', 4],
    ['COD Mobile', 5],
    ['Valorant', 5],
]);

it('rejects creating a team without its exact required roster size', function (string $gameName, int $memberCount) {
    $this->game->update(['nombre' => $gameName]);

    $this->actingAs($this->owner)
        ->postJson('/equipos', [
            'user_id' => $this->owner->id,
            'id_juego' => $this->game->id,
            'nombre_equipo' => "Equipo incompleto {$gameName}",
            'miembros' => json_encode(array_fill(0, $memberCount - 1, 'Integrante')),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('miembros');

    $this->assertDatabaseMissing('equipos', ['nombre_equipo' => "Equipo incompleto {$gameName}"]);
})->with([
    ['40 (cartas físicas)', 2],
    ['Left 4 Dead 2', 4],
    ['COD Mobile', 5],
    ['Valorant', 5],
]);

it('rejects creating a 40 team with more than two members', function () {
    $this->game->update(['nombre' => '40 (cartas físicas)']);

    $this->actingAs($this->owner)
        ->postJson('/equipos', [
            'user_id' => $this->owner->id,
            'id_juego' => $this->game->id,
            'nombre_equipo' => 'Equipo de tres',
            'miembros' => json_encode(['Ana', 'Luis', 'Eva']),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('miembros');

    $this->assertDatabaseMissing('equipos', ['nombre_equipo' => 'Equipo de tres']);
});
