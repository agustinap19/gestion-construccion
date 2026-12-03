import React from 'react';
import { Link } from 'react-router-dom';
import { differenceInCalendarDays, parseISO, format } from 'date-fns';
import { es } from 'date-fns/locale';
import { Calendar, AlertTriangle, CheckCircle, Clock, Wrench, Undo2 } from 'lucide-react';
import Card from '../ui/Card';

const ICONOS = {
    fase: Calendar,
    proyecto: Calendar,
    cobro: Clock,
    cobro_listo: CheckCircle,
    mantenimiento: Wrench,
    devolucion: Undo2,
};

const COLORES = {
    fase: 'text-blue-500',
    proyecto: 'text-blue-500',
    cobro: 'text-amber-500',
    cobro_listo: 'text-emerald-500',
    mantenimiento: 'text-violet-500',
    devolucion: 'text-slate-500',
};

const describirFecha = (fechaIso) => {
    const dias = differenceInCalendarDays(parseISO(fechaIso), new Date());
    if (dias === 0) return 'Hoy';
    if (dias === 1) return 'Mañana';
    if (dias === -1) return 'Ayer (vencido)';
    if (dias < 0) return `Hace ${-dias} días (vencido)`;
    if (dias <= 7) return `En ${dias} días`;
    return format(parseISO(fechaIso), "d 'de' MMMM", { locale: es });
};

/** Eventos reales de los próximos 30 días (y vencidos abiertos), calculados por el backend. */
const EventosTimeline = ({ eventos = [] }) => (
    <Card className="h-[400px] flex flex-col">
        <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-6">Próximos eventos</h3>

        {eventos.length === 0 ? (
            <div className="flex-1 flex flex-col items-center justify-center text-center text-slate-500">
                <Calendar size={28} className="mb-2 opacity-60" />
                <p className="text-sm">No hay fases, cobros, mantenimientos ni devoluciones en los próximos 30 días.</p>
            </div>
        ) : (
            <div className="flex-1 overflow-y-auto pr-2 space-y-4">
                {eventos.map((evento, i) => {
                    const Icono = evento.vencido ? AlertTriangle : (ICONOS[evento.categoria] || Calendar);
                    const color = evento.vencido ? 'text-red-500' : (COLORES[evento.categoria] || 'text-slate-500');
                    const contenido = (
                        <>
                            <h4 className="text-sm font-semibold text-slate-800 dark:text-slate-200">{evento.titulo}</h4>
                            <p className="text-xs text-slate-500 mt-0.5">{evento.detalle}</p>
                            <p className={`text-xs mt-1 ${evento.vencido ? 'text-red-500 font-medium' : 'text-slate-400'}`}>
                                {describirFecha(evento.fecha)}
                            </p>
                        </>
                    );
                    return (
                        <div key={`${evento.categoria}-${evento.fecha}-${i}`} className="relative pl-6 pb-4 border-l-2 border-slate-200 dark:border-slate-700 last:border-0 last:pb-0">
                            <div className="absolute -left-[9px] top-0 bg-white dark:bg-[#121212]">
                                <Icono className={color} size={16} />
                            </div>
                            <div className="ml-2">
                                {evento.proyecto_id
                                    ? <Link to={`/dashboard/proyectos/${evento.proyecto_id}`} className="block hover:opacity-80">{contenido}</Link>
                                    : contenido}
                            </div>
                        </div>
                    );
                })}
            </div>
        )}
    </Card>
);

export default EventosTimeline;
