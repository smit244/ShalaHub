<?php
class Logger {
    private static $logFile = __DIR__ . '/../../logs/api.log';

    public static function init() {
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
    }

    public static function log($level, $message, $context = []) {
        self::init();
        $date = date('Y-m-d H:i:s');
        $contextString = !empty($context) ? json_encode($context) : '';
        $logEntry = "[{$date}] [{$level}] {$message} {$contextString}" . PHP_EOL;
        error_log($logEntry, 3, self::$logFile);
    }

    public static function info($message, $context = []) {
        self::log('INFO', $message, $context);
    }

    public static function error($message, $context = []) {
        self::log('ERROR', $message, $context);
    }
}
?>
