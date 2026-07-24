<?php
require_once __DIR__ . '/ApiResponse.php';
require_once __DIR__ . '/Logger.php';

class ErrorHandler {
    public static function handleException(Throwable $e) {
        Logger::error("Uncaught Exception", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        $message = "An unexpected error occurred.";
        if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
            $message = $e->getMessage();
        }
        
        ApiResponse::error($message, [], 500);
    }

    public static function handleError($level, $message, $file, $line) {
        if (error_reporting() !== 0) {
            throw new ErrorException($message, 0, $level, $file, $line);
        }
    }
}

set_exception_handler(['ErrorHandler', 'handleException']);
set_error_handler(['ErrorHandler', 'handleError']);
?>
