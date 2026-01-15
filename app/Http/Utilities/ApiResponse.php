<?php

namespace App\Utilities;

// class ApiResponse
// {
//     public static function success($data = [], $message = 'Success', $statusCode = 200)
//     {
//         return [
//             'success' => true,
//             'message' => $message,
//             'data' => $data,
//             'timestamp' => time(),
//             'code' => $statusCode
//         ];
//     }

//     public static function error($message = 'Error', $errors = [], $statusCode = 400)
//     {
//         return [
//             'success' => false,
//             'message' => $message,
//             'errors' => $errors,
//             'timestamp' => time(),
//             'code' => $statusCode
//         ];
//     }

//     public static function validationError($errors = [], $message = 'Validation failed')
//     {
//         return self::error($message, $errors, 422);
//     }

//     public static function notFound($message = 'Resource not found')
//     {
//         return self::error($message, [], 404);
//     }

//     public static function unauthorized($message = 'Unauthorized access')
//     {
//         return self::error($message, [], 401);
//     }

//     public static function forbidden($message = 'Access forbidden')
//     {
//         return self::error($message, [], 403);
//     }

//     public static function serverError($message = 'Internal server error')
//     {
//         return self::error($message, [], 500);
//     }

//     public static function jsonResponse($data, $statusCode = 200)
//     {
//         http_response_code($statusCode);
//         header('Content-Type: application/json');
//         echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
//         exit;
//     }

//     public static function paginated($data, $total, $page, $perPage, $message = 'Success')
//     {
//         $totalPages = ceil($total / $perPage);

//         return self::success([
//             'items' => $data,
//             'pagination' => [
//                 'total' => $total,
//                 'page' => $page,
//                 'per_page' => $perPage,
//                 'total_pages' => $totalPages,
//                 'has_next' => $page < $totalPages,
//                 'has_prev' => $page > 1
//             ]
//         ], $message);
//     }
// }
class ApiResponse
{
    public static function success($data = [], string $message = 'Success', int $statusCode = 200): array
    {
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'status' => $statusCode,
            'timestamp' => time()
        ];
    }

    public static function error(string $message = 'Error', $errors = [], int $statusCode = 400): array
    {
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'status' => $statusCode,
            'timestamp' => time()
        ];
    }

    public static function validationError(array $errors, string $message = 'Validation failed'): array
    {
        return self::error($message, $errors, 422);
    }

    public static function notFound(string $message = 'Resource not found'): array
    {
        return self::error($message, [], 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): array
    {
        return self::error($message, [], 401);
    }

    public static function forbidden(string $message = 'Forbidden'): array
    {
        return self::error($message, [], 403);
    }

    public static function serverError(string $message = 'Internal server error'): array
    {
        return self::error($message, [], 500);
    }

    public static function jsonResponse(array $response, int $statusCode = null): void
    {
        if ($statusCode === null && isset($response['status'])) {
            $statusCode = $response['status'];
        }

        http_response_code($statusCode ?? 200);
        header('Content-Type: application/json');
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
}