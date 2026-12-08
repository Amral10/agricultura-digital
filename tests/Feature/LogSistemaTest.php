<?php

use App\Models\LogSistema;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a consulta de logs exige autenticação', function () {
    $this->get(route('log.index'))->assertRedirect(route('login'));
    $this->getJson(route('log.index'))->assertUnauthorized();
});

test('a página de logs filtra por nível e mantém o filtro na paginação', function () {
    $this->actingAs(User::factory()->create());

    $horario = now()->startOfDay();
    $log = [
        'origem' => 'MQTT',
        'evento' => 'Leitura recebida',
        'mensagem' => 'Temperatura registrada.',
    ];

    $primeiro = LogSistema::create($log + ['nivel' => 'INFO']);
    $primeiro->setCreatedAt($horario)->save();

    for ($i = 0; $i < 25; $i++) {
        $ultimo = LogSistema::create($log + [
            'nivel' => 'INFO',
            'contexto' => ['topico' => 'estufa/dados', 'temperatura' => 0],
        ]);
        $ultimo->setCreatedAt($horario)->save();
    }

    LogSistema::create($log + ['nivel' => 'ERROR']);

    $this->get(route('log.index', ['nivel' => 'INFO']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Logs')
            ->where('nivel', 'INFO')
            ->where('logs.total', 26)
            ->has('logs.data', 25)
            ->where('logs.data.0.id', $ultimo->id)
            ->where('logs.data.0.contexto', ['topico' => 'estufa/dados', 'temperatura' => 0])
            ->where('logs.data.0.horario', $horario->format('d/m/Y H:i:s'))
            ->where('logs.next_page_url', route('log.index', ['nivel' => 'INFO', 'page' => 2])));

    $this->get(route('log.index', ['nivel' => 'INFO', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $primeiro->id)
            ->where('logs.data.0.contexto', []));
});
