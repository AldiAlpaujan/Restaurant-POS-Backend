<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ErrorFilter extends Exception
{
    public function __construct(
        private readonly string $errorDetail,
        private readonly mixed $errorData = null,
        int $statusCode = 400
    ) {
        parent::__construct($errorDetail, $statusCode);
    }

    public function getErrorDetail(): string
    {
        return $this->errorDetail;
    }

    public function getErrorData(): mixed
    {
        return $this->errorData;
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'code' => $this->getCode(),
            'error_detail' => $this->errorDetail,
            'error_data' => $this->errorData,
        ], $this->getCode());
    }

    // --- Static factory methods ---

    public static function internalServerError(mixed $error = null): self
    {
        return new self('internal_server_error', $error, 500);
    }

    public static function unauthorized(): self
    {
        return new self('unauthorized', null, 401);
    }

    public static function forbidden(): self
    {
        return new self('forbidden', null, 403);
    }

    public static function badRequestMessage(string $message): self
    {
        return new self('bad_request_message', $message, 400);
    }

    public static function badRequestModel(mixed $errors): self
    {
        return new self('bad_model_request', $errors, 400);
    }

    public static function routeNotFound(): self
    {
        return new self('route_not_found', null, 404);
    }

    public static function resourceNotFound(): self
    {
        return new self('resource_not_found', null, 404);
    }
}
