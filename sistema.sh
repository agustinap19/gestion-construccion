#!/usr/bin/env bash
# Atajos para manejar el sistema en local (Ubuntu + Docker).
# Uso: ./sistema.sh <comando>     (sin comando muestra la ayuda)
set -euo pipefail
cd "$(dirname "$0")"

URLS="
  Sistema web:   http://localhost:3000
  API backend:   http://localhost:8000/api
  Optimizador:   http://localhost:8002/docs
  MySQL (GUI):   127.0.0.1:3307  (usuario y contraseña en .env)"

case "${1:-ayuda}" in
  iniciar)
    [ -f .env ] || { echo "Falta .env: cp .env.example .env y completarlo."; exit 1; }
    docker compose up -d
    echo "Esperando al backend..."
    for _ in $(seq 1 60); do
      curl -fsS -o /dev/null http://localhost:8000/up 2>/dev/null && { echo "Listo.$URLS"; exit 0; }
      sleep 2
    done
    echo "El backend tarda en responder. Revisa: ./sistema.sh logs backend"
    ;;
  dev)
    # Desarrollo: backend con tu código montado (cambios al instante) + frontend con Vite
    [ -f .env ] || { echo "Falta .env: cp .env.example .env y completarlo."; exit 1; }
    docker compose stop frontend >/dev/null 2>&1 || true
    docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
    echo "Esperando al backend..."
    for _ in $(seq 1 90); do
      curl -fsS -o /dev/null http://localhost:8000/up 2>/dev/null && break
      sleep 2
    done
    cd Sistema-frontend
    [ -d node_modules ] || npm ci
    npm run dev
    ;;
  test)
    # Pruebas del backend en una base aparte (cakanagf_test); nunca toca la base de desarrollo
    ./"$(basename "$0")" preparar-test >/dev/null
    docker compose exec -T -u www-data backend php vendor/bin/phpunit "${@:2}"
    ;;
  preparar-test)
    set -a; . ./.env; set +a
    docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" database mysql -uroot \
      -e "CREATE DATABASE IF NOT EXISTS cakanagf_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    ;;
  reconstruir)
    # Usar después de cambiar código: vuelve a compilar las imágenes (los datos se conservan)
    docker compose up -d --build "${@:2}"
    echo "Reconstruido.$URLS"
    ;;
  detener)
    docker compose down          # los datos quedan guardados en los volúmenes
    ;;
  estado)
    docker compose ps
    ;;
  logs)
    # ./sistema.sh logs [backend|frontend|optimizacion|database]
    docker compose logs -f --tail=100 "${@:2}"
    ;;
  log-laravel)
    # Errores de Laravel y correos (con MAIL_MAILER=log aquí aparecen los enlaces de recuperación)
    docker compose exec -u www-data backend tail -n 200 -f storage/logs/laravel.log
    ;;
  sembrar)
    # Roles, permisos, configuración y el administrador inicial (ADMIN_EMAIL del .env)
    docker compose exec -u www-data backend php artisan db:seed --force
    ;;
  sembrar-demo)
    # Catálogos de demostración: materiales, biblioteca constructiva, tipologías, zonas, entidades
    docker compose exec -u www-data backend php artisan db:seed --class=CatalogosDemoSeeder --force
    ;;
  artisan)
    docker compose exec -u www-data backend php artisan "${@:2}"
    ;;
  front-dev)
    # Frontend con recarga en caliente: detiene el contenedor del frontend y usa Vite
    docker compose stop frontend
    cd Sistema-frontend
    [ -d node_modules ] || npm ci
    npm run dev
    ;;
  reiniciar-bd)
    read -r -p "Esto BORRA toda la base de datos local y la vuelve a crear vacía (roles, permisos y administrador). ¿Seguro? (escribe si): " ok
    [ "$ok" = "si" ] || { echo "Cancelado."; exit 0; }
    docker compose exec -u www-data backend php artisan migrate:fresh --seed --force
    ;;
  *)
    cat <<EOF
Comandos:
  ./sistema.sh iniciar        Levanta todo (base de datos, backend, optimizador, frontend)
  ./sistema.sh dev            Modo desarrollo: backend con código montado + frontend Vite
  ./sistema.sh test [filtro]  Corre las pruebas del backend en una base separada
  ./sistema.sh detener        Apaga todo (los datos se conservan)
  ./sistema.sh estado         Muestra qué contenedores están corriendo
  ./sistema.sh reconstruir    Recompila tras cambiar código (ej: ./sistema.sh reconstruir backend)
  ./sistema.sh logs [serv]    Muestra registros (backend, frontend, optimizacion, database)
  ./sistema.sh log-laravel    Muestra storage/logs/laravel.log (errores y correos)
  ./sistema.sh sembrar        Roles, permisos y administrador inicial
  ./sistema.sh sembrar-demo   Catálogos de demostración (materiales, biblioteca, tipologías)
  ./sistema.sh artisan ...    Ejecuta php artisan dentro del backend
  ./sistema.sh front-dev      Frontend con recarga en caliente (Vite) para desarrollar
  ./sistema.sh reiniciar-bd   Borra y recrea la base vacía
$URLS
EOF
    ;;
esac
