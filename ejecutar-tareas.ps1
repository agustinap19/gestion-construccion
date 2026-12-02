$ErrorActionPreference = 'Stop'
$php = Join-Path $PSScriptRoot '.runtime\php84\php.exe'
$backend = Join-Path $PSScriptRoot 'Sistema-backend'
Push-Location $backend
try {
    & $php artisan schedule:run --no-interaction --no-ansi *>> (Join-Path $backend 'storage\logs\scheduler-local.log')
    if ($LASTEXITCODE -ne 0) { throw 'Fallo el planificador; revisar scheduler-local.log.' }
    & $php artisan queue:work backups --queue=backups --stop-when-empty --sleep=1 --tries=20 --timeout=1500 --no-interaction --no-ansi *>> (Join-Path $backend 'storage\logs\backups-worker.log')
    if ($LASTEXITCODE -ne 0) { throw 'Fallo el worker; revisar backups-worker.log.' }
} finally { Pop-Location }