<?php

namespace App\Http\Controllers;

use App\Models\Creneau;
use Illuminate\View\View;

class CreneauController extends Controller
{
    /**
     * Liste des créneaux disponibles à la réservation.
     */
    public function index(): View
    {
        $creneaux = Creneau::query()
            ->disponibles()
            ->orderBy('date')
            ->orderBy('heure_debut')
            ->get();

        return view('creneaux.index', compact('creneaux'));
    }

    /**
     * Détail d'un créneau.
     */
    public function show(Creneau $creneau): View
    {
        return view('creneaux.show', compact('creneau'));
    }
}