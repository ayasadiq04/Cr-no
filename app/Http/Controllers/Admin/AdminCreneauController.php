<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCreneauRequest;
use App\Http\Requests\UpdateCreneauRequest;
use App\Models\Creneau;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminCreneauController extends Controller
{
    /**
     * Liste de tous les créneaux.
     */
    public function index(): View
    {
        $creneaux = Creneau::query()
            ->withCount('rendezVous')
            ->orderBy('date', 'desc')
            ->orderBy('heure_debut', 'desc')
            ->paginate(15);

        return view('admin.creneaux.index', compact('creneaux'));
    }

    public function create(): View
    {
        return view('admin.creneaux.create');
    }

    public function store(StoreCreneauRequest $request): RedirectResponse
    {
        Creneau::create($request->validated());

        return redirect()->route('admin.creneaux.index')
            ->with('success', 'Le créneau a été créé.');
    }

    public function edit(Creneau $creneau): View
    {
        return view('admin.creneaux.edit', compact('creneau'));
    }

    public function update(UpdateCreneauRequest $request, Creneau $creneau): RedirectResponse
    {
        $creneau->update($request->validated());

        return redirect()->route('admin.creneaux.index')
            ->with('success', 'Le créneau a été modifié.');
    }

    public function destroy(Creneau $creneau): RedirectResponse
    {
        $rendezVous = $creneau->rendezVous()->count();

        if ($rendezVous > 0) {
            return redirect()->route('admin.creneaux.index')->with(
                'error',
                "Impossible de supprimer ce créneau : $rendezVous rendez-vous y sont associés. Annulez-les d'abord."
            );
        }

        $creneau->delete();

        return redirect()->route('admin.creneaux.index')
            ->with('success', 'Le créneau a été supprimé.');
    }
}