<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('database seeder fills critical application tables for realistic testing', function () {
    $this->seed(DatabaseSeeder::class);

    $criticalTables = [
        'tenants',
        'users',
        'utilisateurs',
        'familles',
        'classes',
        'matieres',
        'enseignants',
        'enseignant_matiere',
        'enseignant_classe',
        'salles',
        'eleves',
        'school_years',
        'academic_periods',
        'pre_enrollments',
        'programmes',
        'ressources',
        'emplois_du_temps',
        'evaluations',
        'bulletins',
        'absences',
        'factures',
        'fee_categories',
        'fee_schedules',
        'cashboxes',
        'bank_accounts',
        'expense_categories',
        'expenses',
        'paiements',
        'invoice_items',
        'payment_allocations',
        'receipts',
        'ledger_entries',
        'student_credits',
        'cash_movements',
        'payment_reminders',
        'teacher_payroll_profiles',
        'salary_advances',
        'payrolls',
        'salary_payments',
        'payroll_advance_settlements',
        'financial_periods',
        'messages',
        'notifications',
    ];

    $empty = [];
    foreach ($criticalTables as $table) {
        if (DB::table($table)->count() === 0) {
            $empty[] = $table;
        }
    }

    expect($empty)->toBe([]);
});

