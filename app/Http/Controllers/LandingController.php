<?php

namespace App\Http\Controllers;

use App\Models\Mold;

class LandingController extends Controller
{
    public function index()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        // Logika sama persis dengan DashboardController supaya angkanya selalu identik.
        $molds = Mold::where('is_active', true)
            ->orderBy('next_due_date')
            ->get();

        $counts = [
            'total'   => $molds->count(),
            'expired' => $molds->where('status', 'expired')->count(),
            'warning' => $molds->where('status', 'warning')->count(),
            'normal'  => $molds->where('status', 'normal')->count(),
        ];

        // 4 mold paling dekat jatuh  o untuk tabel pratinjau
        $preview = $molds->take(4);

        // Mold warning pertama untuk notifikasi "reminder terkirim"
        $firstWarning = $molds->firstWhere('status', 'warning');

        return view('landingpage.index', compact('counts', 'preview', 'firstWarning'));
    }
}