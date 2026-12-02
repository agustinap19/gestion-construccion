<?php

namespace App\Logging;

use DateTimeZone;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;

class SistemaLogger
{
    public function __invoke(array $config): Logger
    {
        $timezone = new DateTimeZone('America/La_Paz');
        $handler = new RotatingFileHandler(
            $config['path'], 30, Level::Info, true, null, true,
            timezone: $timezone,
        );
        $handler->setFormatter(new JsonFormatter);

        return new Logger('sistema', [$handler], timezone: $timezone);
    }
}
