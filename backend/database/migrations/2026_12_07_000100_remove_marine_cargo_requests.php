<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Marine cargo insurance is no longer a product: its requests go, with their attached files.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('insurance_requests')->where('product', 'marine_cargo')->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $disk = Storage::disk((string) config('insurance.uploads.disk'));

        foreach ($ids->chunk(500) as $chunk) {
            $disk->delete(DB::table('insurance_request_documents')->whereIn('insurance_request_id', $chunk)->pluck('path')->all());

            foreach ($chunk as $id) {
                $disk->deleteDirectory("requests/{$id}");
            }

            DB::table('insurance_request_documents')->whereIn('insurance_request_id', $chunk)->delete();
            DB::table('insurance_requests')->whereIn('id', $chunk)->delete();
        }
    }

    /** Deleted requests and files cannot be brought back. */
    public function down(): void {}
};
