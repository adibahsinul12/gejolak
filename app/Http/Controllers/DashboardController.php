<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $tanpaPasar = $user->role === 'enumerator' && ! $user->market_id;

        return view('dashboard', compact('tanpaPasar'));
    }
}
