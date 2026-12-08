<?php

use App\Models\Leitura;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('as rotas de monitoramento exigem login', function () {
    foreach (['/dashboard', '/leituras', '/index'] as $rota) {
        $this->get($rota)->assertRedirect('/login');
    }
});

test('a opção todas inclui medições além das 200 mais recentes', function () {
    $this->actingAs(User::factory()->create());

    $agora = now();
    Leitura::insert(array_map(fn ($i) => [
        'sensor' => 'DHT22',
        'tipo' => 'temperatura',
        'valor' => $i === 0 ? 0 : 25,
        'created_at' => $agora,
        'updated_at' => $agora,
    ], range(0, 200)));

    $this->get('/dashboard?medicoes=todas')->assertInertia(fn (Assert $page) => $page
        ->where('limiteHistorico', 'todas')
        ->where('opcoesHistorico', [50, 100, 200, 'todas'])
        ->has('leituras', 201)
        ->where('leituras.0.temperatura', 0)
        ->where('temperaturaMinima', 0));
});

test('o painel preserva leituras no mesmo minuto e desempata pelo id', function () {
    $this->actingAs(User::factory()->create());

    foreach ([
        ['12:00:01', 0, 50],
        ['12:00:01', 30, 60],
        ['12:00:05', 20, 0],
    ] as [$hora, $temperatura, $umidade]) {
        foreach (['temperatura' => $temperatura, 'umidade' => $umidade] as $tipo => $valor) {
            $leitura = new Leitura(['sensor' => 'DHT22', 'tipo' => $tipo, 'valor' => $valor]);
            $leitura->setCreatedAt("2026-11-19 {$hora}")->save();
        }
    }

    Cache::put('esp32_online', true, 30);

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Temperatura')
        ->has('leituras', 3)
        ->where('leituras.0.temperatura', 0)
        ->where('leituras.1.temperatura', 30)
        ->where('temperaturaAtual', 20)
        ->where('umidadeAtual', 0)
        ->where('temperaturaMinima', 0)
        ->where('umidadeMinima', 0)
        ->where('ultimaTemperaturaEm', '19/11/2026 12:00:05')
        ->where('esp32Online', true));

    Cache::forget('esp32_online');

    $this->get('/leituras')->assertInertia(fn (Assert $page) => $page
        ->component('Temperatura')
        ->where('esp32Online', false));
});

test('o histórico bruto retorna uma página de registros', function () {
    $this->actingAs(User::factory()->create());

    for ($i = 0; $i < 51; $i++) {
        Leitura::create(['sensor' => 'DHT22', 'tipo' => 'temperatura', 'valor' => 20]);
    }

    $this->getJson('/index?page=2')
        ->assertOk()
        ->assertJsonPath('total', 51)
        ->assertJsonCount(1, 'data');
});

test('o painel limita o gráfico e os extremos às últimas medições selecionadas', function () {
    $this->actingAs(User::factory()->create());

    for ($i = 0; $i <= 100; $i++) {
        foreach (['temperatura' => 10 + $i / 2, 'umidade' => 80 - $i / 2] as $tipo => $valor) {
            $leitura = new Leitura(['sensor' => 'DHT22', 'tipo' => $tipo, 'valor' => $valor]);
            $leitura->setCreatedAt(now()->startOfDay()->addSeconds($i))->save();
        }
    }

    $this->get('/dashboard?medicoes=50')->assertInertia(fn (Assert $page) => $page
        ->component('Temperatura')
        ->where('limiteHistorico', 50)
        ->has('leituras', 50)
        ->where('leituras.0.temperatura', 35.5)
        ->where('leituras.0.umidade', 54.5)
        ->where('leituras.49.temperatura', 60)
        ->where('temperaturaMinima', 35.5)
        ->where('umidadeMaxima', 54.5));

    $this->get('/dashboard?medicoes=200')->assertInertia(fn (Assert $page) => $page
        ->where('limiteHistorico', 200)
        ->has('leituras', 101));

    $this->get('/dashboard?medicoes[]=50')->assertInertia(fn (Assert $page) => $page
        ->where('limiteHistorico', 200)
        ->has('leituras', 101));
});
