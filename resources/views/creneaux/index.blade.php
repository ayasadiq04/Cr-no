@extends('layouts.app')

@section('title', 'Créneaux disponibles')

@section('content')
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Créneaux disponibles</h1>

    @if ($creneaux->isEmpty())
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-md px-4 py-6 text-center">
            Aucun créneau disponible pour le moment. Revenez plus tard.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($creneaux as $creneau)
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5">
                    <p class="text-sm text-gray-500">Le</p>
                    <p class="font-semibold text-gray-900">{{ $creneau->date->format('d/m/Y') }}</p>
                    <p class="mt-2 text-sm text-gray-500">Heure</p>
                    <p class="font-semibold text-gray-900">{{ $creneau->heure_debut->format('H:i') }}</p>
                    <p class="mt-2 text-sm text-gray-500">Durée : <strong>{{ $creneau->duree }} min</strong></p>

                    @auth
                        <form method="POST" action="{{ route('rendez-vous.store') }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="creneau_id" value="{{ $creneau->id }}">
                            <button type="submit"
                                    class="w-full inline-flex justify-center py-2 px-4 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm">
                                Réserver
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}"
                           class="mt-4 w-full inline-flex justify-center py-2 px-4 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 text-sm">
                            Connectez-vous pour réserver
                        </a>
                    @endauth
                </div>
            @endforeach
        </div>
    @endif
@endsection
