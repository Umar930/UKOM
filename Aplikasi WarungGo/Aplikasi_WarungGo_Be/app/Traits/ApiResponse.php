<?php

namespace App\Traits;

trait ApiResponse
{
    /**
     * Success response
     */
    protected function successResponse($data = null, string $message = 'Success', int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Error response
     */
    protected function errorResponse(string $message = 'Error', int $code = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Created response (201)
     */
    protected function createdResponse($data = null, string $message = 'Data berhasil dibuat')
    {
        return $this->successResponse($data, $message, 201);
    }

    /**
     * Not found response (404)
     */
    protected function notFoundResponse(string $message = 'Data tidak ditemukan')
    {
        return $this->errorResponse($message, 404);
    }

    /**
     * Unauthorized response (401)
     */
    protected function unauthorizedResponse(string $message = 'Unauthorized')
    {
        return $this->errorResponse($message, 401);
    }

    /**
     * Forbidden response (403)
     */
    protected function forbiddenResponse(string $message = 'Akses ditolak')
    {
        return $this->errorResponse($message, 403);
    }

    /**
     * Validation error response (422)
     */
    protected function validationErrorResponse($errors, string $message = 'Validasi gagal')
    {
        return $this->errorResponse($message, 422, $errors);
    }
}
