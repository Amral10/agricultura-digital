<?php

namespace App\Console\Commands;

use App\Services\ConfiguracaoEstufa;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:mqtt-publish')]
#[Description('Configura o ESP32 para enviar uma leitura a cada 60 segundos')]
class MqttPublish extends Command
{
    public function handle(ConfiguracaoEstufa $configuracao): int
    {
        try {
            $configuracao->enviarIntervalo(60);
        } catch (Exception $e) {
            $this->error('Erro ao enviar a configuração MQTT: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Configuração de 60000 ms enviada a estufa/config com retenção.');

        return self::SUCCESS;
    }
}
