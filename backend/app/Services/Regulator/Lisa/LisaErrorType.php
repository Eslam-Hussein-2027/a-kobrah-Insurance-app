<?php

namespace App\Services\Regulator\Lisa;

/**
 * What went wrong in a call to the authority's API, from the HTTP status and body shape.
 */
enum LisaErrorType: string
{
    /** REGULATOR_API_KEY is not set. */
    case NotConfigured = 'not_configured';

    /** 401: missing, invalid, revoked or expired API key (or a JWT that could not be renewed). */
    case Unauthorized = 'unauthorized';

    /** 403: the key's user may not issue or change compulsory policies. */
    case Forbidden = 'forbidden';

    /** 400 problem-details: a field is missing or out of range. Messages are in Arabic. */
    case Validation = 'validation';

    /** 400 / 422 with success=false: a business rule refused the request (Arabic message). */
    case Rejected = 'rejected';

    /** 404: no such policy for this company, or no vehicle models for a type. */
    case NotFound = 'not_found';

    /** 429: wait retryAfter seconds. */
    case RateLimited = 'rate_limited';

    /** 503: the company's pool of policy codes is empty. */
    case PoolExhausted = 'pool_exhausted';

    /** 5xx: the authority failed. For POST /create the policy may or may not have been saved. */
    case Server = 'server';

    /** No response (timeout, DNS, TLS). For POST /create the policy may or may not have been saved. */
    case Connection = 'connection';

    /** An answer we could not read. */
    case InvalidResponse = 'invalid_response';
}
