# Arranque local en Windows

Desde la carpeta gestion-construccion, con MySQL de Laragon iniciado:

```powershell
powershell -ExecutionPolicy Bypass -File .\iniciar-local.ps1
```

- Frontend: http://localhost:3000
- Backend: http://localhost:8000/api
- Documentacion del optimizador: http://localhost:8002/docs

Los procesos arrancan en segundo plano. Los registros local.stdout.log y local.stderr.log estan dentro de cada componente.
PHP 8.4 esta instalado dentro de .runtime/php84; las dependencias bloqueadas requieren PHP >=8.4.1 y <8.5.
La base local gestion_construccion_local es independiente de gestion_construccion.
Los .env contienen configuracion local y no se incluyen en Git.

## Acceso de prueba

Administrador: admin@prueba.com / Admin123!
El segundo factor esta temporalmente deshabilitado con AUTH_TWO_FACTOR_ENABLED=false en Sistema-backend/.env. Para reactivarlo, cambiar a true y ejecutar .runtime/php84/php.exe Sistema-backend/artisan config:clear. El secreto de prueba para Google Authenticator es JBSWY3DPEHPK3PXP. En Docker, cambiar tambien la variable del .env de la raiz y recrear el backend.

## Servicios externos

MAIL_MAILER=log guarda los correos y enlaces de recuperacion en Sistema-backend/storage/logs/laravel.log. Para enviarlos realmente hay que configurar SMTP con credenciales propias.
VITE_ORS_API_KEY queda vacio: los mapas usan el fallback existente de lineas rectas. Para rutas por calles hay que proporcionar una clave propia de OpenRouteService y reiniciar Vite.

## Docker

Como alternativa, iniciar Docker Desktop y ejecutar docker compose up --build -d.
Docker usa la configuracion .env de la raiz y una base distinta en su volumen.
Para cargar datos de prueba en una base Docker nueva: docker compose exec backend php artisan db:seed --force.
## Backups automaticos

El planificador de Windows se instala con instalar-tareas.ps1; iniciar-local.ps1 lo activa cuando ya existe. Ver BACKUPS.md para horario, requisitos y restauracion.
