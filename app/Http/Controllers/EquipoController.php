<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\Juego;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class EquipoController extends Controller
{
    public function index()
    {
        try {
            $equipos = Equipo::all();
            return response()->json($equipos);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al obtener los equipos: " . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'id_juego' => ['required', 'integer', 'exists:juegos,id'],
            'nombre_equipo' => ['required', 'string', 'max:255', Rule::unique('equipos', 'nombre_equipo')],
            'miembros' => ['required', 'json'],
        ]);

        abort_unless((int) $data['user_id'] === (int) $request->user()->id, 403);

        $miembros = json_decode($data['miembros'], true);

        if (! is_array($miembros) || ! array_is_list($miembros)) {
            throw ValidationException::withMessages([
                'miembros' => 'La lista de integrantes no es válida.',
            ]);
        }

        Validator::make(
            ['miembros' => $miembros],
            [
                'miembros' => ['required', 'array'],
                'miembros.*' => ['required', 'string', 'max:255'],
            ],
        )->validate();

        $juego = Juego::findOrFail($data['id_juego']);
        $cantidadRequerida = $this->requiredTeamMemberCount($juego);

        if ($cantidadRequerida !== null && count($miembros) !== $cantidadRequerida) {
            throw ValidationException::withMessages([
                'miembros' => "Este juego requiere exactamente {$cantidadRequerida} integrantes por equipo.",
            ]);
        }

        $data['miembros'] = json_encode($miembros, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $equipo = Equipo::create($data);

        return response()->json([
            'data' => $equipo,
            'message' => 'Equipo creado exitosamente'
        ], 201);
    }

    private function requiredTeamMemberCount(Juego $juego): ?int
    {
        if ($juego->esJuegoDe40()) {
            return 2;
        }

        return match ($juego->nombre) {
            'Left 4 Dead 2' => 4,
            'COD Mobile', 'Valorant' => 5,
            default => null,
        };
    }

    public function show(Equipo $equipo)
    {
        try {
            return response()->json($equipo);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al obtener el equipo: " . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        $equipo = Equipo::findOrFail($id);

        abort_unless((int) $equipo->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'nombre_equipo' => ['required', 'string', 'max:255', Rule::unique('equipos', 'nombre_equipo')->ignore($equipo->id)],
            'miembros' => ['required', 'json'],
        ]);

        $miembros = json_decode($data['miembros'], true);

        if (! is_array($miembros) || ! array_is_list($miembros)) {
            throw ValidationException::withMessages([
                'miembros' => 'La lista de integrantes no es válida.',
            ]);
        }

        Validator::make(
            ['miembros' => $miembros],
            [
                'miembros' => ['required', 'array'],
                'miembros.*' => ['required', 'string', 'max:255'],
            ],
        )->validate();

        $miembrosActuales = json_decode($equipo->miembros, true);

        if (! is_array($miembrosActuales) || count($miembros) !== count($miembrosActuales)) {
            throw ValidationException::withMessages([
                'miembros' => 'No puedes agregar ni eliminar integrantes; solo puedes cambiar sus nombres.',
            ]);
        }

        $equipo->update([
            'nombre_equipo' => $data['nombre_equipo'],
            'miembros' => json_encode($miembros, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        return response()->json([
            'data' => $equipo,
            'message' => 'Equipo actualizado exitosamente'
        ]);
    }

    public function getMiembros($id)
    {
        try {
            $equipo = Equipo::findOrFail($id);
            $miembros = explode(',', $equipo->miembros);

            return response()->json([
                'data' => $miembros,
                'message' => 'Miembros obtenidos exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al obtener los miembros: " . $e->getMessage()], 500);
        }
    }


    public function equipo_por_juego(Request $request)
    {
        $equipos = Equipo::query()
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json($equipos);
    }


    public function destroy(Equipo $equipo)
    {
        try {
            $equipo->delete();

            return response()->json([
                'message' => 'Equipo eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => "Error al eliminar el equipo: " . $e->getMessage()], 500);
        }
    }
}
