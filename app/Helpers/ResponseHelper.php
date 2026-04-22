<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ResponseHelper
{
    public static function success($data = null, $message = "Success", $code = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null
        ], $code);
    }

    public static function error($message = "Something went wrong", $code = 500, $errors = null): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors
        ], $code);
    }

    public static function created($data = null, $message = "Created successfully"): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function notFound($message = "Resource not found"): JsonResponse
    {
        return self::error($message, 404);
    }

    public static function validationError($errors, $message = "Validation error"): JsonResponse
    {
        return self::error($message, 422, $errors);
    }

    public static function unauthorized($message = "Unauthorized"): JsonResponse
    {
        return self::error($message, 401);
    }
}