<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InscripcionIndividual;
use App\Models\InscripcionGrupal;
use App\Models\Equipo;
use App\Models\Juego;
use App\Support\RegistrationWindow;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use JsonException;

class InscripcionIndividualController extends Controller
{
    public function index()
    {
        try {
            $inscripciones = InscripcionIndividual::all();
            return response()->json($inscripciones);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al obtener las inscripciones: " . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'in:'.$request->user()->id],
            'id_juego' => 'required|integer|exists:juegos,id',
            'estado' => 'required|in:inscrito',
            'comprobante_pago' => 'required|string',
            'nro_comprobante' => ['required', 'string', 'max:255', 'regex:/\A[0-9]+\z/'],
        ]);

        $inscripcion = DB::transaction(function () use ($data): InscripcionIndividual {
            $juego = Juego::query()
                ->whereKey($data['id_juego'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($juego->modalidad !== 'individual' || ! $juego->active) {
                throw ValidationException::withMessages([
                    'id_juego' => 'El juego seleccionado no acepta inscripciones individuales.',
                ]);
            }

            if (! RegistrationWindow::isOpen()) {
                throw ValidationException::withMessages([
                    'id_juego' => 'Las inscripciones cerraron el 8 de diciembre de 2026 a las 20:00 (hora de Ecuador).',
                ]);
            }

            $this->reserveReceiptNumber($data['nro_comprobante'], (int) $data['user_id'], collect([$juego]));

            $inscripcion = InscripcionIndividual::firstOrNew([
                'user_id' => $data['user_id'],
                'id_juego' => $juego->id,
            ]);

            if (! $inscripcion->exists || $inscripcion->estado === 'cancelado') {
                $this->assertHasAvailableCapacity($juego, 'id_juego');
                $inscripcion->estado = 'inscrito';
                $inscripcion->estado_pago = 'pendiente';
            }

            $inscripcion->comprobante_pago = $data['comprobante_pago'];
            $inscripcion->nro_comprobante = $data['nro_comprobante'];
            $inscripcion->valor_comprobante = $juego->costo_inscripcion;
            $inscripcion->save();

            return $inscripcion;
        });

        return response()->json([
            'data' => $inscripcion,
            'message' => 'Inscripcion creada exitosamente',
        ], 201);
    }

    public function show(InscripcionIndividual $inscripcionIndividual)
    {
        try {
            return response()->json($inscripcionIndividual);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al obtener la inscripcion: " . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, InscripcionIndividual $inscripcionIndividual)
    {
        abort_unless((int) $inscripcionIndividual->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'in:'.$request->user()->id],
            'id_juego' => 'required|integer|exists:juegos,id',
            'estado' => 'required|in:inscrito,asistido,cancelado',
            'comprobante_pago' => 'required|string',
            'nro_comprobante' => ['required', 'string', 'max:255', 'regex:/\A[0-9]+\z/'],
        ]);

        $inscripcion = DB::transaction(function () use ($data, $inscripcionIndividual): InscripcionIndividual {
            $juego = Juego::query()
                ->whereKey($data['id_juego'])
                ->lockForUpdate()
                ->firstOrFail();
            $inscripcion = InscripcionIndividual::query()
                ->whereKey($inscripcionIndividual->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($juego->modalidad !== 'individual' || (! $juego->active && $data['estado'] !== 'cancelado')) {
                throw ValidationException::withMessages([
                    'id_juego' => 'El juego seleccionado no acepta inscripciones individuales.',
                ]);
            }

            if ($data['estado'] !== 'cancelado' && ! RegistrationWindow::isOpen()) {
                throw ValidationException::withMessages([
                    'id_juego' => 'Las inscripciones cerraron el 8 de diciembre de 2026 a las 20:00 (hora de Ecuador).',
                ]);
            }

            $duplicate = InscripcionIndividual::query()
                ->where('user_id', $data['user_id'])
                ->where('id_juego', $juego->id)
                ->whereKeyNot($inscripcion->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'id_juego' => 'Ya existe una inscripción para este juego.',
                ]);
            }

            $isTakingSpot = $data['estado'] !== 'cancelado'
                && (
                    (int) $inscripcion->id_juego !== (int) $juego->id
                    || $inscripcion->estado === 'cancelado'
                    || $inscripcion->estado_pago === 'cancelado'
                );

            if ($isTakingSpot) {
                $this->assertHasAvailableCapacity($juego, 'id_juego');
            }

            if ($data['estado'] !== 'cancelado') {
                $this->reserveReceiptNumber($data['nro_comprobante'], (int) $data['user_id'], collect([$juego]));
            }

            $inscripcion->fill($data);
            $inscripcion->valor_comprobante = $juego->costo_inscripcion;
            $inscripcion->save();

            return $inscripcion;
        });

        return response()->json([
            'data' => $inscripcion,
            'message' => 'Inscripcion actualizada exitosamente',
        ]);
    }

    public function destroy(InscripcionIndividual $inscripcionIndividual)
    {
        try {
            $inscripcionIndividual->delete();

            return response()->json([
                'message' => 'Inscripcion eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al eliminar la inscripcion: " . $e->getMessage()], 500);
        }
    }

    public function guardar_all_inscripciones(Request $request)
    {
        if (! RegistrationWindow::isOpen()) {
            throw ValidationException::withMessages([
                'juegos' => 'Las inscripciones cerraron el 8 de diciembre de 2026 a las 20:00 (hora de Ecuador).',
            ]);
        }

        $data = $request->validate([
            'juegos' => 'required|string|max:10000',
            'comprobante_pago' => 'nullable|string|max:512',
            'nro_comprobante' => ['nullable', 'string', 'max:255', 'regex:/\A[0-9]+\z/'],
            'valor_comprobante' => 'required|numeric|min:0',
        ]);

        try {
            $juegos = json_decode($data['juegos'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'juegos' => 'La lista de juegos no tiene un formato válido.',
            ]);
        }

        if (! is_array($juegos) || count($juegos) < 1 || count($juegos) > 20) {
            throw ValidationException::withMessages([
                'juegos' => 'Selecciona entre 1 y 20 juegos.',
            ]);
        }

        $ids = array_map(
            static fn ($juego) => is_array($juego) ? filter_var($juego['id'] ?? null, FILTER_VALIDATE_INT) : false,
            $juegos,
        );

        if (in_array(false, $ids, true) || count(array_unique($ids)) !== count($ids)) {
            throw ValidationException::withMessages([
                'juegos' => 'La selección de juegos no es válida.',
            ]);
        }

        $juegosDisponibles = Juego::query()
            ->where('active', true)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($juegosDisponibles->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'juegos' => 'Uno o más juegos seleccionados ya no están disponibles.',
            ]);
        }

        $total = (float) $juegosDisponibles->sum(
            static fn (Juego $juego): float => $juego->costoInscripcionPorRegistro(),
        );
        $comprobante = $data['comprobante_pago'] ?? null;
        $userId = (int) $request->user()->id;

        if (abs($total - (float) $data['valor_comprobante']) > 0.01) {
            throw ValidationException::withMessages([
                'valor_comprobante' => 'El total enviado no coincide con el precio actual de los juegos.',
            ]);
        }

        if ($total > 0 && (! is_string($comprobante) || $comprobante === '')) {
            throw ValidationException::withMessages([
                'comprobante_pago' => 'Debes subir el comprobante de pago.',
            ]);
        }

        if ($comprobante !== null && ! preg_match(
            '/\Ausers\/' . $userId . '\/[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.(?:jpg|png|webp)\z/i',
            $comprobante,
        )) {
            throw ValidationException::withMessages([
                'comprobante_pago' => 'La ruta del comprobante no es válida.',
            ]);
        }

        if ($total > 0 && empty($data['nro_comprobante'])) {
            throw ValidationException::withMessages([
                'nro_comprobante' => 'Ingresa un número de comprobante.',
            ]);
        }

        DB::transaction(function () use ($ids, $userId, $comprobante, $data, $total): void {
            $juegosBloqueados = Juego::query()
                ->whereIn('id', $ids)
                ->where('active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($juegosBloqueados->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'juegos' => 'Uno o más juegos seleccionados ya no están disponibles.',
                ]);
            }

            if (! RegistrationWindow::isOpen()) {
                throw ValidationException::withMessages([
                    'juegos' => 'Las inscripciones cerraron el 8 de diciembre de 2026 a las 20:00 (hora de Ecuador).',
                ]);
            }

            if ($total > 0) {
                $this->reserveReceiptNumber($data['nro_comprobante'], $userId, $juegosBloqueados);
            }

            foreach ($ids as $idJuego) {
                $juego = $juegosBloqueados->get($idJuego);

                if ($juego->modalidad === 'grupo') {
                    $equipo = Equipo::query()
                        ->where('user_id', $userId)
                        ->where('id_juego', $juego->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $equipo) {
                        throw ValidationException::withMessages([
                            'juegos' => "Necesitas crear un equipo para {$juego->nombre} antes de inscribirte.",
                        ]);
                    }

                    if ($juego->esJuegoDe40()) {
                        $miembros = json_decode($equipo->miembros, true);

                        if (! is_array($miembros) || ! array_is_list($miembros) || count($miembros) !== 2) {
                            throw ValidationException::withMessages([
                                'juegos' => 'El juego 40 requiere un equipo con exactamente 2 integrantes.',
                            ]);
                        }
                    }

                    $inscripcion = InscripcionGrupal::firstOrNew([
                        'id_equipo' => $equipo->id,
                        'id_juego' => $juego->id,
                    ]);
                } else {
                    $inscripcion = InscripcionIndividual::firstOrNew([
                        'user_id' => $userId,
                        'id_juego' => $juego->id,
                    ]);
                }

                if (
                    ! $inscripcion->exists
                    || $inscripcion->estado === 'cancelado'
                    || $inscripcion->estado_pago === 'cancelado'
                ) {
                    $this->assertHasAvailableCapacity($juego);
                    $inscripcion->estado = 'inscrito';
                    $inscripcion->comprobante_pago = $comprobante;
                    $inscripcion->estado_pago = 'pendiente';
                }

                $inscripcion->nro_comprobante = $data['nro_comprobante'] ?? null;
                $inscripcion->valor_comprobante = $juego->costoInscripcionPorRegistro();
                $inscripcion->save();
            }
        });

        return response()->json([
            'message' => 'Inscripción creada exitosamente.',
        ], 201);
    }

    private function assertHasAvailableCapacity(Juego $juego, string $field = 'juegos'): void
    {
        if ($juego->max_participantes === null) {
            return;
        }

        $inscripcionesActivas = $juego->modalidad === 'grupo'
            ? InscripcionGrupal::query()
                ->where('id_juego', $juego->id)
                ->where('estado', '!=', 'cancelado')
                ->where('estado_pago', '!=', 'cancelado')
                ->count()
            : InscripcionIndividual::query()
                ->where('id_juego', $juego->id)
                ->where('estado', '!=', 'cancelado')
                ->where('estado_pago', '!=', 'cancelado')
                ->count();

        if ($inscripcionesActivas >= (int) $juego->max_participantes) {
            $unidad = $juego->modalidad === 'grupo' ? 'equipos' : 'personas';

            throw ValidationException::withMessages([
                $field => "El cupo de {$unidad} para {$juego->nombre} ya está completo.",
            ]);
        }
    }

    private function reserveReceiptNumber(string $receiptNumber, int $userId, $games): void
    {
        $existingReceipt = DB::table('comprobantes_pago')
            ->where('nro_comprobante', $receiptNumber)
            ->first();

        if ($existingReceipt !== null) {
            $canReuseReceipt = (int) $existingReceipt->user_id === $userId
                && $games->every(function (Juego $game) use ($receiptNumber, $userId): bool {
                    if ($game->modalidad === 'grupo') {
                        $team = Equipo::query()
                            ->where('user_id', $userId)
                            ->where('id_juego', $game->id)
                            ->first();

                        return $team !== null && InscripcionGrupal::query()
                            ->where('id_equipo', $team->id)
                            ->where('id_juego', $game->id)
                            ->where('nro_comprobante', $receiptNumber)
                            ->where('estado', '!=', 'cancelado')
                            ->where('estado_pago', '!=', 'cancelado')
                            ->exists();
                    }

                    return InscripcionIndividual::query()
                        ->where('user_id', $userId)
                        ->where('id_juego', $game->id)
                        ->where('nro_comprobante', $receiptNumber)
                        ->where('estado', '!=', 'cancelado')
                        ->where('estado_pago', '!=', 'cancelado')
                        ->exists();
                });

            if ($canReuseReceipt) {
                return;
            }

            throw ValidationException::withMessages([
                'nro_comprobante' => 'Este número de comprobante ya fue utilizado.',
            ]);
        }

        try {
            DB::table('comprobantes_pago')->insert([
                'nro_comprobante' => $receiptNumber,
                'user_id' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                throw ValidationException::withMessages([
                    'nro_comprobante' => 'Este número de comprobante ya fue utilizado.',
                ]);
            }

            throw $exception;
        }
    }

    public function get_inscripciones_by_game(Request $request)
    {
        try {
            $idJuego = $request->input('game');

            if ($idJuego) {
                $juego = Juego::find($idJuego);
                if (!$juego) {
                    return response()->json(['error' => 'Juego no encontrado'], 404);
                }

                // Obtiene las inscripciones individuales y grupales basadas en el juego
                $inscripcionesIndividuales = $juego->inscripcionesIndividuales()
                    ->with([
                        'user' => function ($query) {
                            $query->select('id', 'name', 'phone');
                        }
                    ])
                    ->select('id', 'user_id', 'estado_pago', 'id_juego', 'nro_comprobante', 'comprobante_pago', 'valor_comprobante') // incluye nro_comprobante y valor_comprobante
                    ->paginate(100)
                    ->map(function ($inscripcion) use ($juego) {
                        $inscripcion->nombre_juego = $juego->nombre; // incluye nombre del juego
                        return $inscripcion;
                    });

                $inscripcionesGrupales = $juego->inscripcionesGrupales()
                    ->with([
                        'equipo' => function ($query) {
                            $query->select('id', 'nombre_equipo', 'miembros', 'user_id')
                                ->with([
                                    'user' => function ($query) {
                                        $query->select('id', 'name', 'phone');
                                    }
                                ]);
                        }
                    ])
                    ->select('id', 'id_equipo', 'estado_pago', 'id_juego', 'nro_comprobante', 'comprobante_pago', 'valor_comprobante') // incluye nro_comprobante y valor_comprobante
                    ->paginate(10)
                    ->map(function ($inscripcion) use ($juego) {
                        $inscripcion->nombre_juego = $juego->nombre; // incluye nombre del juego
                        // incluye los datos del equipo y el usuario
                        if ($inscripcion->equipo) {
                            $inscripcion->nombre_equipo = $inscripcion->equipo->nombre_equipo;
                            $inscripcion->miembros = $inscripcion->equipo->miembros;
                            if ($inscripcion->equipo->user) {
                                $inscripcion->nombre_usuario = $inscripcion->equipo->user->nombre;
                            }
                        }
                        return $inscripcion;
                    });

                // puedes personalizar los datos que envías aquí, según tus necesidades
                return response()->json([
                    'inscripcionesIndividuales' => $inscripcionesIndividuales,
                    'inscripcionesGrupales' => $inscripcionesGrupales
                ]);
            }

            return response()->json(['error' => 'ID de juego no especificado'], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ha ocurrido un error: ' . $e->getMessage()], 500);
        }
    }

    public function get_mis_inscripciones(Request $request): Response
    {
        // Obteniendo el usuario autenticado
        $user = Auth::guard('web')->user();

        // Verifica que $user sea instancia de App\Models\User antes de llamar a hasRole
        $role = false;
        if ($user instanceof \App\Models\User) {
            $role = $user->hasRole("admin");
        }

        // Recuperando las inscripciones individuales
        $inscripcionesIndividuales = InscripcionIndividual::where('user_id', $user->id)
            ->with('juego')
            ->get()
            ->map(function ($inscripcion) {
                return [
                    'tipo' => 'Individual',
                    'juego_nombre' => $inscripcion->juego->nombre,
                    'img_id' => $inscripcion->juego->img_id,
                    'estado_pago' => $inscripcion->estado_pago,
                ];
            });

        // Recuperando los equipos del usuario
        $equipos = Equipo::where('user_id', $user->id)->get();

        // Recuperando las inscripciones grupales
        $inscripcionesGrupales = collect();
        foreach ($equipos as $equipo) {
            $inscripcionesDelEquipo = InscripcionGrupal::where('id_equipo', $equipo->id)
                ->with('juego')
                ->get()
                ->map(function ($inscripcion) use ($equipo) {
                    return [
                        'tipo' => 'Grupal',
                        'juego_nombre' => $inscripcion->juego->nombre,
                        'img_id' => $inscripcion->juego->img_id,
                        'equipo_nombre' => $equipo->nombre_equipo,
                        'equipo_id' => $equipo->id,
                        'estado_pago' => $inscripcion->estado_pago,
                    ];
                });
            $inscripcionesGrupales = $inscripcionesGrupales->concat($inscripcionesDelEquipo);
        }

        // Fusionando las inscripciones
        $inscripciones = $inscripcionesIndividuales->concat($inscripcionesGrupales);

        // Enviando a la vista
        return Inertia::render('DashboardPage/Inscripciones/MisInscripciones', [
            'role' => $role,
            'inscripciones' => $inscripciones,
        ]);
    }
}
