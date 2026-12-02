$ErrorActionPreference = 'Stop'
$scriptPath = Join-Path $PSScriptRoot 'ejecutar-tareas.ps1'
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File "'+$scriptPath+'"') -WorkingDirectory $PSScriptRoot
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 30)
$user = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Limited
$name = 'GestionConstruccion-Planificador'
Register-ScheduledTask -TaskName $name -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Description 'Ejecuta el calendario Laravel y procesa los backups; domingos 00:00 America/La_Paz, con recuperacion al volver a encender.' -Force | Out-Null
Start-ScheduledTask -TaskName $name
Write-Host "Tarea instalada: $name. Se ejecuta cada minuto mientras esta sesion de Windows este iniciada."