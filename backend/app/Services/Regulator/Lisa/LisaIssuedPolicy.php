<?php

namespace App\Services\Regulator\Lisa;

/**
 * POST /create and GET /policies/{code}/reprint: the policy at the authority and its PDF.
 */
final readonly class LisaIssuedPolicy
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        /** GUID used by /cancel and /insured. */
        public string $policyId,
        /** The printed policy number, e.g. LISA-YH4P-C5XC-M45R-X2VV. */
        public string $policyNo,
        /** Null when the PDF could not be generated; ask for it again with reprint. */
        public ?string $pdfUrl,
        public ?string $message,
        public array $warnings,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            policyId: (string) ($body['policyId'] ?? ''),
            policyNo: (string) ($body['transactionCode'] ?? ''),
            pdfUrl: filled($body['pdfUrl'] ?? null) ? (string) $body['pdfUrl'] : null,
            message: filled($body['message'] ?? null) ? (string) $body['message'] : null,
            warnings: array_values(array_map('strval', (array) ($body['warnings'] ?? []))),
        );
    }
}
