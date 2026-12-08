<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\Repositories\MemoryRepository;
use RuntimeException;

class ConfiguracaoEstufa
{
    public const CACHE_INTERVALO = 'estufa_intervalo_enviado_segundos';

    public function enviarIntervalo(int $segundos): void
    {
        $fila = new MemoryRepository;
        $mqtt = new MqttClient(
            config('services.mqtt.host'),
            config('services.mqtt.port'),
            repository: $fila,
        );

        $configuracao = (new ConnectionSettings)
            ->setUsername(config('services.mqtt.username'))
            ->setPassword(config('services.mqtt.password'))
            ->setConnectTimeout(3)
            ->setSocketTimeout(3);

        $mqtt->connect($configuracao, true);

        try {
            $mensagem = json_encode(['intervalo_leitura' => $segundos * 1000], JSON_THROW_ON_ERROR);
            $mqtt->publish('estufa/config', $mensagem, 1, true);
            $mqtt->loop(true, true, 3);

            if ($fila->countPendingOutgoingMessages() !== 0) {
                throw new RuntimeException('O broker não confirmou o envio da configuração.');
            }
        } finally {
            $mqtt->disconnect();
        }

        Cache::forever(self::CACHE_INTERVALO, $segundos);
    }
}
