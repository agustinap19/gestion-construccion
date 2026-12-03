# Arranque local (Ubuntu + Docker)

Todo el sistema corre en Docker: MySQL 8, backend Laravel (PHP 8.4), optimizador Python (FastAPI) y frontend React.
No hace falta instalar PHP, Composer ni MySQL en el equipo.

## Requisitos (una sola vez)

- Docker Engine y Docker Compose v2
- Usuario en el grupo docker: `sudo usermod -aG docker $USER` y luego cerrar sesión y volver a entrar
- Node.js 20.19 o superior, para el frontend en modo desarrollo (`./sistema.sh dev`)

## Primera vez

```bash
cp .env.example .env        # completar APP_KEY, DB_PASSWORD y ADMIN_EMAIL (instrucciones dentro del archivo)
docker compose up -d --build
./sistema.sh sembrar        # roles, permisos, configuración y el administrador inicial
./sistema.sh sembrar-demo   # opcional: catálogos de demostración (materiales, biblioteca, tipologías)
```

`sembrar` crea el usuario de `ADMIN_EMAIL`. Si `ADMIN_PASSWORD` está vacío, genera una contraseña temporal y la muestra una sola vez.
En el primer ingreso el sistema pide cambiar la contraseña y configurar el autenticador (Google Authenticator, Authy o FreeOTP) escaneando un código QR.

La base no trae usuarios ni proyectos de prueba.

## Día a día

```bash
./sistema.sh dev            # desarrollo: backend con tu código montado + frontend Vite (recarga en caliente)
./sistema.sh iniciar        # modo "como producción": imágenes compiladas
./sistema.sh detener        # apagar (los datos se conservan)
./sistema.sh test           # pruebas del backend (base separada cakanagf_test)
./sistema.sh                # ver todos los comandos
```

| Servicio | URL |
|---|---|
| Sistema web | http://localhost:3000 |
| API | http://localhost:8000/api |
| Documentación del optimizador | http://localhost:8002/docs |
| MySQL (DBeaver, Workbench…) | 127.0.0.1:3307, con las credenciales del `.env` |

## Desarrollo

- **`./sistema.sh dev`** monta `Sistema-backend/` dentro del contenedor (`docker-compose.dev.yml`): los cambios de PHP se ven al instante, sin reconstruir. El frontend corre con Vite en el puerto 3000.
- **Modo producción** (`./sistema.sh iniciar`): el código se copia dentro de la imagen; después de modificarlo ejecuta `./sistema.sh reconstruir backend` (o `frontend`, `optimizacion`).
- **Pruebas:** `./sistema.sh test` usa la base `cakanagf_test`. `tests/TestCase.php` aborta si la base configurada no termina en `_test`, para que nunca se borre la base de desarrollo.
- **Errores de Laravel:** `./sistema.sh log-laravel`.

## Configuración

| Archivo | Uso |
|---|---|
| `.env` (raíz) | Lo lee Docker Compose. Es la única configuración del backend y la base. |
| `Sistema-frontend/.env` | Para Vite (`./sistema.sh dev`). |

Los `.env` no se suben a Git; las plantillas son los `.env.example`.

- `AUTH_TWO_FACTOR_ENABLED=false` en el `.env` de la raíz omite el segundo factor (solo para desarrollo). Con `true`, cada usuario configura su autenticador en el primer ingreso.
- `MAIL_MAILER=log`: los correos y los enlaces de recuperación de contraseña se guardan en `storage/logs/laravel.log` (consúltalos con `./sistema.sh log-laravel`). Para enviarlos de verdad, configura SMTP en el `.env` de la raíz.
- `VITE_ORS_API_KEY` vacío: los mapas dibujan las rutas en línea recta. Para rutas por calles, agrega una clave de OpenRouteService.

## Backups

El backend en Docker incluye el worker de la cola `backups` y el planificador (supervisord). Ver BACKUPS.md.
