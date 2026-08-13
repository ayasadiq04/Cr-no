@extends('layouts.app')

@section('title', 'Nouveau créneau')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">Nouveau créneau</h1>

            <form method="POST" action="{{ route('admin.creneaux.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
                    <input id="date" type="date" name="date" value="{{ old('date') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="heure_debut" class="block text-sm font-medium text-gray-700">Heure de début</label>
                    <input id="heure_debut" type="time" name="heure_debut" value="{{ old('heure_debut') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="duree" class="block text-sm font-medium text-gray-700">Durée (minutes)</label>
                    <input id="duree" type="number" name="duree" value="{{ old('duree', 60) }}" min="5" max="480" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <button type="submit"
                            class="w-full inline-flex justify-center py-2 px-4 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                        Créer le créneau
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection