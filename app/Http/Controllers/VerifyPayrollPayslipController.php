<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Services\Finance\PayrollPayslipPdfService;

class VerifyPayrollPayslipController extends Controller
{
    public function __invoke(string $number, string $code, PayrollPayslipPdfService $pdfService)
    {
        $payroll = Payroll::query()
            ->where('number', $number)
            ->with(['enseignant', 'schoolYear'])
            ->first();

        if (! $payroll) {
            return view('finance.payrolls.verify', [
                'found' => false,
                'valid' => false,
                'payroll' => null,
                'number' => $number,
                'code' => strtoupper($code),
                'verification' => null,
            ]);
        }

        $verification = $pdfService->getVerificationPayload($payroll);
        $valid = $pdfService->verifyCode($payroll, $code);

        return view('finance.payrolls.verify', [
            'found' => true,
            'valid' => $valid,
            'payroll' => $payroll,
            'number' => $number,
            'code' => strtoupper($code),
            'verification' => $verification,
        ]);
    }
}

