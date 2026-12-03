<?php

namespace App\Services\Travel\EuroAssist;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Euro Assist's travel insurance API ("Travel Insurance Core API", v2.0).
 *
 *   POST /api/Login/Login                     username + password → JWT (cached until shortly before expiresOn)
 *   GET  /Policy/getPloiciesLookUps           plans, zones, countries, relationships
 *   POST /Policy/Create Policy                draft policy; they calculate the premium
 *   PUT  /Policy/Publish Policy/{id}/true     activates the policy
 *   GET  /Policy/pdf/generate/{id}            the certificate (PDF bytes)
 *   GET  /api/Policy/verify                   public check by passport and policy number
 *
 * The password and the token are never logged. Nothing is retried here except one new login on a 401.
 */
class EuroAssistClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $username,
        private readonly ?string $password,
        private readonly Cache $cache,
        private readonly int $timeoutSeconds = 30,
        /** "Policy" as in their guide; some installations serve the same endpoints under "api/Policy". */
        private readonly string $policyPath = 'Policy',
        /** Their lists (countries, relationships…) are kept this long: every price needs them. */
        private readonly int $lookupsMinutes = 720,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->username) && filled($this->password);
    }

    public function baseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /** A copy talking to another address (used by euroassist:check to find the right one). */
    public function withAddress(string $baseUrl, string $policyPath): self
    {
        return new self($baseUrl, $this->username, $this->password, $this->cache, $this->timeoutSeconds, $policyPath, $this->lookupsMinutes);
    }

    /**
     * Log in now (not from the cache): checks the username and password. Returns when the token expires.
     *
     * @throws EuroAssistException
     */
    public function login(): ?CarbonImmutable
    {
        $this->forgetToken();
        $this->token();

        $expires = $this->cache->get($this->tokenKey().':expires');

        return is_string($expires) ? CarbonImmutable::parse($expires) : null;
    }

    /**
     * Their plans, zones, countries and relationships: from the cache, or asked again with $fresh.
     *
     * @throws EuroAssistException
     */
    public function lookups(bool $fresh = false): EuroAssistLookups
    {
        return EuroAssistLookups::fromArray($this->rawLookups($fresh));
    }

    /**
     * The lists as they sent them (euroassist:check --raw shows them).
     *
     * @return array<string, mixed>
     *
     * @throws EuroAssistException
     */
    public function rawLookups(bool $fresh = false): array
    {
        $key = 'euroassist:lookups:'.substr(hash('sha256', $this->baseUrl().'|'.$this->policyPath.'|'.$this->username), 0, 16);
        $cached = $fresh ? null : $this->cache->get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $body = $this->object($this->call('get', $this->policy('getPloiciesLookUps')));
        $this->cache->put($key, $body, now()->addMinutes(max(1, $this->lookupsMinutes)));

        return $body;
    }

    /**
     * Create a draft policy and get its premium. Nothing is active (or owed) until it is published.
     *
     * @throws EuroAssistException
     */
    public function createDraft(EuroAssistPolicyInput $input): EuroAssistDraft
    {
        return EuroAssistDraft::fromArray($this->createRaw($input->toArray()));
    }

    /**
     * The answer to Create Policy as they sent it (euroassist:check shows it to confirm its fields).
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws EuroAssistException
     */
    public function createRaw(array $body): array
    {
        $answer = $this->object($this->call('post', $this->policy('Create Policy'), body: $body));
        $this->assertSucceeded($answer);

        return $answer;
    }

    /**
     * Publish (activate) a draft. Publishing an already published policy changes nothing, so this is
     * safe to repeat after a timeout. Returns their answer (it may carry the policy number).
     *
     * @return array<string, mixed>
     *
     * @throws EuroAssistException
     */
    public function publish(string $policyId): array
    {
        $response = $this->call('put', $this->policy('Publish Policy/'.rawurlencode($policyId).'/true'));
        $body = $response->json();
        $answer = is_array($body) && ! array_is_list($body) ? $body : [];
        $this->assertSucceeded($answer);

        return $answer;
    }

    /**
     * The policy certificate (PDF bytes).
     *
     * @throws EuroAssistException
     */
    public function pdf(string $policyId): string
    {
        $response = $this->call('get', $this->policy('pdf/generate/'.rawurlencode($policyId)), accept: 'application/pdf');

        if (! str_starts_with($response->body(), '%PDF')) {
            throw EuroAssistException::invalidResponse('the certificate is not a PDF', $response->status());
        }

        return $response->body();
    }

    /**
     * Public check (no login): the policy's holder and period, or null when they do not know it.
     *
     * @return array<string, mixed>|null
     *
     * @throws EuroAssistException
     */
    public function verify(string $passportNo, string $policyNo): ?array
    {
        try {
            $response = $this->http($this->timeoutSeconds)->get('api/Policy/verify', [
                'passportNo' => $passportNo,
                'policyNo' => $policyNo,
            ]);
        } catch (ConnectionException $exception) {
            throw EuroAssistException::connectionFailed($exception);
        }

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            throw EuroAssistException::fromResponse($response);
        }

        return $this->object($response);
    }

    // ------------------------------------------------------------------ HTTP

    /** Their paths contain spaces ("Create Policy"): each segment is encoded. */
    private function policy(string $path): string
    {
        $segments = array_map(
            fn (string $segment) => str_contains($segment, '%') ? $segment : rawurlencode($segment),
            explode('/', trim($this->policyPath, '/').'/'.$path),
        );

        return implode('/', $segments);
    }

    /**
     * @param  array<string, mixed>|null  $body
     *
     * @throws EuroAssistException
     */
    private function call(string $method, string $path, ?array $body = null, string $accept = 'application/json', bool $renewed = false): Response
    {
        $request = $this->http($this->timeoutSeconds)
            ->withToken($this->token())
            ->accept($accept);

        try {
            $response = match ($method) {
                'get' => $request->get($path),
                'put' => $request->put($path, $body ?? []),
                default => $request->post($path, $body ?? []),
            };
        } catch (ConnectionException $exception) {
            throw EuroAssistException::connectionFailed($exception);
        }

        // The cached token expired early: log in again once.
        if ($response->status() === 401 && ! $renewed) {
            $this->forgetToken();

            return $this->call($method, $path, $body, $accept, renewed: true);
        }

        if ($response->failed()) {
            throw EuroAssistException::fromResponse($response);
        }

        return $response;
    }

    /**
     * @throws EuroAssistException
     */
    private function token(): string
    {
        if (! $this->isConfigured()) {
            throw EuroAssistException::notConfigured();
        }

        $cached = $this->cache->get($this->tokenKey());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = $this->http($this->timeoutSeconds)->post('api/Login/Login', [
                'username' => (string) $this->username,
                'password' => (string) $this->password,
            ]);
        } catch (ConnectionException $exception) {
            throw EuroAssistException::connectionFailed($exception);
        }

        if ($response->failed()) {
            throw EuroAssistException::fromResponse($response);
        }

        $body = $response->json();
        $token = is_array($body) ? EuroAssistDraft::pick($body, ['token', 'accessToken']) : null;

        if (! is_string($token) || $token === '') {
            // A web page instead of JSON usually means the base URL is the portal, not the API.
            throw EuroAssistException::invalidResponse('login answer without a token', $response->status());
        }

        $expires = $this->expiry(is_array($body) ? EuroAssistDraft::pick($body, ['expiresOn', 'expiration', 'expires']) : null);
        $seconds = max(60, (int) now()->diffInSeconds($expires->subMinutes(5), false));

        $this->cache->put($this->tokenKey(), $token, $seconds);
        $this->cache->put($this->tokenKey().':expires', $expires->toIso8601String(), $seconds);

        return $token;
    }

    /** When their token expires; 30 minutes when they do not say. */
    private function expiry(mixed $value): CarbonImmutable
    {
        try {
            if (is_string($value) && $value !== '') {
                return CarbonImmutable::parse($value);
            }
        } catch (Throwable) {
        }

        return CarbonImmutable::now()->addMinutes(30);
    }

    private function forgetToken(): void
    {
        $this->cache->forget($this->tokenKey());
        $this->cache->forget($this->tokenKey().':expires');
    }

    /** Per address and account: changing either never reuses an old token. */
    private function tokenKey(): string
    {
        return 'euroassist:token:'.substr(hash('sha256', $this->baseUrl().'|'.$this->username.'|'.$this->password), 0, 16);
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->connectTimeout(min(10, $timeout))
            ->timeout($timeout);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws EuroAssistException
     */
    private function object(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body) || (array_is_list($body) && $body !== [])) {
            throw EuroAssistException::invalidResponse('expected a JSON object', $response->status());
        }

        return $body;
    }

    /**
     * A 200 that says it failed ({"success": false, "message": ...}).
     *
     * @param  array<string, mixed>  $body
     *
     * @throws EuroAssistException
     */
    private function assertSucceeded(array $body): void
    {
        $flag = EuroAssistDraft::pick($body, ['success', 'isSuccess', 'succeeded']);

        if ($flag === false) {
            $message = EuroAssistDraft::pick($body, ['message', 'error']);

            throw EuroAssistException::rejected(is_string($message) ? $message : null);
        }
    }
}
