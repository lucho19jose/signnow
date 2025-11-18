<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Success response helper
     */
    protected function successResponse($data = null, $message = null, $code = 200)
    {
        $response = ['success' => true];

        if ($message) {
            $response['message'] = $message;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }

    /**
     * Error response helper
     */
    protected function errorResponse($message, $code = 'ERROR', $statusCode = 400, $details = null)
    {
        $response = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];

        if ($details) {
            $response['error']['details'] = $details;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Validation error response
     */
    protected function validationError($validator)
    {
        return $this->errorResponse(
            'The given data was invalid.',
            'VALIDATION_ERROR',
            422,
            $validator->errors()
        );
    }

    /**
     * Not found response
     */
    protected function notFoundResponse($message = 'Resource not found')
    {
        return $this->errorResponse($message, 'NOT_FOUND', 404);
    }

    /**
     * Unauthorized response
     */
    protected function unauthorizedResponse($message = 'Unauthorized')
    {
        return $this->errorResponse($message, 'UNAUTHORIZED', 401);
    }

    /**
     * Forbidden response
     */
    protected function forbiddenResponse($message = 'Forbidden')
    {
        return $this->errorResponse($message, 'FORBIDDEN', 403);
    }
}
