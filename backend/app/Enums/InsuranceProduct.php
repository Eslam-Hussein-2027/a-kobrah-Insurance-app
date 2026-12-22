<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

/**
 * Insurance products shown in the app.
 * Structure (issuance mode, form fields, documents) lives in config/products.php,
 * customer-facing text in lang/{locale}/products.php.
 */
enum InsuranceProduct: string
{
    use HasLabel;

    case Motor = 'motor';
    /** وثيقة تأمين المركبات الآلية الموحدة: compulsory cover + part of the supplementary (coverage type UNIFIED). */
    case UnifiedMotor = 'unified_motor';
    case Travel = 'travel';
    case OrangeCard = 'orange_card';
    case ForeignWorkers = 'foreign_workers';
    /** Health insurance (card التأمين الصحي). */
    case Vitality = 'vitality';
    /** Medical liability of one practitioner (فردي). */
    case MedicalLiability = 'medical_liability';
    /** Medical liability of a hospital, clinic or medical centre (جماعي). */
    case MedicalLiabilityGroup = 'medical_liability_group';

    public static function translationGroup(): string
    {
        return 'insurance_product';
    }

    /** Issued and paid inside the app (no staff involvement). */
    public function isInstant(): bool
    {
        return (bool) config("products.items.{$this->value}.instant", false);
    }

    /** Code of the card this product sits in (config products.groups), or null for its own home card. */
    public function group(): ?string
    {
        $group = config("products.items.{$this->value}.group");

        return is_string($group) && $group !== '' ? $group : null;
    }

    /** Switched on in config/products.php (offered). */
    public function isOffered(): bool
    {
        return in_array($this->value, (array) config('products.offered'), true);
    }

    /**
     * Products the app offers, in display order.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return array_map(fn (string $code) => self::from($code), array_values((array) config('products.offered')));
    }

    /**
     * Offered products that are handled through a request reviewed by staff.
     *
     * @return list<self>
     */
    public static function onRequest(): array
    {
        return array_values(array_filter(self::offered(), fn (self $product) => ! $product->isInstant()));
    }
}
