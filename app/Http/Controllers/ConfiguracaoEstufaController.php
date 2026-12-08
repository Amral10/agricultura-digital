<?php

namespace App\Http\Controllers;

use App\Services\ConfiguracaoEstufa;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfiguracaoEstufaController extends Controller
{
    public function update(Request $request, ConfiguracaoEstufa $configuracao): RedirectResponse
    {
        $dados = $request->validate([
            'intervalo_segundos' => ['required', 'integer', 'between:2,3600'],
        ], [
            'intervalo_segundos.*' => 'Informe um número inteiro entre 2 e 3600 segundos.',
        ]);

        try {
            $configuracao->enviarIntervalo((int) $dados['intervalo_segundos']);
        } catch (Exception $e) {
            report($e);

            return back()->withErrors([
                'intervalo_segundos' => 'Não foi possível confirmar o envio pelo MQTT. Tente novamente.',
            ]);
        }

        return back();
    }
}
