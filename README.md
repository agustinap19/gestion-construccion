# CA & KANAGF — Sistema de Gestión de Construcción

Sistema web para gestión de proyectos de construcción desarrollado para CA & KANAGF S.R.L.

## Arquitectura
       INTERNET
           │
┌──────────▼──────────┐
│      FRONTEND        │
│    React 19 + Vite   │
│   NGINX puerto 80    │
│  constructora-       │
│  cakanagf.lat        │
└──────────┬──────────┘
           │ HTTPS /api/*
┌──────────▼──────────┐
│      BACKEND         │
│    Laravel 12        │
│  PHP-FPM + NGINX     │
│  api.constructora-   │
│  cakanagf.lat        │
└──────────┬──────────┘
           │ MySQL interno
┌──────────▼──────────┐
│      DATABASE        │
│     MySQL 8.0        │
│  red interna Docker  │
└─────────────────────┘

## URLs de producción

- Frontend: https://constructora-cakanagf.lat
- API: https://api.constructora-cakanagf.lat

## Entorno local

Ver [ARRANQUE-LOCAL.md](ARRANQUE-LOCAL.md). En resumen:

```bash
cp .env.example .env        # completar APP_KEY, DB_PASSWORD y ADMIN_EMAIL
docker compose up -d --build
./sistema.sh sembrar        # roles, permisos y administrador inicial
./sistema.sh dev            # desarrollo con recarga en caliente
```

Frontend: http://localhost:3000 · API: http://localhost:8000/api · Optimizador: http://localhost:8002/docs

## Acceso

No hay usuarios de prueba. `./sistema.sh sembrar` crea el administrador definido en `ADMIN_EMAIL`; en el primer ingreso pide cambiar la contraseña y configurar el autenticador (Google Authenticator, Authy o FreeOTP) escaneando un código QR.

## Documentación

- [FUNCIONAMIENTO_SISTEMA.md](FUNCIONAMIENTO_SISTEMA.md): cómo debe funcionar el sistema (especificación).
- [PLAN_DE_TRABAJO.md](PLAN_DE_TRABAJO.md): diagnóstico y plan por etapas para llegar a esa especificación.

## Versiones

| Tag | Estado | Descripción |
|-----|--------|-------------|
| v1.2.0 | ✅ Producción | TOTP + dispositivo confiable + Docker + deploy VPS |
| v1.1.0 | ✅ Estable | Autenticación en dos pasos |
| v1.0.0 | ✅ Estable | JWT + autenticación base |

```bash
git checkout v1.2.0
docker compose up --build
```

## Checklist de funcionalidades

- [x] Registro de usuario
- [x] Login con email y contraseña
- [x] Verificación TOTP con Google Authenticator
- [x] Checkbox "Confiar en este dispositivo" (30 días)
- [x] Rutas protegidas con JWT
- [x] Roles: super_admin, gerente, encargado_finanzas, administrador_proyecto, tecnico_campo, encargado_almacen, obrero
- [x] Gestión de proyectos, contratos y beneficiarios
- [x] Módulo de almacenes con trazabilidad
- [x] Reportes exportables en PDF y Excel
- [x] Cierre de sesión
- [x] Deploy en VPS con HTTPS y dominio propio

## Stack tecnológico

| Capa | Tecnología |
|------|------------|
| Frontend | React 19, Vite 7, Tailwind CSS 4 |
| Backend | Laravel 12, PHP 8.4 |
| Base de datos | MySQL 8.0 |
| Autenticación | JWT + TOTP (2FA) |
| Contenedores | Docker + Docker Compose |
| Deploy | VPS Hostinger KVM 2, Ubuntu 24.04 |
| Dominio | constructora-cakanagf.lat |
