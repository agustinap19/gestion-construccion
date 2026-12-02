import React, { useEffect, useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import api from '../../services/api';

const field = 'rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm';
const today = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'America/La_Paz' }).format(new Date());

export default function LogsSistemaPanel() {
    const { user } = useAuth();
    const allowed = user?.estado === 'activo' && (user?.es_admin_central || ['super_admin', 'gerente'].includes(user?.rol?.nombre));
    const [draft, setDraft] = useState({ fecha: today(), nivel: '', buscar: '' });
    const [filters, setFilters] = useState(draft);
    const [page, setPage] = useState(1);
    const [revision, setRevision] = useState(0);
    const [result, setResult] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        if (!allowed) return;
        const controller = new AbortController();
        setBusy(true);
        setError('');
        api.get('/logs-sistema', { params: { ...filters, page }, signal: controller.signal })
            .then(response => { if (!controller.signal.aborted) setResult(response.data); })
            .catch(e => { if (!controller.signal.aborted) setError(e.response?.data?.message || 'No se pudieron cargar los logs.'); })
            .finally(() => { if (!controller.signal.aborted) setBusy(false); });
        return () => controller.abort();
    }, [allowed, filters, page, revision]);

    if (!allowed) return null;
    const change = e => setDraft(current => ({ ...current, [e.target.name]: e.target.value }));

    return <section className="md:col-span-2 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50 p-5 space-y-4 text-slate-900 dark:text-slate-100">
        <div>
            <h2 className="font-semibold">Logs del sistema</h2>
            <p className="text-sm text-slate-500">Operaciones de la API y solicitudes fallidas. Conservación: 30 días. Horarios de Bolivia.</p>
        </div>
        <form className="flex flex-wrap items-end gap-3" onSubmit={e => { e.preventDefault(); setPage(1); setFilters({ ...draft }); }}>
            <label className="grid gap-1 text-sm">Fecha<input className={field} required type="date" name="fecha" value={draft.fecha} onChange={change} /></label>
            <label className="grid gap-1 text-sm">Nivel<select className={field} name="nivel" value={draft.nivel} onChange={change}>
                <option value="">Todos</option><option value="info">Información</option><option value="warning">Advertencia</option><option value="error">Error</option>
            </select></label>
            <label className="grid gap-1 text-sm flex-1">Buscar<input className={field} name="buscar" maxLength={100} placeholder="Ruta, usuario, método o estado" value={draft.buscar} onChange={change} /></label>
            <button className="rounded-lg bg-violet-600 text-white px-4 py-2 disabled:opacity-50" disabled={busy}>Filtrar</button>
            <button type="button" className={field} disabled={busy} onClick={() => setRevision(n => n + 1)}>Actualizar</button>
        </form>
        {error && <p role="alert" className="text-red-500">{error}</p>}
        {busy && <p role="status" className="text-sm text-slate-500">Cargando logs…</p>}
        {result?.meta.truncado && <p className="text-sm text-amber-600">Se muestran los registros de los últimos 2 MB del archivo del día. Los filtros se aplican a ese tramo.</p>}
        {!busy && !error && result?.data.length === 0 && <p className="text-sm text-slate-500">No hay registros para estos filtros. Se registran nuevas operaciones desde la activación del módulo.</p>}
        {!error && <div className="overflow-x-auto" aria-busy={busy}>
            <table className="w-full text-sm text-left">
                <thead><tr className="border-b border-slate-200 dark:border-slate-700">{['Fecha y hora', 'Nivel', 'Usuario ID', 'Método', 'Ruta', 'Estado HTTP', 'Duración'].map(label => <th key={label} className="p-2 whitespace-nowrap">{label}</th>)}</tr></thead>
                <tbody>{result?.data.map((log, i) => <tr key={`${page}-${i}`} className="border-b border-slate-100 dark:border-slate-800">
                    <td className="p-2 whitespace-nowrap">{new Date(log.fecha).toLocaleString('es-BO', { timeZone: 'America/La_Paz' })}</td>
                    <td className={`p-2 font-medium ${log.nivel === 'error' ? 'text-red-500' : log.nivel === 'warning' ? 'text-amber-600' : 'text-emerald-600'}`}>{log.nivel}</td>
                    <td className="p-2">{log.usuario_id ?? 'Sin sesión'}</td><td className="p-2">{log.metodo}</td>
                    <td className="p-2 font-mono break-all">{log.ruta}</td><td className="p-2">{log.estado}</td><td className="p-2 whitespace-nowrap">{log.duracion_ms} ms</td>
                </tr>)}</tbody>
            </table>
        </div>}
        {result && <div className="flex flex-wrap items-center gap-3 text-sm">
            <span>{result.meta.total} registros · Página {result.meta.current_page} de {result.meta.last_page}</span>
            <button className={field} disabled={busy || page <= 1} onClick={() => setPage(p => p - 1)}>Anterior</button>
            <button className={field} disabled={busy || page >= result.meta.last_page} onClick={() => setPage(p => p + 1)}>Siguiente</button>
        </div>}
    </section>;
}
