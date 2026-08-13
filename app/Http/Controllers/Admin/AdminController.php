<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Creneau;
use App\Models\RendezVous;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totalCreneaux = Creneau::count();
        $creneauxDisponibles = Creneau::query()->disponibles()->count();
        $totalRendezVous = RendezVous::count();
        $enAttente = RendezVous::where('statut', RendezVous::STATUT_EN_ATTENTE)->count();
        $confirms = RendezVous::where('statut', RendezVous::STATUT_CONFIRME)->count();
        $annules = RendezVous::where('statut', RendezVous::STATUT_ANNULE)->count();

        $rendezVous = RendezVous::query()
            ->with(['user', 'creneau'])
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.dashboard', compact(
            'totalCreneaux',
            'creneauxDisponibles',
            'totalRendezVous',
            'enAttente',
            'confirms',
            'annules',
            'rendezVous',
        ));
    }
}