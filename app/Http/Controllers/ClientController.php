<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function dashboard(Request $request): View
    {
        $rendezVous = $request->user()
            ->rendezVous()
            ->with('creneau')
            ->latest()
            ->get();

        return view('client.dashboard', compact('rendezVous'));
    }
}
