<?php
// Location: api/v1/helpers/dashboard/ResponseHelper.php

class ResponseHelper {
    
    /**
     * Return a standardized success response.
     */
    public static function success($message = "Success", $data = [], $statusCode = 200) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data'    => $data
        ]);
        exit;
    }

    /**
     * Return a standardized error response.
     */
    public static function error($message = "An error occurred", $statusCode = 400) {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        
        echo json_encode([
            'success' => false,
            'message' => $message,
            'data'    => null
        ]);
        exit;
    }

    /**
     * Return an unauthorized response (401).
     */
    public static function unauthorized($message = "Unauthorized access. Invalid or missing token.") {
        self::error($message, 401);
    }

    /**
     * Return a forbidden response (403).
     */
    public static function forbidden($message = "Forbidden. You do not have permission to access this resource.") {
        self::error($message, 403);
    }

    /**
     * Return a server error response (500).
     */
    public static function serverError($message = "Internal Server Error.") {
        self::error($message, 500);
    }
}
?>
