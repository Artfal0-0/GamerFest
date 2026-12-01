<?php

use App\Models\Equipo;
use App\Models\InscripcionGrupal;
use App\Models\InscripcionIndividual;
use App\Models\Juego;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

function createCapacityTestGame(string $modality, ?int $limit): Juego
{
    return Juego::create([
        'nombre' => 'Test game',
        'genero' => 'Test',
        'costo_inscripcion' => 0,
        'fecha_limite_inscripcion' => '2026-12-07',
        'modalidad' => $modality,
        'img_id' => 'test-game',
        'active' => true,
        'max_participantes' => $limit,
    ]);
}

function createCapacityTestUser(): User
{
    return User::factory()->create([
        'email_verified_at' => now(),
        'phone' => '0991234567',
    ]);
}

test('individual registration cannot exceed the game limit', function () {
    $game = createCapacityTestGame('individual', 1);
    $registeredUser = createCapacityTestUser();
    $newUser = createCapacityTestUser();

    InscripcionIndividual::create([
        'user_id' => $registeredUser->id,
        'id_juego' => $game->id,
        'estado' => 'inscrito',
    ]);

    $this->actingAs($newUser)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('juegos');

    expect(InscripcionIndividual::query()->where('id_juego', $game->id)->count())->toBe(1);
});

test('group registration counts teams and cannot exceed its limit', function () {
    $game = createCapacityTestGame('grupo', 1);
    $registeredUser = createCapacityTestUser();
    $newUser = createCapacityTestUser();
    $registeredTeam = Equipo::create([
        'user_id' => $registeredUser->id,
        'id_juego' => $game->id,
        'nombre_equipo' => 'Registered team',
        'miembros' => '[]',
    ]);

    Equipo::create([
        'user_id' => $newUser->id,
        'id_juego' => $game->id,
        'nombre_equipo' => 'Waiting team',
        'miembros' => '[]',
    ]);
    InscripcionGrupal::create([
        'id_equipo' => $registeredTeam->id,
        'id_juego' => $game->id,
        'estado' => 'inscrito',
    ]);

    $this->actingAs($newUser)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('juegos');

    expect(InscripcionGrupal::query()->where('id_juego', $game->id)->count())->toBe(1);
});

test('40 registration requires a team with exactly two members', function () {
    $game = createCapacityTestGame('grupo', null);
    $game->update([
        'nombre' => '40 (cartas físicas)',
        'img_id' => '/imgGames/juego-de-40.webp',
        'costo_inscripcion' => 3,
    ]);
    $user = createCapacityTestUser();
    $team = Equipo::create([
        'user_id' => $user->id,
        'id_juego' => $game->id,
        'nombre_equipo' => 'Pareja de prueba',
        'miembros' => json_encode(['Ana']),
    ]);

    $receipt = [
        'valor_comprobante' => 3,
        'comprobante_pago' => "users/{$user->id}/123e4567-e89b-12d3-a456-426614174000.jpg",
        'nro_comprobante' => '12345678',
    ];

    $this->postJson('/api/juegos/cargar-carrito', [
        'juegosInscritos' => [['id' => $game->id]],
    ])->assertOk()->assertJsonPath('total', 3);

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', array_merge([
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
        ], $receipt))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('juegos');

    expect(InscripcionGrupal::query()->where('id_juego', $game->id)->count())->toBe(0);

    $team->update(['miembros' => json_encode(['Ana', 'Luis'])]);

    $this->postJson('/guardar_all_inscripciones', array_merge([
        'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
    ], $receipt))->assertCreated();

    $registration = InscripcionGrupal::query()->where('id_juego', $game->id)->first();
    expect(InscripcionGrupal::query()->where('id_juego', $game->id)->count())->toBe(1)
        ->and((float) $registration->valor_comprobante)->toBe(3.0);
});

test('one receipt can cover multiple games in a cart but cannot be reused by another user', function () {
    $games = collect([
        createCapacityTestGame('individual', null),
        createCapacityTestGame('individual', null),
    ]);
    $games->each->update(['costo_inscripcion' => 5]);
    $user = createCapacityTestUser();
    $otherUser = createCapacityTestUser();
    $receipt = [
        'valor_comprobante' => 10,
        'comprobante_pago' => "users/{$user->id}/123e4567-e89b-12d3-a456-426614174000.jpg",
        'nro_comprobante' => '87654321',
    ];
    $ids = $games->pluck('id')->map(fn ($id) => ['id' => $id])->all();

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', array_merge([
            'juegos' => json_encode($ids, JSON_THROW_ON_ERROR),
        ], $receipt))
        ->assertCreated();

    expect(InscripcionIndividual::query()->where('nro_comprobante', '87654321')->count())->toBe(2);

    $otherGame = createCapacityTestGame('individual', null);
    $otherGame->update(['costo_inscripcion' => 5]);
    $otherReceipt = array_merge($receipt, [
        'valor_comprobante' => 5,
        'comprobante_pago' => "users/{$otherUser->id}/123e4567-e89b-12d3-a456-426614174001.jpg",
        'juegos' => json_encode([['id' => $otherGame->id]], JSON_THROW_ON_ERROR),
    ]);

    $this->actingAs($otherUser)
        ->postJson('/guardar_all_inscripciones', $otherReceipt)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nro_comprobante');
});

test('a payment-cancelled registration no longer occupies a slot', function () {
    $game = createCapacityTestGame('individual', 1);
    $previousUser = createCapacityTestUser();
    $newUser = createCapacityTestUser();

    $cancelledRegistration = InscripcionIndividual::create([
        'user_id' => $previousUser->id,
        'id_juego' => $game->id,
        'estado' => 'inscrito',
    ]);
    $cancelledRegistration->estado_pago = 'cancelado';
    $cancelledRegistration->save();

    $this->actingAs($newUser)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertCreated();

    expect(InscripcionIndividual::query()
        ->where('id_juego', $game->id)
        ->where('estado', '!=', 'cancelado')
        ->where('estado_pago', '!=', 'cancelado')
        ->count())->toBe(1);
});

test('registration closes at 8 PM Ecuador time on December 8, 2026', function () {
    $game = createCapacityTestGame('individual', null);
    $user = createCapacityTestUser();

    Carbon::setTestNow(Carbon::parse('2026-12-08 19:59:59', 'America/Guayaquil'));

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertCreated();

    Carbon::setTestNow(Carbon::parse('2026-12-08 20:00:00', 'America/Guayaquil'));

    $closedGame = createCapacityTestGame('individual', null);
    $this->postJson('/guardar_all_inscripciones', [
        'juegos' => json_encode([['id' => $closedGame->id]], JSON_THROW_ON_ERROR),
        'valor_comprobante' => 0,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('juegos');

    Carbon::setTestNow();
});

test('receipt numbers accept variable-length numbers', function () {
    $game = createCapacityTestGame('individual', null);
    $game->update(['costo_inscripcion' => 5]);
    $user = createCapacityTestUser();
    $receiptNumber = '123456789012345';

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 5,
            'nro_comprobante' => $receiptNumber,
            'comprobante_pago' => "users/{$user->id}/123e4567-e89b-12d3-a456-426614174000.jpg",
        ])
        ->assertCreated();

    expect(InscripcionIndividual::query()->where('nro_comprobante', $receiptNumber)->exists())->toBeTrue();
});

test('receipt numbers must contain only digits', function () {
    $game = createCapacityTestGame('individual', null);
    $user = createCapacityTestUser();

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
            'nro_comprobante' => '1234ABCD',
            'comprobante_pago' => "users/{$user->id}/123e4567-e89b-12d3-a456-426614174000.jpg",
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nro_comprobante');
});

test('a repeated registration reuses the existing row instead of duplicating it', function () {
    $game = createCapacityTestGame('individual', 1);
    $user = createCapacityTestUser();

    InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $game->id,
        'estado' => 'inscrito',
    ]);

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertCreated();

    expect(InscripcionIndividual::query()->where('user_id', $user->id)->where('id_juego', $game->id)->count())->toBe(1);
});

test('a cancelled registration releases its spot and can be reactivated', function () {
    $game = createCapacityTestGame('individual', 1);
    $user = createCapacityTestUser();

    $registration = InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $game->id,
        'estado' => 'cancelado',
    ]);
    $registration->estado_pago = 'cancelado';
    $registration->save();

    $this->actingAs($user)
        ->postJson('/guardar_all_inscripciones', [
            'juegos' => json_encode([['id' => $game->id]], JSON_THROW_ON_ERROR),
            'valor_comprobante' => 0,
        ])
        ->assertCreated();

    expect($registration->fresh()->estado)->toBe('inscrito');
    expect($registration->fresh()->estado_pago)->toBe('pendiente');
    expect(InscripcionIndividual::query()->where('id_juego', $game->id)->count())->toBe(1);
});

test('updating an individual registration cannot move it into a full game', function () {
    $currentGame = createCapacityTestGame('individual', 2);
    $fullGame = createCapacityTestGame('individual', 1);
    $user = createCapacityTestUser();
    $registeredUser = createCapacityTestUser();
    $registration = InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $currentGame->id,
        'estado' => 'inscrito',
    ]);

    InscripcionIndividual::create([
        'user_id' => $registeredUser->id,
        'id_juego' => $fullGame->id,
        'estado' => 'inscrito',
    ]);

    $this->actingAs($user);

    $this->putJson("/api/inscripciones_individuales/{$registration->id}", [
        'user_id' => $user->id,
        'id_juego' => $fullGame->id,
        'estado' => 'inscrito',
        'comprobante_pago' => 'receipt.jpg',
        'nro_comprobante' => '12345678',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_juego');

    expect($registration->fresh()->id_juego)->toBe($currentGame->id);
});

test('the database rejects duplicate registrations for the same participant or team and game', function () {
    $individualGame = createCapacityTestGame('individual', 10);
    $groupGame = createCapacityTestGame('grupo', 10);
    $user = createCapacityTestUser();

    $team = Equipo::create([
        'user_id' => $user->id,
        'id_juego' => $groupGame->id,
        'nombre_equipo' => 'Unique team',
        'miembros' => '[]',
    ]);

    InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $individualGame->id,
        'estado' => 'inscrito',
    ]);
    InscripcionGrupal::create([
        'id_equipo' => $team->id,
        'id_juego' => $groupGame->id,
        'estado' => 'inscrito',
    ]);

    expect(fn () => InscripcionIndividual::create([
        'user_id' => $user->id,
        'id_juego' => $individualGame->id,
        'estado' => 'inscrito',
    ]))->toThrow(QueryException::class);

    expect(fn () => InscripcionGrupal::create([
        'id_equipo' => $team->id,
        'id_juego' => $groupGame->id,
        'estado' => 'inscrito',
    ]))->toThrow(QueryException::class);
});
