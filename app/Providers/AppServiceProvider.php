<?php

namespace App\Providers;

use App\Events\Bulletin\BulletinDeleted;
use App\Events\Bulletin\BulletinSaved;
use App\Events\Finance\PaymentPosted;
use App\Listeners\Bulletin\DeleteBulletinPdfFile;
use App\Listeners\Bulletin\GenerateBulletinPdf;
use App\Models\Absence;
use App\Models\Bulletin;
use App\Models\CashMovement;
use App\Models\Cashbox;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facture;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\FinancialPeriod;
use App\Models\BankAccount;
use App\Models\Famille;
use App\Models\InvoiceItem;
use App\Models\LedgerEntry;
use App\Models\Message;
use App\Models\AcademicPeriod;
use App\Models\Paiement;
use App\Models\PaymentReminder;
use App\Models\PreEnrollment;
use App\Models\Receipt;
use App\Models\SalaryAdvance;
use App\Models\SalaryPayment;
use App\Models\SchoolYear;
use App\Models\StudentCredit;
use App\Models\TeacherPayrollProfile;
use App\Models\TimetableVersion;
use App\Models\Utilisateur;
use App\Models\Payroll;
use App\Models\PayrollAdvanceSettlement;
use App\Listeners\Finance\GenerateReceiptForPayment;
use App\Listeners\Finance\WriteLedgerEntriesForPayment;
use App\Observers\AuditableObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Sms\SmsService::class, fn () => new \App\Services\Sms\SmsService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(PaymentPosted::class, GenerateReceiptForPayment::class);
        Event::listen(PaymentPosted::class, WriteLedgerEntriesForPayment::class);
        Event::listen(BulletinSaved::class, GenerateBulletinPdf::class);
        Event::listen(BulletinDeleted::class, DeleteBulletinPdfFile::class);

        Eleve::observe(AuditableObserver::class);
        Famille::observe(AuditableObserver::class);
        Classe::observe(AuditableObserver::class);
        Evaluation::observe(AuditableObserver::class);
        Bulletin::observe(AuditableObserver::class);
        Absence::observe(AuditableObserver::class);
        Facture::observe(AuditableObserver::class);
        Paiement::observe(AuditableObserver::class);
        Message::observe(AuditableObserver::class);
        Utilisateur::observe(AuditableObserver::class);
        SchoolYear::observe(AuditableObserver::class);
        AcademicPeriod::observe(AuditableObserver::class);
        PreEnrollment::observe(AuditableObserver::class);
        FeeCategory::observe(AuditableObserver::class);
        FeeSchedule::observe(AuditableObserver::class);
        FinancialPeriod::observe(AuditableObserver::class);
        Cashbox::observe(AuditableObserver::class);
        BankAccount::observe(AuditableObserver::class);
        CashMovement::observe(AuditableObserver::class);
        PaymentReminder::observe(AuditableObserver::class);
        ExpenseCategory::observe(AuditableObserver::class);
        Expense::observe(AuditableObserver::class);
        TeacherPayrollProfile::observe(AuditableObserver::class);
        SalaryAdvance::observe(AuditableObserver::class);
        Payroll::observe(AuditableObserver::class);
        SalaryPayment::observe(AuditableObserver::class);
        PayrollAdvanceSettlement::observe(AuditableObserver::class);
        InvoiceItem::observe(AuditableObserver::class);
        Receipt::observe(AuditableObserver::class);
        StudentCredit::observe(AuditableObserver::class);
        LedgerEntry::observe(AuditableObserver::class);
        TimetableVersion::observe(AuditableObserver::class);
    }
}
