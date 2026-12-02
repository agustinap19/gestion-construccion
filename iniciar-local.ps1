$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$php = (Join-Path $projectRoot '.runtime\php84\php.exe')
if (!(Test-Path $php)) { throw 'Se necesita PHP 8.4.1 o superior; actualiza la ruta en este script.' }
$python = Join-Path $projectRoot 'Sistema-optimizacion\venv\Scripts\python.exe'
$services = @(
    @{ Name='backend'; Port=8000; Exe=$php; Args=@('artisan','serve','--host=127.0.0.1','--port=8000','--no-reload'); Dir='Sistema-backend' },
    @{ Name='optimizacion'; Port=8002; Exe=$python; Args=@('run.py'); Dir='Sistema-optimizacion' },
    @{ Name='frontend'; Port=3000; Exe=(Get-Command node).Source; Args=@('node_modules/vite/bin/vite.js','--host','127.0.0.1','--port','3000','--strictPort'); Dir='Sistema-frontend' }
)
foreach ($service in $services) {
    if (Get-NetTCPConnection -State Listen -LocalPort $service.Port -ErrorAction SilentlyContinue) {
        Write-Host "Puerto $($service.Port) ocupado; no se inicia $($service.Name)."
        continue
    }
    $dir = Join-Path $projectRoot $service.Dir
    $proc = Start-Process -FilePath $service.Exe -ArgumentList $service.Args -WorkingDirectory $dir -WindowStyle Hidden -RedirectStandardOutput (Join-Path $dir 'local.stdout.log') -RedirectStandardError (Join-Path $dir 'local.stderr.log') -PassThru
    $ready = $false
    $deadline = [DateTime]::UtcNow.AddSeconds(30)
    while ([DateTime]::UtcNow -lt $deadline) {
        $client = New-Object Net.Sockets.TcpClient
        try {
            $client.Connect('127.0.0.1', $service.Port)
            $ready = $true
            break
        } catch {
            Start-Sleep -Milliseconds 250
        } finally {
            $client.Dispose()
        }
    }
    if (!$ready) { throw "No arranco $($service.Name). Revisa los archivos local.stdout.log y local.stderr.log en $dir." }
    Write-Host "$($service.Name): listo en el puerto $($service.Port) (PID $($proc.Id))"
}
Write-Host 'Frontend: http://localhost:3000 | API: http://localhost:8000/api | Optimizador: http://localhost:8002/docs'
# Solo procesa copias manuales. No activa el planificador de Windows.
$backupWorker = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.ExecutablePath -eq $php -and $_.CommandLine -match 'artisan.*queue:work.*backups' }
if (!$backupWorker) {
    $backendDir = Join-Path $projectRoot 'Sistema-backend'
    Start-Process -FilePath $php -ArgumentList @('artisan','queue:work','backups','--queue=backups','--sleep=3','--tries=20','--timeout=1500') -WorkingDirectory $backendDir -WindowStyle Hidden -RedirectStandardOutput (Join-Path $backendDir 'backups-worker.stdout.log') -RedirectStandardError (Join-Path $backendDir 'backups-worker.stderr.log') | Out-Null
}