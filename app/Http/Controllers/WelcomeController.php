<?php

namespace App\Http\Controllers;

use App\Models\AdModel;
use App\Models\Juego;
use App\Models\Sponsor;
use App\Support\RegistrationWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function index(): Response
    {
        $userId = Auth::id();
        $juegos = Juego::query()
            ->select([
                'id',
                'nombre',
                'costo_inscripcion',
                'img_id',
                'reglamentos_pdf',
                'active',
                'modalidad',
                'max_participantes',
            ])
            ->withExists([
                'inscripcionesIndividuales as tiene_inscripcion_individual' => fn (Builder $query) => $query
                    ->where('user_id', $userId)
                    ->where('estado', '!=', 'cancelado')
                    ->where('estado_pago', '!=', 'cancelado'),
                'inscripcionesGrupales as tiene_inscripcion_grupal' => fn (Builder $query) => $query
                    ->where('estado', '!=', 'cancelado')
                    ->where('estado_pago', '!=', 'cancelado')
                    ->whereHas('equipo', fn (Builder $query) => $query->where('user_id', $userId)),
            ])
            ->withCount([
                'inscripcionesIndividuales as inscritos_individuales' => fn (Builder $query) => $query
                    ->where('estado', '!=', 'cancelado')
                    ->where('estado_pago', '!=', 'cancelado'),
                'inscripcionesGrupales as inscritos_grupales' => fn (Builder $query) => $query
                    ->where('estado', '!=', 'cancelado')
                    ->where('estado_pago', '!=', 'cancelado'),
            ])
            ->get();

        $toPageData = fn (Juego $juego, bool $esGrupal): array => [
            'id' => $juego->id,
            'nombre' => $juego->nombre,
            'costo_inscripcion' => $juego->costo_inscripcion,
            'img_id' => $juego->img_id,
            'reglamentos_pdf' => $juego->reglamentos_pdf,
            'max_participantes' => $juego->max_participantes,
            'participantes_inscritos' => (int) $juego->{$esGrupal ? 'inscritos_grupales' : 'inscritos_individuales'},
            'unidad_cupo' => $esGrupal ? 'equipos' : 'personas',
            'estaInscrito' => (bool) $juego->{$esGrupal
                ? 'tiene_inscripcion_grupal'
                : 'tiene_inscripcion_individual'},
            'active' => $juego->active,
        ];

        $juegosGrupo = $juegos
            ->where('modalidad', 'grupo')
            ->values()
            ->map(fn (Juego $juego) => $toPageData($juego, true));

        $juegosIndividual = $juegos
            ->where('modalidad', 'individual')
            ->values()
            ->map(fn (Juego $juego) => $toPageData($juego, false));

        $sponsors = Sponsor::query()
            ->where('active', true)
            ->orderBy('id')
            ->get(['id', 'nombre', 'url_pagina', 'url_imagen', 'active']);

        $ads = AdModel::all();

        return Inertia::render('Welcome', [
            'role' => Auth::check() && Auth::user()->hasRole('admin'),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'juegosGrupo' => $juegosGrupo,
            'juegosIndividual' => $juegosIndividual,
            'registrationOpen' => RegistrationWindow::isOpen(),
            'sponsors' => $sponsors,
            'ads' => $ads,
        ]);
    }
}
