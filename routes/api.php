<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DashboardController as ApiDashboardController;
use App\Http\Controllers\Api\UtilisateurController as ApiUtilisateurController;
use App\Http\Controllers\Api\FamilleController as ApiFamilleController;
use App\Http\Controllers\Api\ClasseController as ApiClasseController;
use App\Http\Controllers\Api\EleveController as ApiEleveController;
use App\Http\Controllers\Api\EnseignantController as ApiEnseignantController;
use App\Http\Controllers\Api\SalleController as ApiSalleController;
use App\Http\Controllers\Api\EmploiDuTempsController as ApiEmploiDuTempsController;
use App\Http\Controllers\Api\EvaluationController as ApiEvaluationController;
use App\Http\Controllers\Api\BulletinController as ApiBulletinController;
use App\Http\Controllers\Api\AbsenceController as ApiAbsenceController;
use App\Http\Controllers\Api\FactureController as ApiFactureController;
use App\Http\Controllers\Api\PaiementController as ApiPaiementController;
use App\Http\Controllers\Api\MessageController as ApiMessageController;
use App\Http\Controllers\Api\NotificationController as ApiNotificationController;
use App\Http\Controllers\Api\RessourceController as ApiRessourceController;
use App\Http\Controllers\Api\ProfileController as ApiProfileController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FinanceController as ApiFinanceController;

// Authentification API
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// API protégée par Sanctum
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('dashboard/summary', [ApiDashboardController::class, 'summary']);

    Route::apiResource('utilisateurs', ApiUtilisateurController::class)->parameters(['utilisateurs' => 'utilisateur']);
    Route::apiResource('familles', ApiFamilleController::class)->parameters(['familles' => 'famille']);
    Route::apiResource('classes', ApiClasseController::class)->parameters(['classes' => 'classe']);
    Route::apiResource('eleves', ApiEleveController::class)->parameters(['eleves' => 'eleve']);
    Route::apiResource('enseignants', ApiEnseignantController::class)->parameters(['enseignants' => 'enseignant']);
    Route::apiResource('salles', ApiSalleController::class)->parameters(['salles' => 'salle']);
    Route::apiResource('emplois-du-temps', ApiEmploiDuTempsController::class)->parameters(['emplois-du-temps' => 'emploi']);
    Route::apiResource('evaluations', ApiEvaluationController::class)->parameters(['evaluations' => 'evaluation']);
    Route::apiResource('bulletins', ApiBulletinController::class)->parameters(['bulletins' => 'bulletin']);
    Route::get('bulletins/{bulletin}/imprimer', [ApiBulletinController::class, 'imprimer']);
    Route::apiResource('absences', ApiAbsenceController::class)->parameters(['absences' => 'absence']);
    Route::apiResource('factures', ApiFactureController::class)->parameters(['factures' => 'facture']);
    Route::get('factures/{facture}/imprimer', [ApiFactureController::class, 'imprimer']);
    Route::get('factures/export/{format}', [ApiFactureController::class, 'export']);
    Route::apiResource('paiements', ApiPaiementController::class)->parameters(['paiements' => 'paiement']);
    Route::get('paiements/export/{format}', [ApiPaiementController::class, 'export']);
    Route::apiResource('messages', ApiMessageController::class)->parameters(['messages' => 'message']);
    Route::apiResource('notifications', ApiNotificationController::class)->parameters(['notifications' => 'notification']);
    Route::apiResource('ressources', ApiRessourceController::class)->parameters(['ressources' => 'ressource']);

    // Import/export
    Route::get('eleves/export/{format}', [ApiEleveController::class, 'export']);
    Route::post('eleves/import', [ApiEleveController::class, 'import']);

    // Profil API
    Route::get('profil', [ApiProfileController::class, 'show']);
    Route::put('profil', [ApiProfileController::class, 'update']);
    Route::put('profil/password', [ApiProfileController::class, 'updatePassword']);

    // Finance API (dashboards, reçus, tresorerie, relances, depenses)
    Route::get('finance/classes', [ApiFinanceController::class, 'classSummaries']);
    Route::get('finance/classes/{classe}', [ApiFinanceController::class, 'classDetail']);
    Route::get('finance/eleves/{eleve}', [ApiFinanceController::class, 'studentDetail']);
    Route::get('finance/receipts', [ApiFinanceController::class, 'receipts']);
    Route::get('finance/cash-movements', [ApiFinanceController::class, 'cashMovements']);
    Route::get('finance/periods', [ApiFinanceController::class, 'periods']);
    Route::get('finance/reminders', [ApiFinanceController::class, 'reminders']);
    Route::get('finance/expenses', [ApiFinanceController::class, 'expenses']);
    Route::post('finance/periods', [ApiFinanceController::class, 'createPeriod']);
    Route::post('finance/periods/{financialPeriod}/close', [ApiFinanceController::class, 'closePeriod'])
        ->whereNumber('financialPeriod');
    Route::post('finance/periods/{financialPeriod}/reopen', [ApiFinanceController::class, 'reopenPeriod'])
        ->whereNumber('financialPeriod');
    Route::post('finance/payments', [ApiFinanceController::class, 'createPayment']);
    Route::post('finance/payments/{paiement}/cancel', [ApiFinanceController::class, 'cancelPayment'])
        ->whereNumber('paiement');
    Route::post('finance/expenses', [ApiFinanceController::class, 'createExpense']);
    Route::post('finance/expenses/{expense}/cancel', [ApiFinanceController::class, 'cancelExpense'])
        ->whereNumber('expense');
    Route::post('finance/reminders/{eleve}', [ApiFinanceController::class, 'createReminder'])
        ->whereNumber('eleve');
});
