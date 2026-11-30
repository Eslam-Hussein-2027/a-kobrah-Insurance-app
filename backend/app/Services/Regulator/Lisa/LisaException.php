<?php

namespace App\Services\Regulator\Lisa;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * A failed call to the authority's API. The authority's own messages are Arabic and meant for end users
 * (see the API guide, "Localization"); {@see self::regulatorMessage()} carries them when there is one.
 */
class LisaException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors  field => Arabic messages (validation errors)
     */
    public function __construct(
        public readonly LisaErrorType $type,
        string $message,
        public readonly ?int $status = null,
        public readonly array $errors = [],
        /** Seconds to wait before calling again (429). */
        public readonly ?int $retryAfter = null,
        /** POST /cancel failure code: 1 not found, 2 already cancelled, 3 grace period over, 4 bad state, 5 internal. */
        public readonly ?int $failureCode = null,
        /** The authority's message for the end user (Arabic), when it sent one. */
        private readonly ?string $userText = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self(LisaErrorType::NotConfigured, 'REGULATOR_API_KEY is not set');
    }

    public static function connectionFailed(ConnectionException $exception): self
    {
        return new self(LisaErrorType::Connection, 'No response from the authority: '.$exception->getMessage(), previous: $exception);
    }

    public static function invalidResponse(string $what, ?int $status = null): self
    {
        return new self(LisaErrorType::InvalidResponse, 'Unreadable answer from the authority: '.$what, $status);
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $body = $response->json();
        $errors = [];
        $text = null;
        $failureCode = null;

        if (is_array($body)) {
            // Problem-details: { "title": ..., "status": 400, "errors": { "Field": ["..."] } }
            if (isset($body['errors']) && is_array($body['errors'])) {
                foreach ($body['errors'] as $field => $messages) {
                    $errors[(string) $field] = array_values(array_map('strval', (array) $messages));
                }
                $text = implode(' ', array_merge(...array_values($errors ?: [[]]))) ?: null;
            }

            $text ??= is_string($body['message'] ?? null) && $body['message'] !== '' ? $body['message'] : null;
            $failureCode = isset($body['failureCode']) ? (int) $body['failureCode'] : null;
        } elseif (is_string($body) && $body !== '') {
            $text = $body;
        } elseif (trim($response->body()) !== '') {
            $text = mb_substr(trim($response->body()), 0, 300);
        }

        $type = match (true) {
            $status === 401 => LisaErrorType::Unauthorized,
            $status === 403 => LisaErrorType::Forbidden,
            $status === 404 => LisaErrorType::NotFound,
            $status === 429 => LisaErrorType::RateLimited,
            $status === 503 => LisaErrorType::PoolExhausted,
            $status >= 500 => LisaErrorType::Server,
            $errors !== [] => LisaErrorType::Validation,
            default => LisaErrorType::Rejected,
        };

        $retryAfter = $response->header('Retry-After');

        return new self(
            type: $type,
            message: sprintf('Authority API %d (%s): %s', $status, $type->value, $text ?? 'no message'),
            status: $status,
            errors: $errors,
            retryAfter: is_numeric($retryAfter) ? max(1, (int) $retryAfter) : null,
            failureCode: $failureCode,
            // Only business and validation answers are written for end users.
            userText: in_array($type, [LisaErrorType::Validation, LisaErrorType::Rejected, LisaErrorType::NotFound], true) ? $text : null,
        );
    }

    /** A 2xx answer whose body says success=false. */
    public static function rejected(?string $message, int $status, ?int $failureCode = null): self
    {
        return new self(
            LisaErrorType::Rejected,
            'Authority refused: '.($message ?? 'no message'),
            $status,
            failureCode: $failureCode,
            userText: $message,
        );
    }

    /** The authority's Arabic message for the customer or the admin, if it sent one. */
    public function regulatorMessage(): ?string
    {
        return $this->userText;
    }

    /**
     * POST /create only: the request may have reached the authority and allocated a code.
     * Look the policy up (GET /policies) before sending it again.
     */
    public function outcomeUnknown(): bool
    {
        return in_array($this->type, [LisaErrorType::Connection, LisaErrorType::Server, LisaErrorType::InvalidResponse], true);
    }

    /** Worth trying again later without changing anything. */
    public function isTemporary(): bool
    {
        return in_array($this->type, [LisaErrorType::Connection, LisaErrorType::Server, LisaErrorType::RateLimited], true);
    }
}
