<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

/**
 * Standar log: satu baris JSON per kejadian (bisa disaring dengan jq/Loki),
 * data rahasia disamarkan sebelum ditulis. request_id & user_id datang dari Context.
 * Dipasang lewat 'tap' di config/logging.php.
 */
class StructuredLog
{
    /** Kunci yang isinya tidak boleh masuk log, di level mana pun. */
    private const SECRET = [
        'password', 'password_confirmation', 'current_password', 'token', '_token', 'remember_token',
        'secret', 'authorization', 'cookie', 'card', 'ktp', 'signature',
    ];

    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            $handler->setFormatter(new JsonFormatter(includeStacktraces: true));
        }

        $logger->pushProcessor(fn (LogRecord $record) => $record->with(
            context: self::redact($record->context),
            extra: self::redact($record->extra),
        ));
    }

    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET, true)) {
                $data[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }

        return $data;
    }
}
