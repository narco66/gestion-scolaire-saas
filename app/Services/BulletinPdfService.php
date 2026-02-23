<?php

namespace App\Services;

use App\Models\Bulletin;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BulletinPdfService
{
    public function __construct(
        private readonly BulletinRankingService $rankingService,
        private readonly BulletinSecurityService $securityService,
        private readonly ReportCardService $reportCardService,
    ) {
    }

    /**
     * Build the official ministry-style PDF (main entry point for all exports).
     * Signs the bulletin if not already signed, generates QR code.
     */
    public function buildPdf(Bulletin $bulletin, ?int $generatedById = null)
    {
        return $this->buildMinistrePdf($bulletin, $generatedById);
    }

    /**
     * Build the official ministry-style PDF.
     */
    public function buildMinistrePdf(Bulletin $bulletin, ?int $generatedById = null)
    {
        $bulletin->loadMissing(['eleve.classe', 'period', 'generatedBy']);

        // Ensure bulletin is signed
        if (! $bulletin->hmac_signature || ! $bulletin->bulletin_uid) {
            $this->securityService->sign($bulletin, $generatedById);
            $bulletin->refresh();
        }

        $subjectLines   = $this->reportCardService->computeSubjectLines($bulletin);
        $totals         = $this->reportCardService->computeTotals($subjectLines);
        $generalAverage = $this->reportCardService->computeGeneralAverage($subjectLines) ?? (float) $bulletin->moyenne;
        $ranking        = $this->rankingService->rankForBulletin($bulletin);
        $mention        = $this->reportCardService->determineMention($generalAverage);
        $isFinal        = $this->reportCardService->isFinalTerm($bulletin->period);
        $decision       = $isFinal ? $this->reportCardService->determineFinalDecision($generalAverage) : null;
        $absences       = $this->reportCardService->computeAbsences($bulletin);
        $verifyUrl      = $this->securityService->verificationUrl($bulletin->bulletin_uid);
        $qrCodeBase64   = $this->securityService->generateQrBase64($verifyUrl);

        // Persist decision when final term
        if ($isFinal && $decision && $bulletin->decision !== $decision) {
            $bulletin->forceFill(['decision' => $decision])->saveQuietly();
        }

        return Pdf::loadView('pdf.bulletin_ministere', compact(
            'bulletin',
            'subjectLines',
            'totals',
            'generalAverage',
            'ranking',
            'mention',
            'isFinal',
            'decision',
            'absences',
            'verifyUrl',
            'qrCodeBase64',
        ))->setPaper('a4', 'portrait');
    }

    /**
     * Auto-generate and attach the ministry-style PDF to the bulletin record.
     * Called by event listeners (BulletinSaved).
     */
    public function generateAndAttachPdf(Bulletin $bulletin): void
    {
        try {
            $pdf = $this->buildMinistrePdf($bulletin);
            $relativePath = $this->bulletinPdfRelativePath($bulletin);

            Storage::disk('public')->put($relativePath, $pdf->output());

            $publicPath = 'storage/' . $relativePath;
            if ($bulletin->pdf !== $publicPath) {
                $bulletin->forceFill(['pdf' => $publicPath])->saveQuietly();
            }
        } catch (\Throwable $e) {
            Log::warning('Bulletin PDF auto-generation failed', [
                'bulletin_id' => $bulletin->id,
                'tenant_id'   => $bulletin->tenant_id,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    public function deleteStoredPdfFile(?string $publicPath, ?int $bulletinId = null, ?int $tenantId = null): void
    {
        if (! is_string($publicPath) || $publicPath === '') {
            return;
        }

        if (! str_starts_with($publicPath, 'storage/')) {
            return;
        }

        $relativePath = substr($publicPath, 8);
        if ($relativePath === '' || $relativePath === false) {
            return;
        }

        try {
            Storage::disk('public')->delete($relativePath);
        } catch (\Throwable $e) {
            Log::warning('Bulletin PDF cleanup failed', [
                'bulletin_id' => $bulletinId,
                'tenant_id'   => $tenantId,
                'pdf_path'    => $publicPath,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    public function bulletinPdfRelativePath(Bulletin $bulletin): string
    {
        $tenantId = (int) ($bulletin->tenant_id ?? 0);

        return 'bulletins/' . $tenantId . '/bulletin-' . $bulletin->id . '.pdf';
    }
}
