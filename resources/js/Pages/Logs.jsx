import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePoll } from '@inertiajs/react';

const estilosNivel = {
    INFO: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
    WARNING:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    ERROR: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    CRITICAL: 'bg-rose-100 text-rose-900 dark:bg-rose-950 dark:text-rose-200',
    SUCCESS:
        'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200',
};

const estiloNivelPadrao =
    'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200';

const estiloLink =
    'rounded-md border border-gray-300 px-3 py-2 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700';

export default function Logs({ logs, nivel, niveis }) {
    const { start, stop } = usePoll(10_000, () => ({
        only: ['logs'],
        onBefore: () => logs.current_page === 1,
    }));

    function filtrarPorNivel(event) {
        const selecionado = event.target.value;
        router.get(
            route('log.index'),
            selecionado ? { nivel: selecionado } : {},
            { onStart: stop, onFinish: start },
        );
    }

    return (
        <AuthenticatedLayout
            header={
                <h1 className="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    Logs do sistema
                </h1>
            }
        >
            <Head title="Logs do sistema" />

            <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="overflow-hidden rounded-xl bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-gray-100">
                    <div className="flex flex-wrap items-end justify-between gap-4 border-b border-gray-200 p-4 sm:p-6 dark:border-gray-700">
                        <label className="text-sm font-medium">
                            Nível
                            <select
                                value={nivel ?? ''}
                                onChange={filtrarPorNivel}
                                className="mt-1 block min-w-36 rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900"
                            >
                                <option value="">Todos os níveis</option>
                                {niveis.map((opcao) => (
                                    <option key={opcao} value={opcao}>
                                        {opcao}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <p className="text-sm text-gray-600 dark:text-gray-300">
                            {logs.total === 1
                                ? '1 registro'
                                : `${logs.total.toLocaleString('pt-BR')} registros`}
                        </p>
                    </div>

                    {logs.data.length > 0 ? (
                        <div
                            role="region"
                            aria-label="Registros do sistema"
                            tabIndex={0}
                            className="overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo-500"
                        >
                            <table className="w-full min-w-[44rem] text-left text-sm">
                                <thead className="bg-gray-50 text-gray-600 dark:bg-gray-900/50 dark:text-gray-300">
                                    <tr>
                                        {[
                                            'Data e hora',
                                            'Nível',
                                            'Origem',
                                            'Evento',
                                            'Mensagem',
                                            'Contexto',
                                        ].map((coluna) => (
                                            <th
                                                key={coluna}
                                                scope="col"
                                                className="px-4 py-3 font-semibold"
                                            >
                                                {coluna}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                                    {logs.data.map((log) => (
                                        <tr key={log.id} className="align-top">
                                            <td className="whitespace-nowrap px-4 py-3 tabular-nums text-gray-600 dark:text-gray-300">
                                                {log.horario ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-block rounded-md px-2 py-1 text-xs font-semibold ${estilosNivel[log.nivel] ?? estiloNivelPadrao}`}
                                                >
                                                    {log.nivel}
                                                </span>
                                            </td>
                                            <td className="break-words px-4 py-3">
                                                {log.origem}
                                            </td>
                                            <td className="break-words px-4 py-3 font-medium">
                                                {log.evento}
                                            </td>
                                            <td className="whitespace-pre-wrap px-4 py-3 [overflow-wrap:anywhere]">
                                                {log.mensagem}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-left">
                                                {log.contexto &&
                                                    Object.keys(log.contexto)
                                                        .length > 0 && (
                                                        <details className="mt-2">
                                                            <summary className="cursor-pointer text-sm font-medium text-indigo-700 dark:text-indigo-300">
                                                                Ver contexto
                                                            </summary>
                                                            <pre className="mt-2 whitespace-pre-wrap rounded-md bg-gray-50 p-3 text-xs text-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                                {JSON.stringify(
                                                                    log.contexto,
                                                                    null,
                                                                    2,
                                                                )}
                                                            </pre>
                                                        </details>
                                                    )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-4 py-10 text-center text-sm text-gray-600 dark:text-gray-300">
                            {logs.total > 0
                                ? 'Esta página não contém registros.'
                                : nivel
                                  ? 'Nenhum registro encontrado para este nível.'
                                  : 'Nenhum log foi registrado até o momento.'}
                        </p>
                    )}

                    {(logs.last_page > 1 || logs.current_page > 1) && (
                        <nav
                            aria-label="Paginação dos logs"
                            className="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 p-4 dark:border-gray-700"
                        >
                            <p className="text-sm text-gray-600 dark:text-gray-300">
                                Página {logs.current_page} de {logs.last_page}
                            </p>
                            <div className="flex gap-2">
                                {logs.prev_page_url && (
                                    <Link
                                        href={logs.prev_page_url}
                                        className={estiloLink}
                                        onStart={stop}
                                        onFinish={start}
                                    >
                                        Anterior
                                    </Link>
                                )}
                                {logs.next_page_url && (
                                    <Link
                                        href={logs.next_page_url}
                                        className={estiloLink}
                                        onStart={stop}
                                        onFinish={start}
                                    >
                                        Próxima
                                    </Link>
                                )}
                            </div>
                        </nav>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
