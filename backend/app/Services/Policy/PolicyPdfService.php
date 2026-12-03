<?php

namespace App\Services\Policy;

use App\Exceptions\BusinessRuleException;
use App\Models\Policy;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\RegulatorErrors;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use App\Services\Travel\EuroAssist\EuroAssistException;
use App\Services\Travel\TravelPricing;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Mccarlosen\LaravelMpdf\Facades\LaravelMpdf;

/**
 * Renders the printable A4 policy document (Arabic, RTL, black & white) with mPDF
 * and stores it on a private disk. Policies issued by the Insurance Supervisory Authority use the
 * authority's own PDF (official number and QR) instead, downloaded and kept on the same disk; travel
 * policies published at Euro Assist use Euro Assist's certificate.
 */
class PolicyPdfService
{
    public function __construct(
        private readonly PolicyVerificationService $verifier,
        private readonly LisaClient $regulator,
        private readonly EuroAssistClient $euroAssist,
    ) {}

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

        if ($policy->isIssuedByRegulator()) {
            return $this->storeOfficial($policy, null);
        }

        if ($policy->isIssuedByEuroAssist()) {
            return $this->storeEuroAssist($policy);
        }

        $this->disk()->put($path, $this->render($policy));
        $policy->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    /**
     * Return the stored PDF path, generating it synchronously if the queued job hasn't run yet.
     * For policies issued by the authority, its PDF is fetched again (reprint) when missing.
     */
    public function ensure(Policy $policy): string
    {
        if ($policy->pdf_path !== null && $this->disk()->exists($policy->pdf_path)) {
            return $policy->pdf_path;
        }

        if ($policy->isIssuedByRegulator()) {
            try {
                return $this->storeOfficial($policy, null);
            } catch (LisaException $exception) {
                throw RegulatorErrors::forCustomer($exception);
            }
        }

        if ($policy->isIssuedByEuroAssist()) {
            try {
                return $this->storeEuroAssist($policy);
            } catch (EuroAssistException $exception) {
                throw TravelPricing::forCustomer($exception, ['policy_id' => $policy->id]);
            }
        }

        return $this->generate($policy);
    }

    /**
     * Save the authority's PDF for an issued policy: from the link it just returned, or a fresh one
     * (GET /policies/{code}/reprint; earlier links may stop working).
     *
     * @throws LisaException
     */
    public function storeOfficial(Policy $policy, ?string $pdfUrl): string
    {
        if (! $policy->isIssuedByRegulator()) {
            throw new BusinessRuleException(__('messages.regulator.not_linked'));
        }

        $pdfUrl ??= $this->regulator->reprint((string) $policy->regulator_policy_id)->pdfUrl
            ?? throw LisaException::invalidResponse('reprint without pdfUrl');

        $path = sprintf(
            '%s/%s/%s.pdf',
            config('insurance.policy.pdf_directory'),
            $policy->issued_at?->format('Y') ?? now()->format('Y'),
            $policy->regulator_policy_no,
        );

        $this->disk()->put($path, $this->regulator->downloadPdf($pdfUrl));
        $policy->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    /**
     * Save Euro Assist's certificate for a travel policy published there.
     *
     * @throws EuroAssistException
     */
    public function storeEuroAssist(Policy $policy): string
    {
        if (! $policy->isIssuedByEuroAssist() || $policy->euroassist_policy_id === null) {
            throw new BusinessRuleException(__('messages.euroassist.not_linked'));
        }

        $path = sprintf(
            '%s/%s/%s-euroassist.pdf',
            config('insurance.policy.pdf_directory'),
            $policy->issued_at?->format('Y') ?? now()->format('Y'),
            $policy->policy_no,
        );

        $this->disk()->put($path, $this->euroAssist->pdf($policy->euroassist_policy_id));
        $policy->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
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
