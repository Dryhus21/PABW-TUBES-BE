<?php

namespace Modules\Penyaluran\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Galat bisnis modul Penyaluran. Otomatis dirender sebagai JSON {status, message}.
 */
class PenyaluranException extends Exception
{
    public function __construct(string $message, private int $status = 422, private array $errors = [])
    {
        parent::__construct($message);
    }

    public static function tidakDitemukan(string $message = 'Data tidak ditemukan'): self
    {
        return new self($message, 404);
    }

    public static function bentrok(string $message): self
    {
        return new self($message, 409);
    }

    public static function tidakValid(string $message, array $errors = []): self
    {
        return new self($message, 422, $errors);
    }

    public function render(): JsonResponse
    {
        $body = ['status' => 'error', 'message' => $this->getMessage()];
        if ($this->errors) {
            $body['errors'] = $this->errors;
        }

        return response()->json($body, $this->status);
    }
}
