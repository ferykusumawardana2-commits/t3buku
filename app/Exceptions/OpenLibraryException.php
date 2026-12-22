<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Error saat memanggil Open Library. Menyimpan status HTTP, jumlah percobaan,
 * dan cuplikan body respons agar bisa dicatat ke sync_logs.error_message.
 */
class OpenLibraryException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly int $attempts = 0,
        public readonly ?string $responseBody = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** Pesan lengkap untuk disimpan di log transaksi. */
    public function toLogMessage(): string
    {
        $parts = [$this->getMessage()];

        if ($this->httpStatus !== null) {
            $parts[] = "HTTP {$this->httpStatus}";
        }

        $parts[] = "percobaan: {$this->attempts}";

        if ($this->responseBody) {
            $parts[] = 'respons: '.mb_substr($this->responseBody, 0, 500);
        }

        return implode(' | ', $parts);
    }
}
