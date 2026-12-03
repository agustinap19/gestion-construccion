# Copias de seguridad

## Uso

En Configuracion > Copias de seguridad, el administrador central (super_admin o es_admin_central) y el gerente pueden solicitar, consultar, descargar y eliminar copias. Un administrador de proyecto no tiene acceso a la base completa. La API tambien comprueba el rol y que la cuenta este activa.

Generar devuelve HTTP 202: la copia pasa por pendiente, procesando y completado o fallido. El panel actualiza el estado; la descarga solo se habilita al completar y verificar el archivo. 

El ZIP contiene database.sql, archivos/ (storage/app/public), privados/ (storage/app/private) y manifest.json con hashes SHA-256. No omite archivos por su tamano. No incluye .env, APP_KEY, codigo fuente ni copias anteriores. Conserva APP_KEY y las credenciales de recuperacion en un lugar seguro separado.

## Horario

Cada domingo a las 00:00 America/La_Paz (UTC-4). Hay una comprobacion de recuperacion cada cinco minutos: si el servidor estaba apagado, genera la copia de la semana actual cuando vuelve a funcionar. No reconstruye semanas pasadas. El primer arranque puede generar la primera copia semanal inmediatamente. Una clave unica por semana evita duplicados. Los fallos automaticos se reintentan como maximo una vez por hora.

Se conservan las ultimas 10 copias manuales y 8 automaticas, por separado. Solo se rota despues de publicar una nueva copia correcta. Las copias estan en storage/app/backups, fuera de public/storage y excluidas de Git. SHA-256 permite detectar alteraciones, pero no cifra el contenido: guarda las descargas en un lugar protegido y mantén una copia fuera del equipo.

## Comandos manuales

Desde la raiz del proyecto (con Docker levantado):

```bash
./sistema.sh artisan backup:generar --tipo=manual
./sistema.sh artisan backup:generar --tipo=automatico
./sistema.sh artisan schedule:list
```

BACKUP_MYSQLDUMP_PATH configura el ejecutable (en Docker: mariadb-dump). La conexion usa la misma configuracion MySQL de Laravel. El usuario MySQL necesita permisos para exportar tablas, vistas, triggers, eventos y rutinas. Si el volcado falla, la copia se marca fallida: no se sustituye silenciosamente por un exportador incompleto.

## Docker / servidor

El backend incorpora un worker para la cola backups y schedule:work supervisados y reiniciados automaticamente. El timeout del worker (1500 s) es menor que retry_after (1800 s). Los archivos subidos y copias usan volumenes persistentes. El calendario sigue la zona de Bolivia aunque el contenedor use UTC.

Aplicar mediante docker compose up --build -d. Antes de recrear un contenedor ya usado sin volumenes, guardar sus archivos storage/app/public, storage/app/private y storage/app/backups: los volumenes nuevos no recuperan archivos de otro contenedor eliminado. Este cambio no despliega ni modifica el servidor de produccion.

En un servidor sin Docker: mantener un worker supervisado con php artisan queue:work backups --queue=backups --timeout=1500 y un cron por minuto que ejecute php artisan schedule:run desde Sistema-backend. Usar una sola instalacion programadora por base; si se despliegan varios nodos, centralizar tambien el almacenamiento de copias y el mecanismo de bloqueo antes de habilitar el scheduler en mas de uno.

## Restauracion controlada

1. Descargar y verificar la copia, conservar una copia de la base actual y detener los workers de la instancia donde se restaurara.
2. Extraer el ZIP en un directorio protegido. El manifiesto guarda el hash del SQL y de cada archivo; el servidor verifica esos hashes al generar y el hash del ZIP al descargar.
3. Crear una base VACIA de recuperacion. Importar database.sql con el cliente mysql apuntando a esa base, nunca a la base en uso. Ejemplo: mysql --user=usuario --password --database=recuperacion --execute="source /ruta/database.sql". El SQL no contiene CREATE DATABASE ni USE para evitar redirigir la restauracion a la base original.
4. Copiar archivos/ a storage/app/public y privados/ a storage/app/private de una instancia separada; mantener su APP_KEY original y recrear storage:link.
5. Revisar en la base restaurada las filas pendientes de jobs (cola backups) y los registros de backups pendientes/procesando antes de arrancar sus workers: describen tareas del momento de la copia. No ejecutar tareas antiguas sin revisarlas.
6. Verificar usuarios, proyectos, documentos y montos en la instancia recuperada antes de decidir sustituir la instancia actual.

La copia SQL de tablas InnoDB usa single-transaction. No ejecutar migraciones ni cambios de estructura durante el volcado. Los archivos se leen despues del SQL: para una instantanea estricta entre base y archivos, pausar las escrituras/subidas mientras se realiza la copia. Los hashes detectan archivos que cambian durante su lectura, no sustituyen una instantanea del sistema de archivos.

## Verificacion

Desde la raiz: ./sistema.sh artisan test tests/Feature/Backups/BackupsTest.php

La suite crea bases backup_test_* aisladas y las elimina al terminar. Verifica permisos, cola, ZIP con archivo mayor a 50 MB, SQL restaurable en otra base, integridad de descarga, limpieza tras fallo, retencion por tipo, rutas y horario semanal. Necesita MySQL local con permiso para crear bases temporales y mysqldump.

Referencias de implementacion: [Laravel Scheduler](https://laravel.com/docs/12.x/scheduling), [Laravel Queues](https://laravel.com/docs/12.x/queues), [MySQL mysqldump](https://dev.mysql.com/doc/refman/8.0/en/mysqldump.html).