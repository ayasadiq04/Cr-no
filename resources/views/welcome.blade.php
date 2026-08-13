@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-12 lg:px-12 lg:py-16">
            <h1 class="text-3xl lg:text-4xl font-bold text-gray-900">
                Creno
            </h1>
            <p class="mt-3 text-lg text-gray-600">
                Prenez rendez-vous en quelques clics, sans double réservation ni créneau oublié.
            </p>

            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('creneaux.index') }}"
                   class="inline-flex items-center px-5 py-2.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                    Voir les créneaux disponibles
                </a>
                @guest
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center px-5 py-2.5 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50">
                        Créer un compte
                    </a>
                @endguest
                @auth
                    <a href="{{ route('client.dashboard') }}"
                       class="inline-flex items-center px-5 py-2.5 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50">
                        Mon espace
                    </a>
                @endauth
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-gray-200 border-t border-gray-200">
            <div class="px-6 py-6">
                <h2 class="font-semibold text-gray-900">Créez votre compte</h2>
                <p class="mt-1 text-sm text-gray-600">Inscription rapide pour réserver un créneau en quelques secondes.</p>
            </div>
            <div class="px-6 py-6">
                <h2 class="font-semibold text-gray-900">Choisissez votre créneau</h2>
                <p class="mt-1 text-sm text-gray-600">Consultez les disponibilités en temps réel et réservez votre rendez-vous.</p>
            </div>
            <div class="px-6 py-6">
                <h2 class="font-semibold text-gray-900">Gérez vos rendez-vous</h2>
                <p class="mt-1 text-sm text-gray-600">Retrouvez et annulez vos rendez-vous directement depuis votre espace client.</p>
            </div>
        </div>
    </div>
@endsection
