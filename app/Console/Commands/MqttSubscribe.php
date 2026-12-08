<?php

namespace App\Console\Commands;

use App\Models\Leitura;
use App\Models\LogSistema;
use App\Services\DispositivoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttSubscribe extends Command
{
    protected $signature = 'mqtt:subscribe';

    protected $description = 'Recebe dados da estufa via MQTT';

    public function handle(): int
    {
        try {
            $mqtt = new MqttClient(
                config('services.mqtt.host'),
                config('services.mqtt.port'),
                config('services.mqtt.client_id') . '-subscriber'
            );

            $connectionSettings = (new ConnectionSettings)
                ->setUsername(config('services.mqtt.username'))
                ->setPassword(config('services.mqtt.password'));

            $mqtt->connect($connectionSettings, true);

            $this->info('Conectado ao broker MQTT!');

            $mqtt->subscribe(
                'estufa/dados',
                $this->registrarLeitura(...)
            );

            $mqtt->subscribe(
                'estufa/heartbeat',
                $this->registrarHeartbeat(...)
            );

            $mqtt->loop(true);

            return self::SUCCESS;

        } catch (\Throwable $e) {
            Log::error('Erro no consumidor MQTT.', [
                'exception' => $e
            ]);

            try {
                LogSistema::create([
                    'origem' => 'MQTT',
                    'nivel' => 'ERROR',
                    'evento' => 'falha_consumidor_mqtt',
                    'mensagem' => 'O consumidor MQTT foi interrompido.',
                    'contexto' => [
                        'tipo_erro' => get_class($e)
                    ]
                ]);
            } catch (\Throwable $logError) {
                Log::error(
                    'Não foi possível registrar o log MQTT no banco.'
                );
            }

            $this->error('Erro MQTT: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    public function registrarHeartbeat(
        string $topic,
        string $message,
        bool $retained = false
    ): void {
        if ($retained || $message !== 'online') {
            return;
        }

        DispositivoService::atualizarStatus(
            name: 'esp32',
            online: true,
            origem: 'MQTT',
            heartbeat: true
        );
    }

    public function registrarLeitura(
        string $topic,
        string $message
    ): void {
        $data = json_decode($message, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            LogSistema::create([
                'origem' => 'MQTT',
                'nivel' => 'WARNING',
                'evento' => 'json_invalido',
                'mensagem' => 'Mensagem MQTT com JSON inválido.',
                'contexto' => [
                    'topico' => $topic
                ]
            ]);

            return;
        }

        $temperatura = $data['temperatura'] ?? null;
        $umidade = $data['umidade'] ?? null;
        $umidadeSolo = $data['umidade_solo'] ?? null;

        if (
            !$this->valorValido($temperatura, -40, 80) ||
            !$this->valorValido($umidade, 0, 100) ||
            ($temperatura === null && $umidade === null && $umidadeSolo === null) ||
            ($temperatura === 0 && $umidade === 0 && $umidadeSolo === 0)
        ) {
            LogSistema::create([
                'origem' => 'MQTT',
                'nivel' => 'ERROR',
                'evento' => 'leitura_invalida',
                'mensagem' => 'Leitura do sensor inválida ou incompleta.',
                'contexto' => [
                    'temperatura' => $this->valorParaContexto($temperatura),
                    'umidade' => $this->valorParaContexto($umidade),
                    'umidade_solo' => $this->valorParaContexto($umidadeSolo),
                    'topico' => $topic
                ]
            ]);

            return;
        }

        // Se chegou até aqui, a leitura é valida
        DB::transaction(function () use ($temperatura, $umidade, $umidadeSolo) {
            $sensores = [
                'temperatura' => "DHT22",
                'umidade' => "DHT22",
                'umidade_solo' => "Sensor de Umidade do Solo"
            ];

            foreach ([
                'temperatura' => $temperatura,
                'umidade' => $umidade,
                'umidade_solo' => $umidadeSolo
            ] as $tipo => $valor) {
                $sensor = $sensores[$tipo] ?? 'Desconhecido';

                $leitura = new Leitura([
                    'sensor' => $sensor,
                    'tipo' => $tipo,
                    'valor' => $valor
                ]);

                $leitura->save();

            }

            // LogSistema::create([
            //     'origem' => 'MQTT',
            //     'nivel' => 'DEBUG',
            //     'evento' => 'leitura_registrada',
            //     'mensagem' => "Leitura do DHT22 registrada com sucesso",
            //     'contexto' => [
            //         'temperatura' => $temperatura,
            //         'umidade' => $umidade,
            //         'topico' => 'estufa/dados'
            //     ]
            // ]);
        });
    }

    private function valorValido(
        mixed $valor,
        int $minimo,
        int $maximo
    ): bool {
        return (is_int($valor) || is_float($valor))
            && is_finite($valor)
            && $valor >= $minimo
            && $valor <= $maximo;
    }

    private function valorParaContexto(mixed $valor): mixed
    {
        return match (true) {
            is_array($valor) => 'array',
            is_float($valor) && !is_finite($valor) => (string) $valor,
            default => $valor,
        };
    }
}
