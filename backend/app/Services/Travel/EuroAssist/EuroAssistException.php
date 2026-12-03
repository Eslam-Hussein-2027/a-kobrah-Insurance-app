<?php

namespace App\Services\Travel\EuroAssist;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * A failed call to Euro Assist. {@see self::providerMessage()} carries their own message when they sent one.
 */
class EuroAssistException extends RuntimeException
{
    public function __construct(
        public readonly EuroAssistErrorType $type,
        string $message,
        public readonly ?int $status = null,
        private readonly ?string $providerText = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self(EuroAssistErrorType::NotConfigured, 'EUROASSIST_USERNAME / EUROASSIST_PASSWORD are not set');
    }

    public static function connectionFailed(ConnectionException $exception): self
    {
        return new self(EuroAssistErrorType::Connection, 'No response from Euro Assist: '.$exception->getMessage(), previous: $exception);
    }

    public static function invalidResponse(string $what, ?int $status = null): self
    {
        return new self(EuroAssistErrorType::InvalidResponse, 'Unreadable answer from Euro Assist: '.$what, $status);
    }

    /** A 2xx answer whose body says it failed. */
    public static function rejected(?string $message, int $status = 200): self
    {
        return new self(EuroAssistErrorType::Rejected, 'Euro Assist refused: '.($message ?? 'no message'), $status, $message);
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $text = self::messageIn($response);

        $type = match (true) {
            $status === 401, $status === 403 => EuroAssistErrorType::Unauthorized,
            $status === 404 => EuroAssistErrorType::NotFound,
            $status === 429 => EuroAssistErrorType::RateLimited,
            $status >= 500 => EuroAssistErrorType::Server,
            default => EuroAssistErrorType::Rejected,
        };

        return new self(
            type: $type,
            message: sprintf('Euro Assist API %d (%s): %s', $status, $type->value, $text ?? 'no message'),
            status: $status,
            providerText: $type === EuroAssistErrorType::Rejected ? $text : null,
        );
    }

    /** Their message for a refused request (missing field, wrong value...), if they sent one. */
    public function providerMessage(): ?string
    {
        return $this->providerText;
    }

    /** Their price list has no price for this zone, plan, trip length or age ("Price Not Found …"). */
    public function isNoPrice(): bool
    {
        return $this->type === EuroAssistErrorType::Rejected
            && str_contains(strtolower((string) $this->providerText), 'price not found');
    }

    /** Worth trying again later without changing anything. */
    public function isTemporary(): bool
    {
        return in_array($this->type, [EuroAssistErrorType::Connection, EuroAssistErrorType::Server, EuroAssistErrorType::RateLimited], true);
    }

    /**
     * The readable part of an error body: a message, problem-details errors, or plain text.
     */
    private static function messageIn(Response $response): ?string
    {
        $body = $response->json();

        if (is_array($body)) {
            $parts = [];

            if (isset($body['errors']) && is_array($body['errors'])) {
                foreach ($body['errors'] as $field => $messages) {
                    foreach ((array) $messages as $message) {
                        if (is_scalar($message)) {
                            $parts[] = (is_string($field) ? $field.': ' : '').$message;
                        }
                    }
                }
            }

            foreach (['message', 'Message', 'title', 'error', 'detail'] as $key) {
                if ($parts === [] && is_string($body[$key] ?? null) && trim($body[$key]) !== '') {
                    $parts[] = trim($body[$key]);
                }
            }

            return $parts === [] ? null : mb_substr(implode(' ', $parts), 0, 500);
        }

        if (is_string($body) && trim($body) !== '') {
            return mb_substr(trim($body), 0, 500);
        }

        return self::textOfPage($response->body());
    }

    /**
     * A web server's error page (IIS / ASP.NET): its title or heading, not its styles.
     */
    private static function textOfPage(string $body): ?string
    {
        foreach (['/<title[^>]*>(.*?)<\/title>/is', '/<h2[^>]*>(.*?)<\/h2>/is', '/<h1[^>]*>(.*?)<\/h1>/is'] as $pattern) {
            if (preg_match($pattern, $body, $match) === 1 && trim(strip_tags($match[1])) !== '') {
                return mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags($match[1]))), 0, 200);
            }
        }

        $raw = trim(strip_tags((string) preg_replace('/<(style|script)[^>]*>.*?<\/\1>/is', ' ', $body)));

        return $raw === '' ? null : mb_substr((string) preg_replace('/\s+/', ' ', $raw), 0, 300);
    }
}
