<?php

namespace App\Services\Regulator\Lisa;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The Insurance Supervisory Authority's API for compulsory motor policies ("LISA Insurance API" v1).
 *
 * Authentication: the API key (X-API-Key) is exchanged for a short-lived JWT (POST /api/auth/token),
 * cached here until shortly before it expires and renewed once on a 401. Neither is ever logged.
 *
 * Nothing is retried here except that renewal: in particular POST /create is never sent twice, as a
 * repeat after a timeout could allocate a second policy code. Callers decide what to do with a
 * {@see LisaException} (429 carries Retry-After).
 */
class LisaClient
{
    /** All dates sent and received are Libyan local time (UTC+02:00, no DST). */
    public const TIMEZONE = 'Africa/Tripoli';

    private const COMPULSORY = 'api/insurances/compulsory/';

    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly Cache $cache,
        private readonly int $timeoutSeconds = 20,
        private readonly int $issueTimeoutSeconds = 60,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->apiKey);
    }

    /**
     * @return list<LisaVehicleType>
     *
     * @throws LisaException
     */
    public function vehicleTypes(): array
    {
        return $this->list($this->call('get', self::COMPULSORY.'get-type-vehicles'), LisaVehicleType::fromArray(...));
    }

    /**
     * Specific models of a main type (typeVechicle2Id), with their tariffs. Empty when the type has none.
     *
     * @return list<LisaVehicleModel>
     *
     * @throws LisaException
     */
    public function vehicleSpecs(string $typeId): array
    {
        try {
            $response = $this->call('get', self::COMPULSORY.'get-spec-vehicles', ['typeId' => $typeId]);
        } catch (LisaException $exception) {
            if ($exception->type === LisaErrorType::NotFound) {
                return [];
            }

            throw $exception;
        }

        return $this->list($response, LisaVehicleModel::fromArray(...));
    }

    /**
     * Optional detail models of a main type (typeVechicle3Id). Empty when the type has none.
     *
     * @return list<LisaVehicleModel>
     *
     * @throws LisaException
     */
    public function vehicleDetails(string $typeId): array
    {
        return $this->list(
            $this->call('get', self::COMPULSORY.'get-detail-vehicles', ['typeId' => $typeId]),
            LisaVehicleModel::fromArray(...),
        );
    }

    /**
     * The official premium for these inputs. Reserves nothing, safe to call any number of times.
     *
     * @throws LisaException
     */
    public function inquiry(LisaPolicyInput $input): LisaQuote
    {
        $body = $this->object($this->call('post', self::COMPULSORY.'inquiry', body: $input->toArray()));

        if (($body['success'] ?? true) === false) {
            throw LisaException::rejected($this->text($body['message'] ?? null), 200);
        }

        return LisaQuote::fromArray($body);
    }

    /**
     * Issue the policy: allocates a code from the company's pool. Never retried here; on a
     * {@see LisaException::outcomeUnknown()} failure look it up with {@see self::policies()} first.
     *
     * @throws LisaException
     */
    public function create(LisaPolicyInput $input): LisaIssuedPolicy
    {
        $body = $this->object($this->call(
            'post',
            self::COMPULSORY.'create',
            body: $input->toArray(),
            timeout: $this->issueTimeoutSeconds,
        ));

        if (($body['success'] ?? false) !== true) {
            throw LisaException::rejected($this->text($body['message'] ?? null), 200);
        }

        $issued = LisaIssuedPolicy::fromArray($body);

        if ($issued->policyId === '' || $issued->policyNo === '') {
            throw LisaException::invalidResponse('create without policyId / transactionCode', 200);
        }

        return $issued;
    }

    /**
     * Cancel within the grace period (24 hours from issuing by default). The code is not returned to the pool.
     *
     * @throws LisaException failureCode: 1 not found, 2 already cancelled, 3 grace period over, 4 bad state, 5 internal
     */
    public function cancel(string $policyId, string $reason): void
    {
        $body = $this->object($this->call('post', self::COMPULSORY.'cancel', body: [
            'policyId' => $policyId,
            'reason' => mb_substr($reason, 0, 500),
        ]));

        if (($body['success'] ?? false) !== true) {
            throw LisaException::rejected($this->text($body['message'] ?? null), 200, isset($body['failureCode']) ? (int) $body['failureCode'] : null);
        }
    }

    /**
     * The company's policies, newest first. searchTerm matches the policy number, insured's name or plate.
     *
     * @throws LisaException
     */
    public function policies(
        int $page = 1,
        int $pageSize = 50,
        ?string $searchTerm = null,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $to = null,
    ): LisaPolicyPage {
        return LisaPolicyPage::fromArray($this->object($this->call('get', self::COMPULSORY.'policies', [
            'pageNumber' => $page,
            'pageSize' => min(100, max(1, $pageSize)),
            'searchTerm' => $searchTerm !== null ? mb_substr($searchTerm, 0, 100) : null,
            'startDate' => $from?->setTimezone(self::TIMEZONE)->toDateString(),
            'endDate' => $to?->setTimezone(self::TIMEZONE)->toDateString(),
        ])));
    }

    /**
     * A fresh PDF for an issued (or cancelled) policy, by policy number or GUID. Earlier PDF links may stop working.
     *
     * @throws LisaException
     */
    public function reprint(string $policyCode): LisaIssuedPolicy
    {
        $body = $this->object($this->call('get', self::COMPULSORY.'policies/'.rawurlencode($policyCode).'/reprint', timeout: $this->issueTimeoutSeconds));

        if (($body['success'] ?? false) !== true) {
            throw LisaException::rejected($this->text($body['message'] ?? null), 200);
        }

        return LisaIssuedPolicy::fromArray($body);
    }

    /**
     * @throws LisaException
     */
    public function serialStats(): LisaSerialStats
    {
        return LisaSerialStats::fromArray($this->object($this->call('get', self::COMPULSORY.'serial-codes/stats')));
    }

    /**
     * Download a PDF the authority generated. Only links on the authority's own host are followed.
     *
     * @throws LisaException
     */
    public function downloadPdf(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $sameHost = is_string($host) && strcasecmp($host, (string) parse_url($this->baseUrl, PHP_URL_HOST)) === 0;

        if (! $sameHost || parse_url($url, PHP_URL_SCHEME) !== parse_url($this->baseUrl, PHP_URL_SCHEME)) {
            throw LisaException::invalidResponse('PDF link outside the authority: '.$url);
        }

        try {
            $response = Http::timeout($this->issueTimeoutSeconds)->get($url);
        } catch (ConnectionException $exception) {
            throw LisaException::connectionFailed($exception);
        }

        if ($response->failed()) {
            throw LisaException::fromResponse($response);
        }

        if (! str_starts_with($response->body(), '%PDF')) {
            throw LisaException::invalidResponse('the PDF link did not return a PDF', $response->status());
        }

        return $response->body();
    }

    /** Parse a date the authority sent (Libyan time, with or without an offset). */
    public static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, self::TIMEZONE);
        } catch (Throwable) {
            return null;
        }
    }

    // ------------------------------------------------------------------ HTTP

    /**
     * @param  array<string, scalar|null>  $query  null values are left out
     * @param  array<string, mixed>|null  $body
     *
     * @throws LisaException
     */
    private function call(string $method, string $path, array $query = [], ?array $body = null, ?int $timeout = null, bool $renewed = false): Response
    {
        $request = $this->http($timeout ?? $this->timeoutSeconds)
            ->withToken($this->token())
            ->withQueryParameters(array_filter($query, fn ($value) => $value !== null && $value !== ''));

        try {
            $response = $method === 'get' ? $request->get($path) : $request->post($path, $body ?? []);
        } catch (ConnectionException $exception) {
            throw LisaException::connectionFailed($exception);
        }

        // The cached JWT expired or was revoked early: renew it once.
        if ($response->status() === 401 && ! $renewed) {
            $this->forgetToken();

            return $this->call($method, $path, $query, $body, $timeout, renewed: true);
        }

        if ($response->failed()) {
            throw LisaException::fromResponse($response);
        }

        return $response;
    }

    /**
     * The JWT for the protected endpoints, from the cache or a new exchange of the API key.
     *
     * @throws LisaException
     */
    private function token(): string
    {
        if (! $this->isConfigured()) {
            throw LisaException::notConfigured();
        }

        $cached = $this->cache->get($this->tokenKey());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = $this->http($this->timeoutSeconds)
                ->withHeaders(['X-API-Key' => (string) $this->apiKey])
                ->post('api/auth/token');
        } catch (ConnectionException $exception) {
            throw LisaException::connectionFailed($exception);
        }

        if ($response->failed()) {
            throw LisaException::fromResponse($response);
        }

        $token = $response->json('accessToken');

        if (! is_string($token) || $token === '') {
            throw LisaException::invalidResponse('token answer without accessToken', $response->status());
        }

        // Renew two minutes early so a request never leaves with a token about to expire.
        $lifetime = (int) ($response->json('expiresIn') ?? 0);
        $this->cache->put($this->tokenKey(), $token, max(30, $lifetime - 120));

        return $token;
    }

    private function forgetToken(): void
    {
        $this->cache->forget($this->tokenKey());
    }

    /** Per key, so changing REGULATOR_API_KEY never reuses a token issued for the old one. */
    private function tokenKey(): string
    {
        return 'regulator:lisa:token:'.substr(hash('sha256', (string) $this->apiKey), 0, 16);
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(min(10, $timeout))
            ->timeout($timeout);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws LisaException
     */
    private function object(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body) || (array_is_list($body) && $body !== [])) {
            throw LisaException::invalidResponse('expected a JSON object', $response->status());
        }

        return $body;
    }

    /**
     * @template T
     *
     * @param  callable(array<string, mixed>): T  $map
     * @return list<T>
     *
     * @throws LisaException
     */
    private function list(Response $response, callable $map): array
    {
        $body = $response->json();

        if (! is_array($body) || ! array_is_list($body)) {
            throw LisaException::invalidResponse('expected a JSON array', $response->status());
        }

        return array_map(fn ($row) => $map((array) $row), $body);
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
