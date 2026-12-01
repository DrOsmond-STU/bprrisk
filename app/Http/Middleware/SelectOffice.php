<?php

namespace App\Http\Middleware;

use App\Support\Offices;
use Closure;
use Illuminate\Http\Request;

/** Tautan langsung ?office=… (mis. dari rekap per kantor) mengganti kantor aktif bila kantor itu boleh diakses. */
class SelectOffice
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && $request->user() && $request->query->has('office') && $request->hasSession()) {
            $key = Offices::normalize((string) $request->query('office'), $request->user());
            if ($key !== null) {
                $request->session()->put(Offices::SESSION, $key);
            }
        }
        return $next($request);
    }
}
