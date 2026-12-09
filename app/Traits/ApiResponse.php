<?php

namespace App\Traits;

trait ApiResponse
{
    public function successResponse($data = null, $message = 'Ok', $statucCode = 200)
    {
        return response()
            ->json([
                'success' => true,
                'message' => $message,
                'data' => $data,
                'errors' => null,
            ], $statucCode);
    }
 
    public function errorResponse($message = '', $statucCode = 400, $errors = [])
    {
        return response()
            ->json([
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => $errors,
            ], $statucCode);
    }
}
