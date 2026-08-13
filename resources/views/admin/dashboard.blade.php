@extends('layouts.app')

@section('title', 'Administration')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Tableau de bord administrateur</h1>
        <a href="{{ route('admin.creneaux.create') }}"
           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm">
            Nouveau créneau
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Créneaux</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $totalCreneaux }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Disponibles</p>
            <p class="mt-1 text-2xl font-bold text-green-600">{{ $creneauxDisponibles }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Rendez-vous</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $totalRendezVous }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">En attente</p>
            <p class="mt-1 text-2xl font-bold text-yellow-600">{{ $enAttente }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Confirmés</p>
            <p class="mt-1 text-2xl font-bold text-green-600">{{ $confirms }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Annulés</p>
            <p class="mt-1 text-2xl font-bold text-red-600">{{ $annules }}</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-900">Derniers rendez-vous</h2>
            <a href="{{ route('admin.rendez-vous.index') }}"
               class="text-sm text-indigo-600 hover:text-indigo-700">Tout voir</a>
        </div>

        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Heure</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($rendezVous as $rdv)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $rdv->user->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $rdv->creneau->date->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $rdv->creneau->heure_debut->format('H:i') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                @if($rdv->isPending()) bg-yellow-100 text-yellow-800
                                @elseif($rdv->isConfirmed()) bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800 @endif">
                                {{ $rdv->statut }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">Aucun rendez-vous.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection