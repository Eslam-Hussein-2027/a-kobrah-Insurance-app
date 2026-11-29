<?php

namespace Tests\Feature;

use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Policy\PolicyPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The compulsory motor policy follows the Insurance Supervisory Authority's form. */
class MotorPolicyDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function policy(): Policy
    {
        $customer = User::factory()->withKycDocuments()->create(['phone' => '0911234567', 'national_id' => '119900112233']);
        $vehicle = Vehicle::factory()->for($customer)->create([
            'owner_name' => 'محمد أحمد العميل',
            'owner_address' => 'بنغازي - الفويهات',
            'make' => 'Toyota',
            'model' => 'هايلوكس',
            'plate_no' => '5-123456',
            'horsepower' => 14,
            'seats' => 5,
            'payload_tons' => '3.50',
            'color' => 'white',
            'license_purpose' => 'private',
            'licensing_authority' => 'benghazi',
        ]);

        return Policy::factory()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => PolicyStatus::Active,
            'start_date' => '2026-11-27',
            'end_date' => '2027-11-27',
            'issued_at' => '2026-11-26 12:21:00',
            'premium' => '24.00',
            'pricing_snapshot' => [
                'net_premium' => '13.18',
                'fees' => [
                    ['key' => 'tax', 'amount' => '0.50'],
                    ['key' => 'supervision', 'amount' => '0.07'],
                    ['key' => 'stamp', 'amount' => '0.25'],
                    ['key' => 'issuance', 'amount' => '10.00'],
                ],
                'premium' => '24.00',
            ],
        ]);
    }

    public function test_page_one_has_the_authority_sections_and_the_premium_breakdown(): void
    {
        $html = app(PolicyPdfService::class)->html($this->policy());

        foreach ([
            'وثيقة التأمين الإجباري عن حوادث المركبات الآلية',
            'هذه الوثيقة صادرة وفقاً لأحكام القانون رقم 28 لسنة 1971م',
            'شركة العربية الكبرى',
            '+218911764759',
            'بيانات المؤمن له / المشترك',
            'محمد أحمد العميل',
            'بيانات الوثيقة / العقد',
            '27/11/2026 - 12:00',          // from noon…
            '27/11/2027 - 12:00',          // …to noon a year later
            '26/11/2026 - 12:21',
            'التطبيق الإلكتروني',
            'بيانات المركبة',
            'تويوتا هايلوكس',
            '3.5 طن',
            'مرور بنغازي',
            'بيانات احتساب القسط / الإشتراك',
            '13.18', '0.50', '0.07', '0.25', '10.00', '24.00',
            'قرار وزير الاقتصاد والتجارة رقم 400 لسنة 2026م',
            'ختم وإعتماد الشركة',
            'أي كشط أو تعديل يلغي الوثيقة',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html, $expected);
        }
    }

    public function test_page_two_lists_the_general_terms(): void
    {
        $html = app(PolicyPdfService::class)->html($this->policy());

        $this->assertStringContainsString('<pagebreak />', $html);
        $this->assertStringContainsString('الشروط العامة لوثيقة (عقد) التأمين', $html);
        $this->assertStringContainsString('هـ. إذا ثبت أن الوفاة أو الإصابة البدنية', $html);
        $this->assertSame(11, substr_count($html, '<li>'));
    }

    public function test_the_pdf_is_two_a4_pages(): void
    {
        $pdf = app(PolicyPdfService::class)->render($this->policy());

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
    }
}
