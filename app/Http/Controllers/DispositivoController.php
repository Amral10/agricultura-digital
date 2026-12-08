<?php

namespace App\Http\Controllers;

use App\Models\Dispositivo;
use Illuminate\Http\Request;

class DispositivoController extends Controller
{
    public function store()
    {
        $dispositivo = Dispositivo::create([
            'name' => 'esp32',
        ]);
        return redirect()->route('dashboard')->with('success', 'dispositivo criado com sucesso');
    }

    public function index()
    {
        $dispositivo = Dispositivo::first();
        return response()->json($dispositivo);
    }
}
