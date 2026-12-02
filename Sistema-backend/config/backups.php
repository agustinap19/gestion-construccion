<?php
return [
    'directory' => storage_path('app/backups'),
    'timezone' => 'America/La_Paz',
    'cron' => '0 0 * * 0',
    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
    'timeout' => 600,
    'retention' => ['manual' => 10, 'automatico' => 8],
    'sources' => ['archivos' => storage_path('app/public'), 'privados' => storage_path('app/private')],
];