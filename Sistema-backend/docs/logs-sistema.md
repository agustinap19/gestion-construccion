# Logs del sistema

El panel está en **Configuración → Logs del sistema**. Requiere un usuario activo con administración central o rol `super_admin` / `gerente`.

Se registran las operaciones de la API (POST, PUT, PATCH, DELETE) y las consultas fallidas. Se omiten GET exitosos y OPTIONS. Cada evento incluye fecha, nivel, ID de usuario cuando hay sesión, método, plantilla de ruta, estado HTTP y duración. Los parámetros de ruta, query strings, cuerpos, contraseñas, tokens y mensajes de excepciones no se guardan en este canal.

Los archivos JSON por línea se crean en `storage/logs/sistema-YYYY-MM-DD.log`, con fecha y rotación en `America/La_Paz`. Se conservan hasta 30 archivos diarios; la limpieza se realiza al rotar el archivo después de una nueva escritura. No requiere tablas ni migraciones. En despliegues con configuración cacheada, ejecutar `php artisan config:cache` y reiniciar procesos persistentes para aplicar el canal y middleware nuevos. El proceso PHP necesita permiso de escritura en `storage/logs`.

`GET /api/logs-sistema` permite `fecha` (YYYY-MM-DD), `nivel` (info, warning, error), `buscar` (máximo 100 caracteres), `page` y `per_page` (máximo 100). Devuelve `data` y `meta`, ordenados desde el evento más reciente. Para limitar memoria y lectura, consulta los últimos 2 MB del archivo elegido e indica `meta.truncado` cuando corresponde. Los filtros y el total se refieren a ese tramo.

Los registros comienzan al activar el módulo. Los errores técnicos y sus trazas continúan en el canal habitual de Laravel; el panel muestra únicamente los eventos del canal `sistema`. Los trabajos de cola y comandos no pasan por este middleware. Para diagnosticar esas tareas, consultar sus archivos de logs existentes.

Pruebas: `php artisan test --filter=LogsSistemaTest` (PHP 8.2 o superior).
