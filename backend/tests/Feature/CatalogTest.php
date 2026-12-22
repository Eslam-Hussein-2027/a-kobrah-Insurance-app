<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_offered_products_are_listed_in_order_with_issuance_mode(): void
    {
        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.code', 'motor')
            ->assertJsonPath('data.0.name', 'التأمين الإجباري')
            ->assertJsonPath('data.0.issuance', 'instant')
            ->assertJsonPath('data.0.fields', [])
            ->assertJsonPath('data.1.code', 'unified_motor')
            ->assertJsonPath('data.1.name', 'المركبات الموحدة')
            ->assertJsonPath('data.1.title', 'وثيقة تأمين المركبات الآلية الموحدة')
            ->assertJsonPath('data.1.issuance', 'instant')
            ->assertJsonPath('data.1.icon', 'car')
            ->assertJsonPath('data.2.code', 'travel')
            ->assertJsonPath('data.2.issuance', 'instant')
            ->assertJsonPath('data.2.group', null)
            ->assertJsonPath('data.3.code', 'vitality')
            ->assertJsonPath('data.3.issuance', 'request')
            ->assertJsonPath('data.3.group', 'health')
            ->assertJsonPath('data.4.code', 'medical_liability')
            ->assertJsonPath('data.4.group', 'medical')
            ->assertJsonPath('data.5.code', 'medical_liability_group')
            ->assertJsonPath('data.5.name', 'المسؤولية الطبية - جماعي')
            ->assertJsonPath('data.5.group', 'medical');
    }

    public function test_health_products_sit_in_cards(): void
    {
        $this->getJson('/api/v1/product-groups')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'health')
            ->assertJsonPath('data.0.name', 'التأمين الصحي')
            ->assertJsonPath('data.0.icon', 'health')
            ->assertJsonPath('data.0.parent', null)
            ->assertJsonPath('data.1.code', 'medical')
            ->assertJsonPath('data.1.name', 'المسؤولية الطبية')
            ->assertJsonPath('data.1.parent', 'health');
    }

    public function test_a_card_shows_only_while_one_of_its_products_is_offered(): void
    {
        config(['products.offered' => ['motor', 'vitality']]);

        $this->getJson('/api/v1/product-groups')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'health');

        config(['products.offered' => ['motor', 'travel']]);

        $this->getJson('/api/v1/product-groups')->assertJsonCount(0, 'data');
    }

    public function test_choice_fields_list_their_options(): void
    {
        $products = collect($this->getJson('/api/v1/products')->json('data'))->keyBy('code');

        $specialty = $products['medical_liability']['fields'][0];
        $this->assertSame('select', $specialty['type']);
        $this->assertContains(['value' => 'general_surgery', 'label' => 'جراحة عامة'], $specialty['options']);
        $this->assertContains(['value' => 'pulmonology', 'label' => 'صدرية'], $specialty['options']);
        $this->assertContains(['value' => 'pharmacist', 'label' => 'صيدلي'], $specialty['options']);

        $years = collect($products['medical_liability_group']['fields'])->firstWhere('key', 'coverage_years');
        $this->assertSame([
            ['value' => '1', 'label' => 'سنة واحدة'],
            ['value' => '2', 'label' => 'سنتان'],
            ['value' => '3', 'label' => 'ثلاث سنوات'],
        ], $years['options']);

        // Other fields carry no options.
        $this->assertArrayNotHasKey('options', $products['medical_liability']['fields'][1]);
    }

    public function test_a_request_product_lists_its_form_fields_and_documents(): void
    {
        config(['products.offered' => ['motor', 'foreign_workers']]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.1.code', 'foreign_workers')
            ->assertJsonPath('data.1.issuance', 'request')
            ->assertJsonPath('data.1.fields.0.key', 'workers_count')
            ->assertJsonPath('data.1.fields.0.label', 'عدد العمال')
            ->assertJsonPath('data.1.fields.0.required', true)
            ->assertJsonPath('data.1.documents.1.key', 'employer_documents');
    }

    public function test_marine_cargo_is_no_longer_a_product(): void
    {
        $this->actingAsUser($this->customer())
            ->postJson('/api/v1/requests', ['product' => 'marine_cargo', 'kind' => 'quote'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product');
    }

    public function test_switched_off_products_are_refused(): void
    {
        config(['products.offered' => ['motor']]);
        $customer = $this->customer();

        $this->actingAsUser($customer)->getJson('/api/v1/travel/options')->assertNotFound();
        $this->getJson('/api/v1/persons')->assertNotFound();
        $this->postJson('/api/v1/requests', ['product' => 'orange_card', 'kind' => 'quote'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product');

        $this->actingAsUser($this->admin())
            ->getJson('/api/v1/admin/pricing')
            ->assertOk()
            ->assertJsonMissingPath('data.travel_rates');
    }

    public function test_a_product_comes_back_when_it_is_offered_again(): void
    {
        config(['products.offered' => ['motor']]);
        $this->actingAsUser($this->customer())->getJson('/api/v1/travel/options')->assertNotFound();

        config(['products.offered' => ['motor', 'travel']]);

        $this->getJson('/api/v1/products')->assertJsonPath('data.1.code', 'travel');
        $this->actingAsUser($this->customer())->getJson('/api/v1/travel/options')->assertOk();
    }

    public function test_products_follow_the_app_language(): void
    {
        config(['products.offered' => ['motor', 'travel', 'orange_card']]);

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/products')
            ->assertJsonPath('data.2.name', 'Orange Card')
            ->assertJsonPath('data.2.fields.1.label', 'Destination country');
    }

    public function test_company_information_includes_branches_and_texts(): void
    {
        $this->getJson('/api/v1/company')
            ->assertOk()
            ->assertJsonPath('data.name', 'العربية الكبرى للتأمين المساهمة')
            ->assertJsonPath('data.phone', '0925441206')
            ->assertJsonPath('data.branches.0.city', 'بنغازي')
            ->assertJsonPath('data.branches.0.is_head_office', true)
            ->assertJsonStructure(['data' => ['about', 'privacy', 'website']]);
    }
}
