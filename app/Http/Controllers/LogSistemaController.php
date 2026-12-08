<?php

namespace App\Http\Controllers;

use App\Models\LogSistema;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LogSistemaController extends Controller
{
    private const NIVEIS = ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL', 'SUCCESS'];

    public function index(Request $request)
    {
        $consulta = LogSistema::query()->latest()->orderByDesc('id');

        if ($request->wantsJson()) {
            return $consulta->get();
        }

        $nivel = $request->query('nivel');
        if (!in_array($nivel, self::NIVEIS, true)) {
            $nivel = null;
        }

        if ($nivel !== null) {
            $consulta->where('nivel', $nivel);
        }

        $logs = $consulta->paginate(25)
            ->appends(['nivel' => $nivel])
            ->through(fn (LogSistema $log) => [
                'id' => $log->id,
                'origem' => $log->origem,
                'nivel' => $log->nivel,
                'evento' => $log->evento,
                'mensagem' => $log->mensagem,
                'contexto' => $log->contexto,
                'horario' => $log->created_at?->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Logs', [
            'logs' => $logs,
            'nivel' => $nivel,
            'niveis' => self::NIVEIS,
        ]);
    }
}
