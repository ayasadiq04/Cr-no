<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RendezVous;
use Illuminate\View\View;

class AdminRendezVousController extends Controller
{
    public function index(): View
    {
        $rendezVous = RendezVous::query()
            ->with(['user', 'creneau'])
            ->latest()
            ->paginate(20);

        return view('admin.rendez-vous.index', compact('rendezVous'));
    }
}
