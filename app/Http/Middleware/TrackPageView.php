<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;

class TrackPageView
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Hanya hitung akun yang sudah login (halaman login/tamu tidak dihitung),
        // buka halaman biasa (bukan ajax, unduhan, atau error).
        if (auth()->check()
            && $request->isMethod('GET')
            && ! $request->ajax()
            && $response->isSuccessful()
            && ! $request->routeIs('molds.export')
        ) {
            try {
                $userId = auth()->id();

                // Sudah tercatat hari ini untuk akun ini? Kalau ya, jangan dicatat lagi.
                $already = PageView::whereDate('viewed_at', today())
                    ->where('user_id', $userId)
                    ->exists();

                if (! $already) {
                    PageView::create([
                        'path'       => '/' . ltrim($request->path(), '/'),
                        'user_id'    => $userId,
                        'ip'         => $request->ip(),
                        'user_agent' => substr((string) $request->userAgent(), 0, 255),
                        'viewed_at'  => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                // Gagal mencatat tidak boleh merusak halaman
            }
        }

        return $response;
    }
}