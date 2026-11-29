<?php

namespace App\Services\Policy;

use App\Models\Policy;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Mccarlosen\LaravelMpdf\Facades\LaravelMpdf;

/**
 * Renders the printable A4 policy document (Arabic, RTL, black & white) with mPDF
 * and stores it on a private disk.
 */
class PolicyPdfService
{
    public function __construct(private readonly PolicyVerificationService $verifier) {}

    public function render(Policy $policy): string
    {
        $pdf = LaravelMpdf::loadView($this->view($policy), $this->viewData($policy), [], [
            'title' => $policy->policy_no,
            'subject' => $policy->isTravel() ? __('pdf.travel_title') : __('pdf.title'),
        ]);

        return $pdf->output();
    }

    /** The document's HTML before it becomes a PDF (used by tests to check its content). */
    public function html(Policy $policy): string
    {
        return view($this->view($policy), $this->viewData($policy))->render();
    }

    /** Compulsory motor policies follow the Insurance Supervisory Authority's format (pdf.policy). */
    private function view(Policy $policy): string
    {
        return $policy->isTravel() ? 'pdf.travel-policy' : 'pdf.policy';
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(Policy $policy): array
    {
        $policy->loadMissing(['user', 'vehicle', 'coverageType', 'travellers']);

        return [
            'policy' => $policy,
            'vehicle' => $policy->vehicle,
            'travellers' => $policy->travellers,
            'customer' => $policy->user,
            'coverage' => $policy->coverageType,
            'company' => config('insurance.company'),
            'currency_label' => config('insurance.currency_label'),
            'logo' => $this->existingPath(config('insurance.company.logo_path')),
            'stamp' => $this->existingPath(config('insurance.company.stamp_path')),
            'authorityLogo' => $this->existingPath(config('insurance.authority.logo_path')),
            'issuingCenter' => config('insurance.policy.issuing_center'),
            'preparedBy' => config('insurance.policy.prepared_by'),
            'verificationUrl' => $this->verifier->url($policy),
        ];
    }

    /**
     * Generate (or regenerate) the PDF and persist its path on the policy.
     */
    public function generate(Policy $policy): string
    {
        $path = sprintf(
            '%s/%s/%s.pdf',
            config('insurance.policy.pdf_directory'),
            $policy->issued_at?->format('Y') ?? now()->format('Y'),
            $policy->policy_no,
        );

        $this->disk()->put($path, $this->render($policy));
        $policy->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    /**
     * Return the stored PDF path, generating it synchronously if the queued job hasn't run yet.
     */
    public function ensure(Policy $policy): string
    {
        if ($policy->pdf_path !== null && $this->disk()->exists($policy->pdf_path)) {
            return $policy->pdf_path;
        }

        return $this->generate($policy);
    }

    public function disk(): Filesystem
    {
        return Storage::disk((string) config('insurance.policy.pdf_disk'));
    }

    private function existingPath(?string $path): ?string
    {
        return $path !== null && is_file($path) ? $path : null;
    }
}
