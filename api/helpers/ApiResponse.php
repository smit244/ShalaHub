<?php
class ApiResponse {
    public static function send($success, $message = "", $data = null, $errors = null, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        $response = [
            "success" => $success,
            "message" => $message
        ];
        if ($success) {
            $response["data"] = $data;
        } else {
            $response["errors"] = $errors ? (is_array($errors) ? $errors : [$errors]) : [];
        }
        echo json_encode($response);
        exit();
    }
    
    public static function success($message, $data = [], $statusCode = 200) {
        self::send(true, $message, $data, null, $statusCode);
    }
    
    public static function error($message, $errors = [], $statusCode = 400) {
        self::send(false, $message, null, $errors, $statusCode);
    }
}
?>
