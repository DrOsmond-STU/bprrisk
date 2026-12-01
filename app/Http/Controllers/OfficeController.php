<?php

namespace App\Http\Controllers;

use App\Support\Offices;
use Illuminate\Http\Request;

/** Pemilihan kantor aktif (Konsolidasi / Kantor Pusat / Kantor Cabang) untuk tampilan dan laporan. */
class OfficeController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['office' => ['required', 'string', 'max:20']]);
        $key = Offices::normalize($data['office'], $request->user());
        abort_if($key === null, 422, 'Kantor tidak tersedia untuk akun ini.');
        $request->session()->put(Offices::SESSION, $key);
        return back()->with('success', 'Tampilan kantor: ' . Offices::label($key) . '.');
    }
}
