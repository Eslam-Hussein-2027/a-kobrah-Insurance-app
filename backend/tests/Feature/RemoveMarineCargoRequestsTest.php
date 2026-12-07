<?php

namespace Tests\Feature;

use App\Models\InsuranceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemoveMarineCargoRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_marine_cargo_requests_and_their_files_are_deleted(): void
    {
        $disk = Storage::fake((string) config('insurance.uploads.disk'));
        $customer = $this->customer();

        $marine = DB::table('insurance_requests')->insertGetId([
            'request_no' => 'REQ-2026-000001',
            'user_id' => $customer->id,
            'product' => 'marine_cargo',
            'kind' => 'quote',
            'status' => 'SUBMITTED',
            'details' => json_encode(['cargo_type' => 'مواد غذائية']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $disk->put("requests/{$marine}/invoice.pdf", 'pdf');
        DB::table('insurance_request_documents')->insert([
            'insurance_request_id' => $marine,
            'document_key' => 'commercial_invoice',
            'path' => "requests/{$marine}/invoice.pdf",
            'original_name' => 'invoice.pdf',
            'mime_type' => 'application/pdf',
            'size' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kept = InsuranceRequest::factory()->for($customer)->create();
        $disk->put("requests/{$kept->id}/license.pdf", 'pdf');
        $kept->documents()->create([
            'document_key' => 'practice_license',
            'path' => "requests/{$kept->id}/license.pdf",
            'original_name' => 'license.pdf',
            'mime_type' => 'application/pdf',
            'size' => 3,
        ]);

        (require database_path('migrations/2026_12_07_000100_remove_marine_cargo_requests.php'))->up();

        $this->assertSame([$kept->id], InsuranceRequest::query()->pluck('id')->all());
        $this->assertDatabaseMissing('insurance_request_documents', ['insurance_request_id' => $marine]);
        $this->assertDatabaseCount('insurance_request_documents', 1);
        $disk->assertMissing("requests/{$marine}/invoice.pdf");
        $disk->assertExists("requests/{$kept->id}/license.pdf");
    }
}
