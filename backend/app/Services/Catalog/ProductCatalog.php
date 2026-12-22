<?php

namespace App\Services\Catalog;

use App\Enums\InsuranceProduct;

/**
 * Builds the localized product catalog from config/products.php + lang/{locale}/products.php.
 */
class ProductCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return array_map(fn (InsuranceProduct $product) => $this->describe($product), InsuranceProduct::offered());
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(InsuranceProduct $product): array
    {
        $code = $product->value;

        return [
            'code' => $code,
            'name' => $product->label(),
            'title' => __("products.{$code}.title"),
            'description' => __("products.{$code}.description"),
            'issuance' => $product->isInstant() ? 'instant' : 'request',
            'icon' => (string) config("products.items.{$code}.icon"),
            // The card it sits in (see groups()), or null for its own card on the home screen.
            'group' => $this->groupOf($product),
            'covers' => (array) __("products.{$code}.covers"),
            'documents' => array_map(
                fn (string $key) => ['key' => $key, 'label' => $this->documentLabel($key)],
                $this->documentKeys($product),
            ),
            'fields' => array_map(fn (array $field) => [
                'key' => $field['key'],
                'label' => $this->fieldLabel($field['key']),
                'type' => $field['type'],
                'required' => (bool) $field['required'],
                'min' => $field['min'] ?? null,
                'max' => $field['max'] ?? null,
                ...($field['type'] === 'select' ? ['options' => array_map(
                    fn (string $option) => ['value' => $option, 'label' => $this->optionLabel($field['key'], $option)],
                    $this->options($field),
                )] : []),
            ], $this->fields($product)),
        ];
    }

    /**
     * Cards that hold several products (config products.groups), each shown while one of its
     * products is offered. Ordered by their first offered product, like the home screen.
     *
     * @return list<array{code: string, name: string, description: string, icon: string, parent: string|null}>
     */
    public function groups(): array
    {
        $codes = [];

        foreach (InsuranceProduct::offered() as $product) {
            foreach ($this->groupChain($product) as $code) {
                $codes[$code] = true;
            }
        }

        return array_map(fn (string $code) => [
            'code' => $code,
            'name' => __("products.groups.{$code}.name"),
            'description' => __("products.groups.{$code}.description"),
            'icon' => (string) config("products.groups.{$code}.icon"),
            'parent' => $this->parentOf($code),
        ], array_keys($codes));
    }

    /**
     * Option values of a select field.
     *
     * @param  array{options?: list<int|string>}  $field
     * @return list<string>
     */
    public function options(array $field): array
    {
        return array_values(array_map('strval', (array) ($field['options'] ?? [])));
    }

    public function optionLabel(string $fieldKey, string $option): string
    {
        $key = "products.options.{$fieldKey}.{$option}";

        return __($key) === $key ? $option : __($key);
    }

    /**
     * An answer as staff and the customer read it: the option's label for select fields
     * (the stored value is the option code), the answer itself otherwise.
     */
    public function displayValue(InsuranceProduct $product, string $fieldKey, mixed $value): string
    {
        foreach ($this->fields($product) as $field) {
            if ($field['key'] === $fieldKey && $field['type'] === 'select'
                && in_array((string) $value, $this->options($field), true)) {
                return $this->optionLabel($fieldKey, (string) $value);
            }
        }

        return (string) $value;
    }

    /**
     * Form fields of a request product.
     *
     * @return list<array{key: string, type: string, required: bool, min?: int|float, max?: int|float, options?: list<int|string>}>
     */
    public function fields(InsuranceProduct $product): array
    {
        return array_values((array) config("products.items.{$product->value}.fields", []));
    }

    /**
     * @return list<string>
     */
    public function documentKeys(InsuranceProduct $product): array
    {
        return array_values((array) config("products.items.{$product->value}.documents", []));
    }

    /** The product's card, when that card is defined. */
    private function groupOf(InsuranceProduct $product): ?string
    {
        $group = $product->group();

        return $group !== null && config("products.groups.{$group}") !== null ? $group : null;
    }

    private function parentOf(string $group): ?string
    {
        $parent = config("products.groups.{$group}.parent");

        return is_string($parent) && config("products.groups.{$parent}") !== null ? $parent : null;
    }

    /**
     * The product's card, then the card holding it, up to the one on the home screen.
     *
     * @return list<string>
     */
    private function groupChain(InsuranceProduct $product): array
    {
        $chain = [];

        for ($group = $this->groupOf($product); $group !== null && ! in_array($group, $chain, true); $group = $this->parentOf($group)) {
            $chain[] = $group;
        }

        return $chain;
    }

    public function fieldLabel(string $key): string
    {
        return __("products.fields.{$key}");
    }

    public function documentLabel(string $key): string
    {
        return __("products.documents.{$key}");
    }
}
