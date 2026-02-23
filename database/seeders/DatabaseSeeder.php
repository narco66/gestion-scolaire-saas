<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TenantSeeder::class,
            RolePermissionSeeder::class,
            UtilisateurSeeder::class,
            FamilleSeeder::class,
            ClasseSeeder::class,
            MatiereSeeder::class,
            SchoolYearSeeder::class,
            AcademicPeriodSeeder::class,
            EnseignantSeeder::class,
            SalleSeeder::class,
            EleveSeeder::class,
            ProgrammeSeeder::class,
            RessourceSeeder::class,
            PreEnrollmentSeeder::class,
            EmploiDuTempsSeeder::class,
            FeeCategorySeeder::class,
            FeeScheduleSeeder::class,
            EvaluationSeeder::class,
            BulletinSeeder::class,
            AbsenceSeeder::class,
            FactureSeeder::class,
            CashboxSeeder::class,
            BankAccountSeeder::class,
            ExpenseCategorySeeder::class,
            ExpenseSeeder::class,
            PaiementSeeder::class,
            PaymentReminderSeeder::class,
            PayrollSeeder::class,
            FinancialPeriodSeeder::class,
            MessageSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
