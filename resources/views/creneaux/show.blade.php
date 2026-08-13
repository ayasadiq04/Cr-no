@extends('layouts.app')

@section('title', 'Détail du créneau')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">Créneau</h1>

            <dl class="space-y-4">
                <div>
                    <dt class="text-sm text-gray-500">Date</dt>
                    <dd class="font-semibold text-gray-900">{{ $creneau->date->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500">Heure de début</dt>
                    <dd class="font-semibold text-gray-900">{{ $creneau->heure_debut->format('H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500">Durée</dt>
                    <dd class="font-semibold text-gray-900">{{ $creneau->duree }} minutes</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500">Disponibilité</dt>
                    <dd>
                        @if ($creneau->estDisponible())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Disponible</span>
                        @elseif ($creneau->estReserve())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Réservé</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Passé</span>
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="mt-8">
                @auth
                    @if ($creneau->estDisponible())
                        <form method="POST" action="{{ route('rendez-vous.store') }}">
                            @csrf
                            <input type="hidden" name="creneau_id" value="{{ $creneau->id }}">
                            <button type="submit"
                                    class="w-full inline-flex justify-center py-2 px-4 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                                Réserver ce créneau
                            </button>
                        </form>
                    @else
                        <p class="text-sm text-gray-600 text-center">Ce créneau n'est pas réservable.</p>
                    @endif
                @else
                    <a href="{{ route('login') }}"
                       class="w-full inline-flex justify-center py-2 px-4 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200">
                        Connectez-vous pour réserver
                    </a>
                @endauth
            </div>
        </div>
    </div>
@endsection
