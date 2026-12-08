<?php

namespace App\Http\Controllers;

use App\Models\Dispositivo;
use App\Models\Leitura;
use App\Services\ConfiguracaoEstufa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class LeituraController extends Controller
{
    private const TODAS = 'todas';

    private const OPCOES_HISTORICO = [50, 100, 200, self::TODAS];

    private const LIMITE_PADRAO = 200;

    public function index()
    {
        return Leitura::all();
    }

    public function dashboard(Request $request)
    {
        $opcao = $request->query('medicoes');
        $limite = $opcao === self::TODAS ? self::TODAS : filter_var($opcao, FILTER_VALIDATE_INT);
        if (!in_array($limite, self::OPCOES_HISTORICO, true)) {
            $limite = self::LIMITE_PADRAO;
        }

        $consulta = Leitura::whereIn('tipo', ['temperatura', 'umidade'])
            ->latest()
            ->orderByDesc('id');

        if (is_int($limite)) {
            $consulta->limit($limite * 2);
        }

        $registros = $consulta->get()->reverse();

        $leituras = $registros
            ->groupBy(fn(Leitura $leitura) => $leitura->created_at->format('Y-m-d H:i:s'))
            ->flatMap(function ($grupo) {
                $temperaturas = $grupo->where('tipo', 'temperatura')->values();
                $umidades = $grupo->where('tipo', 'umidade')->values();
                $horario = $grupo->first()->created_at->format('d/m/Y H:i:s');

                $pontos = [];
                for ($i = 0; $i < max($temperaturas->count(), $umidades->count()); $i++) {
                    $pontos[] = [
                        'horario' => $horario,
                        'temperatura' => $this->numeroOuNulo($temperaturas->get($i)?->valor),
                        'umidade' => $this->numeroOuNulo($umidades->get($i)?->valor),
                    ];
                }

                return $pontos;
            });

        if (is_int($limite)) {
            $leituras = $leituras->take(-$limite);
        }

        $leituras = $leituras->values();

        $temperaturaAtual = $this->ultimaLeitura($registros, 'temperatura');
        $umidadeAtual = $this->ultimaLeitura($registros, 'umidade');

        return Inertia::render('Temperatura', [
            'leituras' => $leituras,
            'temperaturaAtual' => $this->numeroOuNulo($temperaturaAtual?->valor),
            'umidadeAtual' => $this->numeroOuNulo($umidadeAtual?->valor),
            'temperaturaMinima' => $leituras->min('temperatura'),
            'temperaturaMaxima' => $leituras->max('temperatura'),
            'umidadeMinima' => $leituras->min('umidade'),
            'umidadeMaxima' => $leituras->max('umidade'),
            'ultimaTemperaturaEm' => $temperaturaAtual?->created_at->format('d/m/Y H:i:s'),
            'ultimaUmidadeEm' => $umidadeAtual?->created_at->format('d/m/Y H:i:s'),
            'limiteHistorico' => $limite,
            'opcoesHistorico' => self::OPCOES_HISTORICO,
            'intervaloEnviado' => Cache::get(ConfiguracaoEstufa::CACHE_INTERVALO),
            'esp32Online' => (bool) Dispositivo::where('name', 'esp32')->value('online')
        ]);
    }

    private function ultimaLeitura(Collection $registros, string $tipo): ?Leitura
    {
        return $registros->last(fn(Leitura $leitura) => $leitura->tipo === $tipo)
            ?? Leitura::where('tipo', $tipo)->latest()->orderByDesc('id')->first();
    }

    private function numeroOuNulo($valor): ?float
    {
        return $valor === null ? null : (float) $valor;
    }
}
