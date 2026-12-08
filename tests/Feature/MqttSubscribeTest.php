<?php

use App\Console\Commands\MqttSubscribe;
use App\Models\Dispositivo;
use App\Models\Leitura;
use App\Models\LogSistema;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('somente um heartbeat novo confirma online e o last will marca offline', function () {
    $comando = new MqttSubscribe;
    $dispositivo = Dispositivo::create(['name' => 'esp32']);

    $comando->atualizarStatus('estufa/status', 'online');
    $comando->registrarHeartbeat('estufa/heartbeat', 'online', retained: true);

    $this->assertDatabaseHas('dispositivos', ['id' => $dispositivo->id, 'online' => false, 'last_seen' => null]);
    $this->assertDatabaseCount('log_sistemas', 0);

    $this->freezeSecond(function ($agora) use ($comando, $dispositivo) {
        $comando->registrarHeartbeat('estufa/heartbeat', 'online');
        $comando->atualizarStatus('estufa/status', 'offline', retained: true);

        $this->assertDatabaseHas('dispositivos', [
            'id' => $dispositivo->id, 'online' => true, 'last_seen' => $agora->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('log_sistemas', ['evento' => 'dispositivo_online', 'origem' => 'MQTT']);

        $this->travel(10)->seconds();
        $comando->registrarHeartbeat('estufa/heartbeat', 'online');
        $comando->atualizarStatus('estufa/status', 'offline');
        $comando->atualizarStatus('estufa/status', 'offline');

        $this->assertDatabaseHas('dispositivos', [
            'id' => $dispositivo->id, 'online' => false, 'last_seen' => now()->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('log_sistemas', ['evento' => 'dispositivo_offline', 'origem' => 'MQTT']);
        $this->assertDatabaseCount('log_sistemas', 2);
    });
});

test('o scheduler expira o status após 30 segundos sem heartbeat e grava uma única transição', function () {
    $this->freezeSecond(function () {
        $dispositivo = Dispositivo::create(['name' => 'esp32']);
        (new MqttSubscribe)->registrarHeartbeat('estufa/heartbeat', 'online');

        $verificarTimeout = collect(app(Schedule::class)->events())->firstWhere('repeatSeconds', 10);

        $this->travel(30)->seconds();
        $verificarTimeout->run(app());
        $this->assertDatabaseHas('dispositivos', ['id' => $dispositivo->id, 'online' => true]);

        $this->travel(10)->seconds();
        $verificarTimeout->run(app());
        $verificarTimeout->run(app());

        $this->assertDatabaseHas('dispositivos', ['id' => $dispositivo->id, 'online' => false]);
        $this->assertDatabaseHas('log_sistemas', ['evento' => 'dispositivo_offline', 'origem' => 'SCHEDULER']);
        $this->assertDatabaseCount('log_sistemas', 2);
    });
});

test('mensagens inválidas não impedem a próxima leitura válida', function () {
    $comando = new MqttSubscribe;

    foreach ([
        '{}',
        'inválido',
        '{"temperatura":10}',
        '{"temperatura":"10","umidade":50}',
        '{"temperatura":10,"umidade":101}',
        '{"temperatura":1e999,"umidade":50}',
    ] as $mensagem) {
        $comando->registrarLeitura('estufa/dados', $mensagem);
    }

    $this->assertDatabaseCount('leituras', 0);
    expect(LogSistema::latest('id')->first()->contexto)->toBe([
        'temperatura' => 'INF',
        'umidade' => 50,
        'topico' => 'estufa/dados',
    ]);

    $comando->registrarLeitura('estufa/dados', '{"temperatura":0,"umidade":45.5}');

    $this->assertDatabaseCount('leituras', 2);
    $this->assertDatabaseHas('leituras', ['tipo' => 'temperatura', 'valor' => 0]);
    $this->assertDatabaseHas('leituras', ['tipo' => 'umidade', 'valor' => 45.5]);
    expect(Leitura::distinct()->pluck('created_at'))->toHaveCount(1);
});

test('uma falha na segunda gravação desfaz a primeira', function () {
    DB::unprepared("
        CREATE TEMP TRIGGER falhar_na_umidade BEFORE INSERT ON leituras
        WHEN NEW.tipo = 'umidade'
        BEGIN
            SELECT RAISE(ABORT, 'falha de gravação');
        END
    ");

    try {
        expect(fn () => (new MqttSubscribe)->registrarLeitura(
            'estufa/dados',
            '{"temperatura":10,"umidade":50}',
        ))->toThrow(QueryException::class);

        $this->assertDatabaseCount('leituras', 0);
    } finally {
        DB::unprepared('DROP TRIGGER falhar_na_umidade');
    }
});
