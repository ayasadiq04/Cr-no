@extends('layouts.app')

@section('title', 'Modifier le créneau')

@section('content')
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">Modifier le créneau</h1>

            <form method="POST" action="{{ route('admin.creneaux.update', $creneau) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
                    <input id="date" type="date" name="date" value="{{ old('date', $creneau->date->format('Y-m-d')) }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="heure_debut" class="block text-sm font-medium text-gray-700">Heure de début</label>
                    <input id="heure_debut" type="time" name="heure_debut" value="{{ old('heure_debut', $creneau->heure_debut->format('H:i')) }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="duree" class="block text-sm font-medium text-gray-700">Durée (minutes)</label>
                    <input id="duree" type="number" name="duree" value="{{ old('duree', $creneau->duree) }}" min="5" max="480" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>

                <div>
                    <button type="submit"
                            class="w-full inline-flex justify-center py-2 px-4 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                        Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection