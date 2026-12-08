<?php

use App\Models\User;
use App\Services\ConfiguracaoEstufa;

test('o painel envia o intervalo escolhido ao serviço MQTT', function () {
    $this->mock(ConfiguracaoEstufa::class)->shouldReceive('enviarIntervalo')->once()->with(60);
    $this->actingAs(User::factory()->create());

    $origem = '/dashboard?medicoes=50';
    $this->from($origem)->patch('/dashboard/intervalo', ['intervalo_segundos' => '60'])
        ->assertRedirect($origem)
        ->assertSessionHasNoErrors();
});

test('o intervalo exige autenticação e respeita os limites do firmware', function () {
    $this->mock(ConfiguracaoEstufa::class)->shouldNotReceive('enviarIntervalo');

    $this->patch('/dashboard/intervalo', ['intervalo_segundos' => 60])->assertRedirect('/login');

    $this->actingAs(User::factory()->create());
    foreach ([1, 3601, 2.5] as $valor) {
        $this->from('/dashboard')->patch('/dashboard/intervalo', ['intervalo_segundos' => $valor])
            ->assertSessionHasErrors('intervalo_segundos');
    }
});

test('o painel informa quando o broker não confirma o envio', function () {
    $this->mock(ConfiguracaoEstufa::class)->shouldReceive('enviarIntervalo')->once()->with(60)
        ->andThrow(new RuntimeException('Broker indisponível'));

    $this->actingAs(User::factory()->create())->from('/dashboard')
        ->patch('/dashboard/intervalo', ['intervalo_segundos' => 60])
        ->assertRedirect('/dashboard')
        ->assertSessionHasErrors('intervalo_segundos');
});
