@extends('layouts.app')

@section('title', 'Mon espace')

@section('content')
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Mon espace</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900">Prochain rendez-vous</h2>
            @php
                $prochain = $rendezVous
                    ->filter(fn ($rdv) => in_array($rdv->statut, [\App\Models\RendezVous::STATUT_EN_ATTENTE, \App\Models\RendezVous::STATUT_CONFIRME]))
                    ->sortBy(fn ($rdv) => $rdv->creneau->debut())
                    ->first();
            @endphp

            @if ($prochain)
                <p class="mt-3 text-sm text-gray-600">
                    <strong class="text-gray-900">
                        {{ $prochain->creneau->date->format('d/m/Y') }} à {{ $prochain->creneau->heure_debut->format('H:i') }}
                    </strong>
                    <br>
                    Durée : {{ $prochain->creneau->duree }} min
                    <br>
                    Statut :
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                        @if($prochain->isPending()) bg-yellow-100 text-yellow-800
                        @elseif($prochain->isConfirmed()) bg-green-100 text-green-800
                        @endif">
                        {{ $prochain->statut }}
                    </span>
                </p>
            @else
                <p class="mt-3 text-sm text-gray-600">Vous n'avez pas de rendez-vous à venir.</p>
            @endif

            <div class="mt-4">
                <a href="{{ route('creneaux.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm">
                    Réserver un créneau
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900">Mes rendez-vous</h2>
            <div class="mt-3">
                <a href="{{ route('rendez-vous.index') }}"
                   class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 text-sm">
                    Voir tous mes rendez-vous ({{ $rendezVous->count() }})
                </a>
            </div>
        </div>
    </div>
@endsection
