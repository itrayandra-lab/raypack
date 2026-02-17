<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function success($message = 'Success', $data = null, $statusCode = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if (!is_null($data)) {
            $response['data'] = $data;
        }

        return response()->json($response, $statusCode);
    }

    protected function error($message = 'Error', $errors = null, $statusCode = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!is_null($errors)) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }

    protected function created($message = 'Created successfully', $data = null): JsonResponse
    {
        return $this->success($message, $data, 201);
    }

    protected function updated($message = 'Updated successfully', $data = null): JsonResponse
    {
        return $this->success($message, $data, 200);
    }

    protected function deleted($message = 'Deleted successfully'): JsonResponse
    {
        return $this->success($message, null, 200);
    }

    protected function notFound($message = 'Resource not found'): JsonResponse
    {
        return $this->error($message, null, 404);
    }

    protected function unauthorized($message = 'Unauthorized'): JsonResponse
    {
        return $this->error($message, null, 401);
    }

    protected function forbidden($message = 'Forbidden'): JsonResponse
    {
        return $this->error($message, null, 403);
    }

    protected function validationError($message = 'Validation failed', $errors = null): JsonResponse
    {
        return $this->error($message, $errors, 422);
    }

    protected function serverError($message = 'Internal server error'): JsonResponse
    {
        return $this->error($message, null, 500);
    }

    protected function customResponse($data, $statusCode = 200): JsonResponse
    {
        return response()->json($data, $statusCode);
    }

    protected function paginated($data, $message = 'Data retrieved successfully'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data->items(),
            'pagination' => [
                'total' => $data->total(),
                'per_page' => $data->perPage(),
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'from' => $data->firstItem(),
                'to' => $data->lastItem(),
            ]
        ], 200);
    }
}
