<?php

namespace App\Services\Finance;

use App\Models\AuditLog;
use App\Models\Payroll;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PayrollPayslipPdfService
{
    public function __construct(private readonly PayrollCalculatorService $calculator)
    {
    }

    public function download(Payroll $payroll, ?User $actor = null): Response
    {
        if ($stored = $this->downloadStoredIfExists($payroll)) {
            $this->auditPdfGeneration($payroll, $actor, 'stored');
            return $stored;
        }

        $payload = $this->buildViewData($payroll);
        $pdf = Pdf::loadView('pdf.payslip_a4', $payload)->setPaper('a4', 'portrait');
        $filename = 'bulletin-paie-'.$payroll->number.'.pdf';

        if ((bool) config('features.payroll_store_pdfs', false)) {
            $binary = $pdf->output();
            $this->storeGeneratedPdf($payroll, $binary, $actor);
            $this->auditPdfGeneration($payroll, $actor, 'template_a4_stored');

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $this->auditPdfGeneration($payroll, $actor, 'template_a4');

        return $pdf->download($filename);
    }

    public function buildViewData(Payroll $payroll): array
    {
        $payroll->loadMissing([
            'enseignant',
            'schoolYear',
            'payments.cashbox',
            'payments.bankAccount',
            'payments.creator',
            'advanceSettlements.advance',
            'creator',
            'validator',
        ]);

        $lines = $this->calculator->computeLines($payroll);
        $integrityWarning = null;
        try {
            $this->calculator->validateTotals($payroll, $lines);
        } catch (RuntimeException $e) {
            $integrityWarning = $e->getMessage();
            Log::warning('Payroll payslip generated with legacy totals inconsistency.', [
                'payroll_id' => $payroll->id,
                'payroll_number' => $payroll->number,
                'tenant_id' => $payroll->tenant_id,
                'warning' => $integrityWarning,
            ]);
        }

        $gross = $this->calculator->computeGross($payroll, $lines);
        $deductions = $this->calculator->computeDeductions($payroll, $lines);
        $net = $this->calculator->computeNet($payroll, $gross, $deductions);

        $teacher = $payroll->enseignant;
        $tenant = $teacher?->tenant;
        $latestPayment = $payroll->payments->sortByDesc('payment_date')->first();
        $paymentSupport = $latestPayment?->cashbox?->name
            ?? (($latestPayment?->bankAccount?->bank_name ?? null) ? trim(($latestPayment->bankAccount->bank_name ?? '').' - '.($latestPayment->bankAccount->account_name ?? '')) : null);

        $verification = $this->buildVerificationSignature(
            $payroll,
            $gross,
            $deductions,
            $net,
            (int) ($teacher?->id ?? 0)
        );

        return [
            'payroll' => $payroll,
            'teacher' => $teacher,
            'tenant' => $tenant,
            'lines' => $lines,
            'totals' => [
                'gross' => $gross,
                'deductions' => $deductions,
                'net' => $net,
                'paid' => (float) $payroll->paid_amount,
                'remaining' => (float) $payroll->remaining_amount,
            ],
            'periodLabel' => sprintf('%02d/%d', (int) $payroll->period_month, (int) $payroll->period_year),
            'periodTitle' => $this->frenchMonthYear((int) $payroll->period_month, (int) $payroll->period_year),
            'paymentContext' => [
                'mode' => $latestPayment?->mode ?: ($payroll->remaining_amount > 0 ? 'Non entierement regle' : 'Non precise'),
                'support' => $paymentSupport,
                'reference' => $latestPayment?->reference,
                'payment_date' => $latestPayment?->payment_date,
            ],
            'payslipCode' => $payroll->number, // compatibilite numerotation existante
            'verificationHash' => $verification['hash'],
            'verificationCode' => $verification['code'],
            'verificationUrl' => $verification['url'],
            'generatedAt' => now(),
            'netInWords' => $this->calculator->numberInWords($net, 'CFA'),
            'legalNotice' => config('app.payslip_legal_notice', 'Document interne - Ne pas diffuser sans autorisation'),
            'integrityWarning' => $integrityWarning,
        ];
    }

    public function getVerificationPayload(Payroll $payroll): array
    {
        $data = $this->buildViewData($payroll);

        return [
            'number' => (string) $payroll->number,
            'code' => (string) ($data['verificationCode'] ?? ''),
            'hash' => (string) ($data['verificationHash'] ?? ''),
            'url' => (string) ($data['verificationUrl'] ?? ''),
            'period_title' => (string) ($data['periodTitle'] ?? ''),
            'totals' => $data['totals'] ?? [],
        ];
    }

    public function verifyCode(Payroll $payroll, string $code): bool
    {
        $expected = strtoupper((string) ($this->getVerificationPayload($payroll)['code'] ?? ''));
        $actual = strtoupper(trim($code));

        return $expected !== '' && hash_equals($expected, $actual);
    }

    private function downloadStoredIfExists(Payroll $payroll): ?Response
    {
        $meta = is_array($payroll->meta) ? $payroll->meta : [];
        $path = (string) ($meta['pdf_path'] ?? '');
        if ($path === '') {
            return null;
        }

        $disk = (string) ($meta['pdf_disk'] ?? 'public');
        if (! in_array($disk, ['public', 'local'], true)) {
            return null;
        }

        try {
            if (! Storage::disk($disk)->exists($path)) {
                return null;
            }

            $content = Storage::disk($disk)->get($path);
            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="bulletin-paie-'.$payroll->number.'.pdf"',
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    private function auditPdfGeneration(Payroll $payroll, ?User $actor, string $source): void
    {
        if (! (bool) config('features.audit_logs', true)) {
            return;
        }

        AuditLog::query()->create([
            'tenant_id' => $payroll->tenant_id,
            'user_id' => $actor?->id,
            'event' => 'pdf_generated',
            'auditable_type' => Payroll::class,
            'auditable_id' => $payroll->id,
            'old_values' => null,
            'new_values' => [
                'document' => 'payslip',
                'template' => 'pdf.payslip_a4',
                'source' => $source,
                'number' => $payroll->number,
                'generated_at' => now()->toDateTimeString(),
            ],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'url' => Request::fullUrl(),
            'method' => Request::method(),
        ]);
    }

    private function storeGeneratedPdf(Payroll $payroll, string $binary, ?User $actor): void
    {
        $disk = 'public';
        $safeNumber = Str::of((string) $payroll->number)->replaceMatches('/[^A-Za-z0-9\-_]/', '_')->toString();
        $path = sprintf(
            'payrolls/payslips/%d/%04d/%02d/%s.pdf',
            (int) $payroll->tenant_id,
            (int) $payroll->period_year,
            (int) $payroll->period_month,
            $safeNumber !== '' ? $safeNumber : ('payroll_'.$payroll->id)
        );

        Storage::disk($disk)->put($path, $binary);

        $meta = is_array($payroll->meta) ? $payroll->meta : [];
        $meta['pdf_path'] = $path;
        $meta['pdf_disk'] = $disk;
        $meta['pdf_checksum'] = hash('sha256', $binary);
        $meta['pdf_verification'] = $this->getVerificationPayload($payroll);
        $meta['pdf_generated_at'] = now()->toDateTimeString();
        if ($actor) {
            $meta['pdf_generated_by_user_id'] = $actor->id;
        }
        $meta['pdf_template'] = 'pdf.payslip_a4';

        $payroll->meta = $meta;
        $payroll->save();
    }

    private function frenchMonthYear(int $month, int $year): string
    {
        $map = [
            1 => 'Janvier', 2 => 'Fevrier', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Aout',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Decembre',
        ];

        return ($map[$month] ?? sprintf('Mois %02d', $month)).' '.$year;
    }

    private function buildVerificationSignature(
        Payroll $payroll,
        float $gross,
        float $deductions,
        float $net,
        int $teacherId
    ): array {
        $checksum = hash('sha256', implode('|', [
            (string) $payroll->id,
            (string) $payroll->number,
            (string) $payroll->period_year,
            (string) $payroll->period_month,
            number_format($gross, 2, '.', ''),
            number_format($deductions, 2, '.', ''),
            number_format($net, 2, '.', ''),
            (string) $teacherId,
        ]));

        $code = strtoupper(substr($checksum, 0, 12));

        return [
            'hash' => $checksum,
            'code' => $code,
            'url' => route('payrolls.verify', [
                'number' => $payroll->number,
                'code' => $code,
            ]),
        ];
    }
}
