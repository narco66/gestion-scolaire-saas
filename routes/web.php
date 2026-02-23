<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\FamilleController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\EleveController;
use App\Http\Controllers\EnseignantController;
use App\Http\Controllers\SalleController;
use App\Http\Controllers\EmploiDuTempsController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\BulletinController;
use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\FeeCategoryController;
use App\Http\Controllers\FeeScheduleController;
use App\Http\Controllers\FinanceDashboardController;
use App\Http\Controllers\FinanceInvoiceGenerationController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RessourceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminEmailController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ProgrammeController;
use App\Http\Controllers\RoleController; 
use App\Http\Controllers\MatiereController; 
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\AcademicPeriodController;
use App\Http\Controllers\PreEnrollmentController;
use App\Http\Controllers\CashboxController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CashMovementController;
use App\Http\Controllers\PaymentReminderController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SalaryAdvanceController;
use App\Http\Controllers\TeacherPayrollProfileController;
use App\Http\Controllers\FinancialPeriodController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableEntryController;
use App\Http\Controllers\TimetableGridController;
use App\Http\Controllers\TimetableExceptionController;
use App\Http\Controllers\TimetableReplacementController;
use App\Http\Controllers\TimetableCalendarController;
use App\Http\Controllers\VerifyPayrollPayslipController;



// Accueil public
Route::get('/', fn() => view('welcome'))->name('accueil');
Route::get('recus/verification/{code}', [ReceiptController::class, 'verify'])->name('recus.verify');

// Vérification publique des bulletins (sans authentification)
Route::get('verify/bulletin/{uid}', \App\Http\Controllers\VerifyBulletinController::class)->name('bulletins.verify');
Route::get('verify/payroll/{number}/{code}', VerifyPayrollPayslipController::class)
    ->where([
        'number' => '[A-Za-z0-9\-_]+',
        'code' => '[A-Za-z0-9]+',
    ])
    ->name('payrolls.verify');

// Auth Laravel Breeze/Jetstream
require __DIR__.'/auth.php';

// Groupe authentifié
Route::middleware(['auth'])->group(function () {

    // Dashboard principal
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    Route::get('/dashboard/analytics', [DashboardController::class, 'analytics'])->name('dashboard.analytics');

    // Utilisateurs (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('utilisateurs', UtilisateurController::class)->parameters(['utilisateurs' => 'utilisateur']);
        Route::post('utilisateurs/{utilisateur}/toggle', [UtilisateurController::class, 'toggle'])->name('utilisateurs.toggle');
        Route::get('utilisateurs/{utilisateur}/roles', [UtilisateurController::class, 'roles'])->name('utilisateurs.roles');
        Route::put('utilisateurs/{utilisateur}/roles', [UtilisateurController::class, 'rolesUpdate'])->name('utilisateurs.roles.update');
    });

    // Gestion des rôles et permissions (admin)
    Route::middleware('role:admin')->group(function () {
        Route::resource('roles', RoleController::class)->parameters(['roles' => 'role']);
    });

    Route::middleware('role_or_permission:admin|direction|audit-logs.view')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // Modules métiers (CRUD)
    Route::resource('familles', FamilleController::class)->parameters(['familles' => 'famille']);
    Route::resource('classes', ClasseController::class)->parameters(['classes' => 'classe']);
    Route::resource('eleves', EleveController::class)->parameters(['eleves' => 'eleve']);
    Route::resource('enseignants', EnseignantController::class)->parameters(['enseignants' => 'enseignant']);
    Route::resource('salles', SalleController::class)->parameters(['salles' => 'salle']);
    Route::resource('emplois-du-temps', EmploiDuTempsController::class)->parameters(['emplois-du-temps' => 'emploi']);
    Route::middleware('role_or_permission:admin|direction|secretaire|enseignant|emplois.view')->group(function () {
        Route::get('timetables/calendar', [TimetableCalendarController::class, 'index'])->name('timetables.calendar');
        Route::get('api/timetables/events', [TimetableCalendarController::class, 'events'])->name('api.timetables.events');
        Route::post('api/timetables/free-slot-suggestions', [TimetableCalendarController::class, 'freeSlotSuggestions'])->name('api.timetables.free-slot-suggestions');
        Route::get('timetables/calendar/export/pdf', [TimetableCalendarController::class, 'exportPdf'])->name('timetables.calendar.export-pdf');
        Route::get('timetables', [TimetableController::class, 'index'])->name('timetables.index');
        Route::get('timetables/{timetable}', [TimetableController::class, 'show'])->name('timetables.show');
        Route::get('timetables/{timetable}/versions/compare', [TimetableController::class, 'compareVersions'])->name('timetables.versions.compare');
        Route::get('timetable-exceptions', [TimetableExceptionController::class, 'index'])->name('timetable-exceptions.index');
        Route::get('timetable-replacements', [TimetableReplacementController::class, 'index'])->name('timetable-replacements.index');
        Route::get('timetable-grids/classes', [TimetableGridController::class, 'byClasse'])->name('timetable-grids.classes');
        Route::get('timetable-grids/salles', [TimetableGridController::class, 'bySalle'])->name('timetable-grids.salles');
        Route::get('timetable-grids/enseignants', [TimetableGridController::class, 'byEnseignant'])->name('timetable-grids.enseignants');
        Route::get('timetable-daily/classes', [TimetableGridController::class, 'byClasseDaily'])->name('timetable-daily.classes');
        Route::get('timetable-daily/salles', [TimetableGridController::class, 'bySalleDaily'])->name('timetable-daily.salles');
        Route::get('timetable-daily/enseignants', [TimetableGridController::class, 'byEnseignantDaily'])->name('timetable-daily.enseignants');
        Route::get('timetable-free-slots/enseignants', [TimetableGridController::class, 'freeSlotsTeacher'])->name('timetable-free-slots.enseignants');
        Route::get('timetable-free-slots/salles', [TimetableGridController::class, 'freeSlotsRoom'])->name('timetable-free-slots.salles');
        Route::get('timetable-exports/weekly/{scope}/{format}', [TimetableGridController::class, 'exportWeekly'])->name('timetable-exports.weekly');
        Route::get('timetable-exports/daily/{scope}/{format}', [TimetableGridController::class, 'exportDaily'])->name('timetable-exports.daily');
    });
    Route::middleware('role_or_permission:admin|direction|secretaire|emplois.create')->group(function () {
        Route::get('timetables/create', [TimetableController::class, 'create'])->name('timetables.create');
        Route::post('timetables', [TimetableController::class, 'store'])->name('timetables.store');
        Route::post('timetables/{timetable}/clone-draft', [TimetableController::class, 'cloneDraft'])->name('timetables.clone-draft');
        Route::post('timetables/{timetable}/entries', [TimetableEntryController::class, 'store'])->name('timetable-entries.store');
        Route::get('timetable-exceptions/create', [TimetableExceptionController::class, 'create'])->name('timetable-exceptions.create');
        Route::post('timetable-exceptions', [TimetableExceptionController::class, 'store'])->name('timetable-exceptions.store');
        Route::get('timetable-replacements/create', [TimetableReplacementController::class, 'create'])->name('timetable-replacements.create');
        Route::post('timetable-replacements', [TimetableReplacementController::class, 'store'])->name('timetable-replacements.store');
    });
    Route::middleware('role_or_permission:admin|direction|secretaire|emplois.update')->group(function () {
        Route::put('timetable-entries/{timetableEntry}', [TimetableEntryController::class, 'update'])->name('timetable-entries.update');
        Route::delete('timetable-entries/{timetableEntry}', [TimetableEntryController::class, 'destroy'])->name('timetable-entries.destroy');
        Route::post('timetables/{timetable}/publish', [TimetableController::class, 'publish'])->name('timetables.publish');
        Route::get('timetable-exceptions/{timetableException}/edit', [TimetableExceptionController::class, 'edit'])->name('timetable-exceptions.edit');
        Route::put('timetable-exceptions/{timetableException}', [TimetableExceptionController::class, 'update'])->name('timetable-exceptions.update');
        Route::post('timetable-exceptions/{timetableException}/cancel', [TimetableExceptionController::class, 'cancel'])->name('timetable-exceptions.cancel');
        Route::get('timetable-replacements/{timetableReplacement}/edit', [TimetableReplacementController::class, 'edit'])->name('timetable-replacements.edit');
        Route::put('timetable-replacements/{timetableReplacement}', [TimetableReplacementController::class, 'update'])->name('timetable-replacements.update');
        Route::post('timetable-replacements/{timetableReplacement}/cancel', [TimetableReplacementController::class, 'cancel'])->name('timetable-replacements.cancel');
    });
    Route::resource('evaluations', EvaluationController::class)->parameters(['evaluations' => 'evaluation']);
    Route::resource('bulletins', BulletinController::class)->parameters(['bulletins' => 'bulletin']);
    Route::get('bulletins-classement', [BulletinController::class, 'ranking'])->name('bulletins.ranking');
    Route::get('bulletins/{bulletin}/imprimer', [BulletinController::class, 'imprimer'])->name('bulletins.imprimer');
    Route::get('bulletins/{bulletin}/export-pdf', [BulletinController::class, 'exportPdf'])->name('bulletins.exportPdf');
    Route::get('bulletins/{bulletin}/export-pdf-ministere', [BulletinController::class, 'exportPdfMinistere'])->name('bulletins.exportPdfMinistere');
    Route::resource('absences', AbsenceController::class)->parameters(['absences' => 'absence']);
    Route::resource('factures', FactureController::class)->parameters(['factures' => 'facture']);
    Route::get('factures/{facture}/imprimer', [FactureController::class, 'imprimer'])->name('factures.imprimer');
    Route::get('factures/export/{format}', [FactureController::class, 'export'])->name('factures.export');
    Route::resource('paiements', PaiementController::class)->parameters(['paiements' => 'paiement']);
    Route::get('paiements/export/{format}', [PaiementController::class, 'export'])->name('paiements.export');
    Route::post('paiements/{paiement}/cancel', [PaiementController::class, 'cancel'])->name('paiements.cancel');
    Route::resource('recus', ReceiptController::class)->parameters(['recus' => 'receipt'])->only(['index', 'show']);
    Route::get('recus/{receipt}/imprimer', [ReceiptController::class, 'imprimer'])->name('recus.imprimer');
    Route::resource('messages', MessageController::class)->parameters(['messages' => 'message']);
    Route::post('messages/{message}/lu', [MessageController::class, 'marquerLu'])->name('messages.lu');
    Route::resource('ressources', RessourceController::class)->parameters(['ressources' => 'ressource']);
    Route::resource('programmes', ProgrammeController::class)->parameters(['programmes' => 'programme']);

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Import/export élèves
    Route::get('eleves/export/{format}', [EleveController::class, 'export'])->name('eleves.export');
    Route::post('eleves/import', [EleveController::class, 'import'])->name('eleves.import');

    // Profil utilisateur connecté
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('profil/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update.legacy');
    
    Route::get('profil/mfa', [ProfileController::class, 'mfa'])->name('profile.mfa');
    Route::post('profil/mfa/enable', [ProfileController::class, 'enableMfa'])->name('profile.mfa.enable');
    Route::post('profil/mfa/disable', [ProfileController::class, 'disableMfa'])->name('profile.mfa.disable');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    //Gestion des matieres
    Route::resource('matieres', MatiereController::class)->parameters(['matieres' => 'matiere']);
    Route::get('matieres-export-excel', [MatiereController::class, 'exportExcel'])->name('matieres.exportExcel');
    Route::get('matieres-export-pdf', [MatiereController::class, 'exportPdf'])->name('matieres.exportPdf');

    // Parametrage academique
    Route::middleware('role:admin|direction')->group(function () {
        Route::resource('school-years', SchoolYearController::class)->parameters(['school-years' => 'schoolYear'])->except('show');
        Route::resource('academic-periods', AcademicPeriodController::class)->parameters(['academic-periods' => 'academicPeriod'])->except('show');
    });

    // Parametrage financier (phase 1)
    Route::middleware('role_or_permission:admin|direction|comptable|fees.view')->group(function () {
        Route::resource('fee-categories', FeeCategoryController::class)
            ->parameters(['fee-categories' => 'feeCategory']);
        Route::resource('fee-schedules', FeeScheduleController::class)
            ->parameters(['fee-schedules' => 'feeSchedule']);
    });

    // Dashboard financier (classes / eleves)
    Route::middleware('role_or_permission:admin|direction|comptable|secretaire|paiements.view')->group(function () {
        Route::get('finance/classes', [FinanceDashboardController::class, 'classes'])->name('finance.classes');
        Route::get('finance/classes/{classe}', [FinanceDashboardController::class, 'classe'])->name('finance.classes.show');
        Route::get('finance/eleves/{eleve}', [FinanceDashboardController::class, 'eleve'])->name('finance.eleves.show');
        Route::get('finance/eleves/{eleve}/export-pdf', [FinanceDashboardController::class, 'exportElevePdf'])->name('finance.eleves.export-pdf');
    });

    Route::middleware('role_or_permission:admin|direction|comptable|factures.create')->group(function () {
        Route::get('finance/factures/generation', [FinanceInvoiceGenerationController::class, 'create'])->name('finance.invoices.generate.create');
        Route::post('finance/factures/generation', [FinanceInvoiceGenerationController::class, 'store'])->name('finance.invoices.generate.store');
    });

    Route::middleware('role_or_permission:admin|direction|comptable')->group(function () {
        Route::resource('cashboxes', CashboxController::class)->parameters(['cashboxes' => 'cashbox'])->except(['show', 'destroy']);
        Route::resource('bank-accounts', BankAccountController::class)->parameters(['bank-accounts' => 'bankAccount'])->except(['show', 'destroy']);
        Route::get('cash-movements', [CashMovementController::class, 'index'])->name('cash-movements.index');
        Route::resource('expense-categories', ExpenseCategoryController::class)->parameters(['expense-categories' => 'expenseCategory'])->except(['show', 'destroy']);
        Route::resource('expenses', ExpenseController::class)->parameters(['expenses' => 'expense'])->only(['index', 'create', 'store', 'show']);
        Route::post('expenses/{expense}/cancel', [ExpenseController::class, 'cancel'])->name('expenses.cancel');
        Route::resource('teacher-payroll-profiles', TeacherPayrollProfileController::class)->parameters(['teacher-payroll-profiles' => 'teacherPayrollProfile'])->except(['show', 'destroy']);
        Route::resource('salary-advances', SalaryAdvanceController::class)->parameters(['salary-advances' => 'salaryAdvance'])->only(['index', 'create', 'store']);
        Route::resource('payrolls', PayrollController::class)->parameters(['payrolls' => 'payroll'])->only(['index', 'create', 'store', 'show']);
        Route::post('payrolls/{payroll}/pay', [PayrollController::class, 'pay'])->name('payrolls.pay');
        Route::get('payrolls/{payroll}/print', [PayrollController::class, 'print'])->name('payrolls.print');

        // Périodes financières (verrouillage d'écritures)
        Route::resource('financial-periods', FinancialPeriodController::class)
            ->parameters(['financial-periods' => 'financialPeriod'])
            ->only(['index', 'create', 'store', 'show']);
        Route::post('financial-periods/{financialPeriod}/close', [FinancialPeriodController::class, 'close'])
            ->name('financial-periods.close');
        Route::post('financial-periods/{financialPeriod}/reopen', [FinancialPeriodController::class, 'reopen'])
            ->name('financial-periods.reopen');
    });

    Route::middleware('role_or_permission:admin|direction|comptable|secretaire|paiements.view')->group(function () {
        Route::get('payment-reminders', [PaymentReminderController::class, 'index'])->name('payment-reminders.index');
        Route::get('payment-reminders/{eleve}', [PaymentReminderController::class, 'show'])->name('payment-reminders.show');
        Route::post('payment-reminders/{eleve}', [PaymentReminderController::class, 'store'])->name('payment-reminders.store');
    });

    // Admissions & inscriptions
    Route::middleware('role:admin|direction|secretaire')->group(function () {
        Route::resource('pre-enrollments', PreEnrollmentController::class)->parameters(['pre-enrollments' => 'preEnrollment'])->except('show');
        Route::post('pre-enrollments/{preEnrollment}/approve', [PreEnrollmentController::class, 'approve'])->name('pre-enrollments.approve');
        Route::post('pre-enrollments/{preEnrollment}/reject', [PreEnrollmentController::class, 'reject'])->name('pre-enrollments.reject');
        Route::post('pre-enrollments/{preEnrollment}/enroll', [PreEnrollmentController::class, 'enroll'])->name('pre-enrollments.enroll');
    });
       
 // Gestion du mot de passe
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.editPassword');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.updatePassword');

    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Alias legacy vers la route canonique d'impression bulletin
    Route::get('/bulletins/{bulletin}/print', function (\App\Models\Bulletin $bulletin) {
        return redirect()->route('bulletins.imprimer', $bulletin);
    })->name('bulletins.print');

    // Pour impression/téléchargement batch au niveau classe
    Route::get('/classes/{classe}/bulletins/print-all', [ClasseController::class, 'printAllBulletins'])->name('classes.bulletins.printAll');
    Route::get('/classes/{classe}/bulletins/download-all', [ClasseController::class, 'downloadAllBulletins'])->name('classes.bulletins.downloadAll');



    // Notifications/email admin (envoi de mails ciblés)
    Route::get('admin/email', [AdminEmailController::class, 'form'])->name('admin.email.form');
    Route::post('admin/email', [AdminEmailController::class, 'send'])->name('admin.email.send');

    Route::get('paiements/dashboard', [PaiementController::class, 'dashboardPaiements'])
    ->name('paiements.dashboard');

    Route::get('familles/export', [FamilleController::class, 'export'])->name('familles.export');
});
