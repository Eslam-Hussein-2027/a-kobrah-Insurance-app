<?php

namespace App\Services\Travel\EuroAssist;

/**
 * What went wrong in a call to Euro Assist's travel policy API, from the HTTP status and body.
 */
enum EuroAssistErrorType: string
{
    /** EUROASSIST_USERNAME / EUROASSIST_PASSWORD are not set. */
    case NotConfigured = 'not_configured';

    /** 401 / 403: wrong username or password, or the account may not do this. */
    case Unauthorized = 'unauthorized';

    /** 400 / 422: a field is missing or refused (their message says which). */
    case Rejected = 'rejected';

    /** 404: no such policy, or a wrong address (base URL / path). */
    case NotFound = 'not_found';

    /** 429: too many requests; try again later. */
    case RateLimited = 'rate_limited';

    /** 5xx: their server failed. */
    case Server = 'server';

    /** No response (timeout, DNS, TLS). */
    case Connection = 'connection';

    /** An answer we could not read (e.g. a web page instead of JSON: a wrong base URL). */
    case InvalidResponse = 'invalid_response';
}
