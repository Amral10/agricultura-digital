<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Models\LogSistema;
use Illuminate\Support\Facades\DB;

class DispositivoService
{
    public static function atualizarStatus(
        string $name,
        bool $online,
        string $origem,
        bool $heartbeat = false,
        ?int $timeout = null
    ): void {
        DB::transaction(function () use ($name, $online, $origem, $heartbeat, $timeout) {
            $dispositivo = Dispositivo::where('name', $name)
                ->lockForUpdate()
                ->first();

            if (!$dispositivo) {
                return;
            }

            if ($timeout !== null) {
                if (
                    $dispositivo->last_seen !== null &&
                    $dispositivo->last_seen >= now()->subSeconds($timeout)
                ) {
                    return;
                }
            }

            $statusAnterior = (bool) $dispositivo->online;

            $dispositivo->online = $online;

            if ($heartbeat) {
                $dispositivo->last_seen = now()->toDateTimeString();
            }

            if ($dispositivo->isDirty()) {
                $dispositivo->save();
            }

            if ($statusAnterior === $online) {
                return;
            }

            LogSistema::create([
                'origem' => $origem,
                'nivel' => $online ? 'INFO' : 'WARNING',
                'evento' => $online
                    ? 'dispositivo_online'
                    : 'dispositivo_offline',
                'mensagem' => $online
                    ? 'ESP32 ficou online.'
                    : 'ESP32 ficou offline.',
                'contexto' => [
                    'status_anterior' => $statusAnterior,
                    'status_atual' => $online,
                    'last_seen' => $dispositivo->last_seen
                ]
            ]);
        });
    }
}
