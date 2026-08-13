<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRendezVousRequest;
use App\Models\Creneau;
use App\Models\RendezVous;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RendezVousController extends Controller
{
    /**
     * Affiche les rendez-vous de l'utilisateur connecté.
     */
    public function index(Request $request): View
    {
        $rendezVous = $request->user()
            ->rendezVous()
            ->with('creneau')
            ->latest()
            ->get();

        return view('rendez-vous.index', compact('rendezVous'));
    }

    /**
     * Réserver un créneau.
     *
     * La transaction + verrou pessimiste garantissent qu'un même créneau ne
     * peut jamais être réservé par deux clients (même en cas de double clic
     * ou de requêtes simultanées).
     */
    public function store(StoreRendezVousRequest $request): RedirectResponse
    {
        $creneau = Creneau::findOrFail($request->validated('creneau_id'));

        $rendezVous = DB::transaction(function () use ($request, $creneau): ?RendezVous {
            /** @var Creneau $locked */
            $locked = Creneau::query()
                ->whereKey($creneau->id)
                ->lockForUpdate()
                ->first();

            if (! $locked->estDisponible()) {
                return null;
            }

            return RendezVous::create([
                'user_id' => $request->user()->id,
                'creneau_id' => $creneau->id,
                'statut' => RendezVous::STATUT_EN_ATTENTE,
            ]);
        });

        if ($rendezVous === null) {
            return back()->with('error', 'Ce créneau vient d\'être réservé par un autre client.');
        }

        return redirect()->route('rendez-vous.index')
            ->with('success', 'Votre rendez-vous a bien été enregistré.');
    }

    /**
     * Annuler un rendez-vous (uniquement le sien, ou admin).
     */
    public function destroy(Request $request, RendezVous $rendezVous): RedirectResponse
    {
        Gate::authorize('cancel', $rendezVous);

        if ($rendezVous->isCancelled()) {
            return redirect()->route('rendez-vous.index')
                ->with('error', 'Ce rendez-vous est déjà annulé.');
        }

        $rendezVous->update(['statut' => RendezVous::STATUT_ANNULE]);

        return redirect()->route('rendez-vous.index')
            ->with('success', 'Votre rendez-vous a été annulé.');
    }
}