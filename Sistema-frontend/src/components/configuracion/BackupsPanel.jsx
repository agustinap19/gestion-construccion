import React, { useCallback, useEffect, useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import backupService from '../../services/backupService';
import toast from 'react-hot-toast';

const labels = { pendiente: 'En cola', procesando: 'Generando', completado: 'Completado', fallido: 'Fallido' };
export default function BackupsPanel() {
    const { user } = useAuth();
    const allowed = !!user?.es_admin_central || ['super_admin', 'gerente'].includes(user?.rol?.nombre);
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [action, setAction] = useState(null);
    const load = useCallback(async () => {
        try { setResult(await backupService.getAll()); setError(''); }
        catch (e) { setError(e.response?.data?.message || 'No se pudieron consultar las copias.'); }
    }, []);
    const running = result?.data?.some(b => ['pendiente', 'procesando'].includes(b.estado));
    useEffect(() => {
        if (!allowed) return;
        load();
        const timer = setInterval(load, running ? 5000 : 30000);
        return () => clearInterval(timer);
    }, [allowed, load, running]);
    if (!allowed) return null;
    const generate = async () => {
        setBusy(true);
        try { await backupService.generar(); toast.success('Copia en cola. Puedes seguir trabajando mientras se genera.'); await load(); }
        catch (e) { toast.error(e.response?.data?.message || 'No se pudo solicitar el backup.'); }
        finally { setBusy(false); }
    };
    const remove = async b => {
        if (!window.confirm(`¿Eliminar permanentemente ${b.nombre_archivo}?`)) return;
        setAction(b.id);
        try { await backupService.eliminar(b.id); await load(); }
        catch (e) { toast.error(e.response?.data?.message || 'No se pudo eliminar.'); }
        finally { setAction(null); }
    };
    const download = async b => {
        setAction(b.id);
        try { await backupService.descargar(b.id, b.nombre_archivo); }
        catch { toast.error('No se pudo descargar la copia. Actualiza la lista e intenta de nuevo.'); }
        finally { setAction(null); }
    };
    const schedule = result?.programacion;
    return <section className="md:col-span-2 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50 p-5 space-y-4">
        <div className="flex flex-wrap justify-between gap-3 items-center">
            <div><h2 className="font-semibold text-slate-900 dark:text-white">Copias de seguridad</h2>
                <p className="text-sm text-slate-500">Base de datos, archivos públicos y privados subidos al sistema.</p></div>
            <button onClick={generate} disabled={busy || running} className="px-4 py-2 rounded-xl bg-violet-600 text-white disabled:opacity-50">
                {busy ? 'Solicitando…' : running ? 'Copia en proceso…' : 'Generar backup'}
            </button>
        </div>
        <p className="text-sm text-slate-500">Cada domingo a las 00:00 (hora de Bolivia).
            {schedule && <> Próxima: {new Date(schedule.proxima_ejecucion).toLocaleString('es-BO', { timeZone: schedule.timezone })}.</>}
        </p>
        {error && <div role="alert" className="text-red-500 text-sm">{error} <button onClick={load} className="underline">Reintentar</button></div>}
        {!result && !error && <p>Cargando copias…</p>}
        {result?.data?.length === 0 && <p className="text-sm text-slate-500">Todavía no hay copias de seguridad.</p>}
        <div className="space-y-3">{result?.data?.map(b => <div key={b.id} className="rounded-xl border border-slate-200 dark:border-slate-700 p-3 flex flex-wrap gap-3 justify-between items-center">
            <div className="min-w-0 flex-1">
                <p className="text-sm font-medium break-all text-slate-900 dark:text-white">{b.nombre_archivo}</p>
                <p className="text-xs text-slate-500">{b.fecha_legible} · {b.tipo === 'automatico' ? 'Automático' : 'Manual'} · {labels[b.estado] || b.estado} · {b.tamanio_formateado}</p>
                {b.generado_por && <p className="text-xs text-slate-500">Solicitado por {b.generado_por}</p>}
                {b.error && <p className="text-sm text-red-500" role="alert">{b.error}</p>}
                {b.estado === 'completado' && !b.existe && <p className="text-xs text-amber-600">El archivo ya no está disponible.</p>}
            </div>
            <div className="flex gap-3 text-sm">
                <button onClick={() => download(b)} disabled={!b.existe || action === b.id} className="text-blue-500 disabled:opacity-40">Descargar</button>
                <button onClick={() => remove(b)} disabled={['pendiente', 'procesando'].includes(b.estado) || action === b.id} className="text-red-500 disabled:opacity-40">Eliminar</button>
            </div>
        </div>)}</div>
        <p className="text-xs text-slate-500">Se conservan {schedule?.retencion?.manual ?? 10} copias manuales y {schedule?.retencion?.automatico ?? 8} semanales. La rotación se aplica después de completar una copia nueva.</p>
        <p className="text-xs text-slate-500">Descarga también una copia a otro equipo. La programación necesita el servidor y la base de datos encendidos.</p>
    </section>;
}