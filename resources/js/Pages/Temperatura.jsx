
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePoll } from '@inertiajs/react';

import {
    LineChart,
    Line,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    ResponsiveContainer,
    Legend,
} from 'recharts';

export default function Temperatura({
    leituras = [],
    temperaturaAtual = null,
    temperaturaMinima = null,
    temperaturaMaxima = null,
    umidadeAtual = null,
    umidadeMinima = null,
    umidadeMaxima = null,
    ultimaTemperaturaEm = null,
    ultimaUmidadeEm = null,
    limiteHistorico,
    opcoesHistorico = [],
    intervaloEnviado = null,
    esp32Online = false,
}) {
    const { stop, start } = usePoll(10000);
    const intervalo = useForm({ intervalo_segundos: intervaloEnviado ?? 60 });

    function salvarIntervalo(event) {
        event.preventDefault();
        intervalo.patch(route('dashboard.intervalo.update'), {
            preserveScroll: true,
            onStart: stop,
            onFinish: start,
        });
    }

    function alterarLimite(event) {
        stop();
        router.get(window.location.pathname, { medicoes: event.target.value }, {
            preserveScroll: true,
            preserveState: true,
            onFinish: start,
        });
    }

    return (
        <AuthenticatedLayout>
            <Head title="Monitoramento da Estufa" />

            <div className="bg-gray-50 p-6 md:p-10">

                {/* Cabeçalho */}
                <header className="mb-8">
                    <h1 className="text-2xl font-bold text-gray-800">
                        Monitoramento da estufa
                    </h1>

                    <p className="mt-1 text-gray-500">
                        {esp32Online
                            ? 'ESP32 online'
                            : 'ESP32 sem sinal recente. O painel mostra as últimas medições recebidas.'}
                    </p>
                </header>

                <form onSubmit={salvarIntervalo} className="mb-8 rounded-xl bg-white p-6 shadow-sm">
                    <div className="flex flex-wrap items-end gap-3">
                        <label className="text-sm font-medium text-gray-700">
                            Intervalo entre medições (segundos)
                            <input
                                type="number"
                                required
                                min="2"
                                max="3600"
                                step="1"
                                value={intervalo.data.intervalo_segundos}
                                onChange={(event) => intervalo.setData('intervalo_segundos', event.target.value)}
                                disabled={intervalo.processing}
                                aria-invalid={Boolean(intervalo.errors.intervalo_segundos)}
                                className="mt-1 block w-32 rounded-md border-gray-300 text-sm"
                            />
                        </label>
                        <button
                            type="submit"
                            disabled={intervalo.processing}
                            className="rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 disabled:opacity-60"
                        >
                            {intervalo.processing ? 'Enviando…' : 'Enviar ao ESP32'}
                        </button>
                    </div>
                    {intervaloEnviado !== null && (
                        <p className="mt-2 text-sm text-gray-600">
                            Último intervalo enviado pelo sistema: {intervaloEnviado} s.
                        </p>
                    )}
                    {intervalo.errors.intervalo_segundos && (
                        <p role="alert" className="mt-2 text-sm text-red-700">
                            {intervalo.errors.intervalo_segundos}
                        </p>
                    )}
                    {intervalo.recentlySuccessful && (
                        <p role="status" className="mt-2 text-sm text-green-700">
                            Configuração enviada ao broker MQTT. Se o ESP32 estiver desconectado, receberá o intervalo ao reconectar.
                        </p>
                    )}
                </form>

                {/* Indicadores */}
                <section className="mb-8 grid grid-cols-1 gap-6 md:grid-cols-2">

                    {/* Temperatura */}
                    <div className="rounded-xl bg-white p-6 shadow-sm">
                        <p className="text-sm font-medium text-gray-500">
                            Temperatura atual
                        </p>

                        <h2 className="mt-3 text-4xl font-bold text-blue-600">
                            {temperaturaAtual !== null
                                ? `${temperaturaAtual.toFixed(1)} °C`
                                : '-- °C'}
                        </h2>

                        {/* temperatura minima e maxima */}
                        <p className="mt-2 text-sm text-gray-400">
                            Mínima: {temperaturaMinima !== null ? `${temperaturaMinima.toFixed(1)} °C` : '-- °C'} | Máxima: {temperaturaMaxima !== null ? `${temperaturaMaxima.toFixed(1)} °C` : '-- °C'}
                        </p>

                        <p className="mt-2 text-sm text-gray-400">
                            {ultimaTemperaturaEm
                                ? `Último registro em ${ultimaTemperaturaEm}`
                                : 'Nenhuma temperatura registrada'}
                        </p>
                    </div>

                    {/* Umidade */}
                    <div className="rounded-xl bg-white p-6 shadow-sm">
                        <p className="text-sm font-medium text-gray-500">
                            Umidade do ar
                        </p>

                        <h2 className="mt-3 text-4xl font-bold text-red-500">
                            {umidadeAtual !== null
                                ? `${umidadeAtual.toFixed(1)} %`
                                : '-- %'}
                        </h2>
                        <p className="mt-2 text-sm text-gray-400">
                            Mínima: {umidadeMinima !== null ? `${umidadeMinima.toFixed(1)} %` : '-- %'} | Máxima: {umidadeMaxima !== null ? `${umidadeMaxima.toFixed(1)} %` : '-- %'}
                        </p>

                        <p className="mt-2 text-sm text-gray-400">
                            {ultimaUmidadeEm
                                ? `Último registro em ${ultimaUmidadeEm}`
                                : 'Nenhuma umidade registrada'}
                        </p>
                    </div>

                </section>

                {/* Gráfico */}
                <section className="rounded-xl bg-white p-6 shadow-sm">

                    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 className="text-lg font-semibold text-gray-800">
                                Histórico de temperatura e umidade
                            </h2>
                            <p className="text-sm text-gray-500">
                                {leituras.length} medições no gráfico. As mínimas e máximas usam esse recorte.
                            </p>
                        </div>
                        <label className="text-sm font-medium text-gray-700">
                            Últimas medições
                            <select
                                className="mt-1 block rounded-md border-gray-300 text-sm"
                                value={limiteHistorico}
                                onChange={alterarLimite}
                            >
                                {opcoesHistorico.map((quantidade) => (
                                    <option key={quantidade} value={quantidade}>
                                        {quantidade === 'todas' ? 'Todas' : quantidade}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <div className="h-96 w-full">

                        {leituras.length > 0 ? (
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart
                                    data={leituras}
                                    margin={{
                                        top: 10,
                                        right: 20,
                                        left: 10,
                                        bottom: 10,
                                    }}
                                >

                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        stroke="#e5e7eb"
                                    />

                                    <XAxis
                                        dataKey="horario"
                                        tickFormatter={(horario) => horario.split(' ').at(-1)}
                                        stroke="#9ca3af"
                                        fontSize={12}
                                    />

                                    {/* Eixo da temperatura */}
                                    <YAxis
                                        yAxisId="temperatura"
                                        orientation="left"
                                        stroke="#2563eb"
                                        label={{
                                            value: 'Temperatura (°C)',
                                            angle: -90,
                                            position: 'insideLeft',
                                        }}
                                    />

                                    {/* Eixo da umidade */}
                                    <YAxis
                                        yAxisId="umidade"
                                        orientation="right"
                                        stroke="#dc2626"
                                        label={{
                                            value: 'Umidade (%)',
                                            angle: 90,
                                            position: 'insideRight',
                                        }}
                                    />

                                    <Tooltip
                                        formatter={(value, name) => [
                                            `${Number(value).toFixed(1)} ${name === 'Temperatura' ? '°C' : '%'
                                            }`,
                                            name,
                                        ]}
                                    />

                                    <Legend />

                                    {/* Linha de temperatura */}
                                    <Line
                                        yAxisId="temperatura"
                                        type="monotone"
                                        dataKey="temperatura"
                                        name="Temperatura"
                                        stroke="#2563eb"
                                        strokeWidth={3}
                                        dot={false}
                                        connectNulls
                                    />

                                    {/* Linha de umidade */}
                                    <Line
                                        yAxisId="umidade"
                                        type="monotone"
                                        dataKey="umidade"
                                        name="Umidade do ar"
                                        stroke="#dc2626"
                                        strokeWidth={3}
                                        dot={false}
                                        connectNulls
                                    />

                                </LineChart>
                            </ResponsiveContainer>
                        ) : (
                            <div className="flex h-full items-center justify-center">
                                <p className="text-gray-400">
                                    Nenhuma medição encontrada.
                                </p>
                            </div>
                        )}

                    </div>
                </section>

            </div>
        </AuthenticatedLayout>
    );
}
