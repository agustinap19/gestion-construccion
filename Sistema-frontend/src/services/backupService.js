import api from './api';

const backupService = {
    /**
     * Obtiene la lista de todos los backups.
     */
    getAll: async () => {
        const res = await api.get('/backups');
        return res.data;
    },

    /**
     * Encola un backup manual y devuelve su identificador y estado.
     */
    generar: async () => {
        const res = await api.post('/backups', {}, { timeout: 120_000 }); // 2 min timeout
        return res.data;
    },

    /**
     * Descarga un backup como archivo ZIP.
     * Dispara la descarga directa del navegador.
     */
    descargar: async (id, nombreArchivo) => {
        const res = await api.get(`/backups/${id}/descargar`, {
            responseType: 'blob',
            timeout: 60_000,
        });
        const url  = window.URL.createObjectURL(new Blob([res.data]));
        const link = document.createElement('a');
        link.href  = url;
        link.setAttribute('download', nombreArchivo);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    },

    /**
     * Elimina un backup del servidor.
     */
    eliminar: async (id) => {
        const res = await api.delete(`/backups/${id}`);
        return res.data;
    },

    /**
     * Calcula la fecha del próximo domingo a medianoche.
     */
};

export default backupService;
