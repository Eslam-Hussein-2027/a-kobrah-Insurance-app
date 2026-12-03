<?php

namespace App\Services\Travel\EuroAssist;

/**
 * A policy created at Euro Assist and not published yet: its id, its number when they send it, and the
 * premium they calculated for all its travellers.
 */
final readonly class EuroAssistDraft
{
    public function __construct(
        public string $id,
        public ?string $policyNo,
        /** Total for all travellers, 3 decimals ("45.000"). */
        public string $premium,
        public ?string $currency = null,
    ) {}

    /**
     * Their answer is not described beyond "total and premium": the id, number and amount are looked
     * for under the usual names, at the top or inside a data / result / policy wrapper.
     *
     * @param  array<string, mixed>  $body
     *
     * @throws EuroAssistException
     */
    public static function fromArray(array $body): self
    {
        $id = self::pick($body, ['policyId', 'id', 'policyID']);
        $total = self::pick($body, ['total', 'totalPremium', 'premium', 'totalAmount']);

        if (! is_scalar($id) || trim((string) $id) === '') {
            throw EuroAssistException::invalidResponse('created policy without an id (keys: '.implode(', ', self::keys($body)).')');
        }

        if (! is_numeric($total) || (float) $total <= 0) {
            throw EuroAssistException::invalidResponse('created policy without a premium (keys: '.implode(', ', self::keys($body)).')');
        }

        $number = self::pick($body, ['policyNo', 'policyNumber', 'policy_no', 'certificateNo', 'certificateNumber', 'serialNo']);
        $currency = self::pick($body, ['currency', 'currencyCode', 'currencyName']);

        return new self(
            id: trim((string) $id),
            policyNo: is_scalar($number) && trim((string) $number) !== '' ? trim((string) $number) : null,
            premium: number_format(round((float) $total, 3), 3, '.', ''),
            currency: is_string($currency) && trim($currency) !== '' ? trim($currency) : null,
        );
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  list<string>  $names
     */
    public static function pick(array $body, array $names): mixed
    {
        foreach ([$body, ...self::wrapped($body)] as $level) {
            $lower = array_change_key_case($level);

            foreach ($names as $name) {
                $value = $lower[strtolower($name)] ?? null;

                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<string>
     */
    public static function keys(array $body): array
    {
        $keys = [];

        foreach ([$body, ...self::wrapped($body)] as $level) {
            $keys = [...$keys, ...array_map('strval', array_keys($level))];
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<array<string, mixed>>
     */
    private static function wrapped(array $body): array
    {
        $levels = [];

        foreach (['data', 'result', 'policy', 'value', 'model'] as $wrapper) {
            foreach ($body as $key => $value) {
                if (strcasecmp((string) $key, $wrapper) === 0 && is_array($value) && ! array_is_list($value)) {
                    $levels[] = $value;
                }
            }
        }

        return $levels;
    }
}
