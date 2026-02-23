<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ config('app.name', 'Gestion Scolaire SaaS') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap 5 & custom styles -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
    <style>
        body { background: #f5f6fa; }
        .sidebar { min-height: 100vh; height: 100vh; background: #232E47; color: #fff; width: 220px; transition: left 0.3s; overflow-y: auto; overflow-x: hidden; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { color: #fff; background: #324063; }
        .sidebar .nav-link.text-danger:hover { background: none; color: #f05c5c !important; }
        .sidebar .nav-link i { width: 22px; }
        .topbar { background: #fff; border-bottom: 1px solid #e3e6f0; min-height: 60px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .main-content { min-height: 100vh; transition: margin-left 0.3s; }
        @media (max-width: 991px) {
            .sidebar { position: fixed; left: -240px; z-index: 1050; }
            .sidebar.active { left: 0; box-shadow: 2px 0 8px rgba(44,62,80,0.12); }
            .main-content { margin-left: 0 !important; }
            .sidebar-overlay { display: block; }
        }
        @media (min-width: 992px) {
            .sidebar { left: 0; }
            .main-content { margin-left: 220px; }
            .sidebar-overlay { display: none !important; }
        }
        .sidebar-overlay {
            display: none;
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0,0,0,0.25); z-index: 1049;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar d-flex flex-column position-fixed top-0 start-0 px-3 py-4" id="sidebar">
        <div class="mb-4">
            <a href="{{ route('dashboard') }}" class="fs-4 fw-bold text-white text-decoration-none d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" style="height: 36px;">
                Scolaire SaaS
            </a>
        </div>
        <ul class="nav nav-pills flex-column gap-1">
            <li class="nav-item">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('dashboard.analytics') }}" class="nav-link {{ request()->is('dashboard/analytics') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i> Analytique
                </a>
            </li>

            <li class="mt-3 mb-1 text-uppercase small text-secondary px-2">Scolarite</li>
            @can('viewAny', \App\Models\PreEnrollment::class)
            <li class="nav-item"><a href="{{ route('pre-enrollments.index') }}" class="nav-link {{ request()->is('pre-enrollments*') ? 'active' : '' }}"><i class="bi bi-person-check"></i> Preinscriptions</a></li>
            @endcan
            @can('viewAny', \App\Models\Eleve::class)
            <li class="nav-item"><a href="{{ route('eleves.index') }}" class="nav-link {{ request()->is('eleves*') ? 'active' : '' }}"><i class="bi bi-people"></i> Eleves</a></li>
            @endcan
            @can('viewAny', \App\Models\Famille::class)
            <li class="nav-item"><a href="{{ route('familles.index') }}" class="nav-link {{ request()->is('familles*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Familles</a></li>
            @endcan
            @can('viewAny', \App\Models\Classe::class)
            <li class="nav-item"><a href="{{ route('classes.index') }}" class="nav-link {{ request()->is('classes*') ? 'active' : '' }}"><i class="bi bi-journal"></i> Classes</a></li>
            @endcan
            @can('viewAny', \App\Models\Enseignant::class)
            <li class="nav-item"><a href="{{ route('enseignants.index') }}" class="nav-link {{ request()->is('enseignants*') ? 'active' : '' }}"><i class="bi bi-person-badge"></i> Enseignants</a></li>
            @endcan
            @can('viewAny', \App\Models\Matiere::class)
            <li class="nav-item"><a href="{{ route('matieres.index') }}" class="nav-link {{ request()->is('matieres*') ? 'active' : '' }}"><i class="bi bi-book"></i> Matieres</a></li>
            @endcan
            @can('viewAny', \App\Models\Salle::class)
            <li class="nav-item"><a href="{{ route('salles.index') }}" class="nav-link {{ request()->is('salles*') ? 'active' : '' }}"><i class="bi bi-house-door"></i> Salles</a></li>
            @endcan
            @can('viewAny', \App\Models\EmploiDuTemps::class)
            <li class="nav-item"><a href="{{ route('emplois-du-temps.index') }}" class="nav-link {{ request()->is('emplois-du-temps*') ? 'active' : '' }}"><i class="bi bi-calendar-week"></i> Emploi du temps</a></li>
            @endcan
            @can('viewAny', \App\Models\Timetable::class)
            <li class="nav-item"><a href="{{ route('timetables.index') }}" class="nav-link {{ request()->is('timetables*') ? 'active' : '' }}"><i class="bi bi-calendar3-week"></i> EDT V2 (Plannings)</a></li>
            <li class="nav-item"><a href="{{ route('timetables.calendar') }}" class="nav-link {{ request()->is('timetables/calendar') ? 'active' : '' }}"><i class="bi bi-calendar2-week"></i> EDT Calendrier</a></li>
            <li class="nav-item"><a href="{{ route('timetable-grids.classes') }}" class="nav-link {{ request()->is('timetable-grids/*') ? 'active' : '' }}"><i class="bi bi-grid-3x3-gap"></i> EDT V2 (Grilles)</a></li>
            <li class="nav-item"><a href="{{ route('timetable-daily.classes') }}" class="nav-link {{ request()->is('timetable-daily/*') ? 'active' : '' }}"><i class="bi bi-calendar-day"></i> EDT V2 (Journalier)</a></li>
            <li class="nav-item"><a href="{{ route('timetable-exceptions.index') }}" class="nav-link {{ request()->is('timetable-exceptions*') ? 'active' : '' }}"><i class="bi bi-calendar-x"></i> Exceptions EDT</a></li>
            <li class="nav-item"><a href="{{ route('timetable-replacements.index') }}" class="nav-link {{ request()->is('timetable-replacements*') ? 'active' : '' }}"><i class="bi bi-arrow-repeat"></i> Remplacements EDT</a></li>
            <li class="nav-item"><a href="{{ route('timetable-free-slots.enseignants') }}" class="nav-link {{ request()->is('timetable-free-slots*') ? 'active' : '' }}"><i class="bi bi-clock-history"></i> Creneaux libres EDT</a></li>
            @endcan
            @can('viewAny', \App\Models\Programme::class)
            <li class="nav-item"><a href="{{ route('programmes.index') }}" class="nav-link {{ request()->is('programmes*') ? 'active' : '' }}"><i class="bi bi-card-list"></i> Programmes</a></li>
            @endcan
            @can('viewAny', \App\Models\Ressource::class)
            <li class="nav-item"><a href="{{ route('ressources.index') }}" class="nav-link {{ request()->is('ressources*') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Ressources</a></li>
            @endcan

            <li class="mt-3 mb-1 text-uppercase small text-secondary px-2">Pedagogie</li>
            @can('viewAny', \App\Models\Evaluation::class)
            <li class="nav-item"><a href="{{ route('evaluations.index') }}" class="nav-link {{ request()->is('evaluations*') ? 'active' : '' }}"><i class="bi bi-pencil-square"></i> Evaluations</a></li>
            @endcan
            @can('viewAny', \App\Models\Bulletin::class)
            <li class="nav-item"><a href="{{ route('bulletins.index') }}" class="nav-link {{ request()->is('bulletins') || (request()->is('bulletins/*') && !request()->is('bulletins-classement')) ? 'active' : '' }}"><i class="bi bi-file-earmark-medical"></i> Bulletins</a></li>
            <li class="nav-item"><a href="{{ route('bulletins.ranking') }}" class="nav-link {{ request()->is('bulletins-classement*') ? 'active' : '' }}"><i class="bi bi-trophy"></i> Classement</a></li>
            @endcan
            @can('viewAny', \App\Models\Absence::class)
            <li class="nav-item"><a href="{{ route('absences.index') }}" class="nav-link {{ request()->is('absences*') ? 'active' : '' }}"><i class="bi bi-calendar-x"></i> Absences</a></li>
            @endcan

            <li class="mt-3 mb-1 text-uppercase small text-secondary px-2">Finance</li>
            @can('viewAny', \App\Models\Facture::class)
            <li class="nav-item"><a href="{{ route('factures.index') }}" class="nav-link {{ request()->is('factures*') ? 'active' : '' }}"><i class="bi bi-file-earmark-text"></i> Factures</a></li>
            @endcan
            @can('viewAny', \App\Models\Paiement::class)
            <li class="nav-item"><a href="{{ route('paiements.index') }}" class="nav-link {{ request()->is('paiements') || request()->is('paiements/*') ? 'active' : '' }}"><i class="bi bi-cash"></i> Paiements</a></li>
            <li class="nav-item"><a href="{{ route('paiements.dashboard') }}" class="nav-link {{ request()->is('paiements/dashboard') ? 'active' : '' }}"><i class="bi bi-graph-up"></i> Dashboard paiements</a></li>
            <li class="nav-item"><a href="{{ route('recus.index') }}" class="nav-link {{ request()->is('recus*') ? 'active' : '' }}"><i class="bi bi-receipt"></i> Recus</a></li>
            <li class="nav-item"><a href="{{ route('finance.classes') }}" class="nav-link {{ request()->is('finance/classes*') || request()->is('finance/eleves*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line"></i> Dashboard finance</a></li>
            <li class="nav-item"><a href="{{ route('payment-reminders.index') }}" class="nav-link {{ request()->is('payment-reminders*') ? 'active' : '' }}"><i class="bi bi-bell"></i> Relances impayes</a></li>
            @endcan
            @can('viewAny', \App\Models\FeeCategory::class)
            <li class="mt-2 mb-1 text-uppercase small text-secondary px-2">Parametrage frais</li>
            <li class="nav-item"><a href="{{ route('fee-categories.index') }}" class="nav-link {{ request()->is('fee-categories*') ? 'active' : '' }}"><i class="bi bi-tags"></i> Categories de frais</a></li>
            @endcan
            @can('viewAny', \App\Models\FeeSchedule::class)
            <li class="nav-item"><a href="{{ route('fee-schedules.index') }}" class="nav-link {{ request()->is('fee-schedules*') ? 'active' : '' }}"><i class="bi bi-sliders"></i> Tarifs / Echeanciers</a></li>
            <li class="nav-item"><a href="{{ route('finance.invoices.generate.create') }}" class="nav-link {{ request()->is('finance/factures/generation*') ? 'active' : '' }}"><i class="bi bi-file-earmark-plus"></i> Generer factures</a></li>
            @endcan
            @can('viewAny', \App\Models\CashMovement::class)
            <li class="mt-2 mb-1 text-uppercase small text-secondary px-2">Tresorerie</li>
            <li class="nav-item"><a href="{{ route('cash-movements.index') }}" class="nav-link {{ request()->is('cash-movements*') ? 'active' : '' }}"><i class="bi bi-arrow-left-right"></i> Mouvements</a></li>
            @endcan
            @can('viewAny', \App\Models\Cashbox::class)
            <li class="nav-item"><a href="{{ route('cashboxes.index') }}" class="nav-link {{ request()->is('cashboxes*') ? 'active' : '' }}"><i class="bi bi-safe2"></i> Caisses</a></li>
            @endcan
            @can('viewAny', \App\Models\BankAccount::class)
            <li class="nav-item"><a href="{{ route('bank-accounts.index') }}" class="nav-link {{ request()->is('bank-accounts*') ? 'active' : '' }}"><i class="bi bi-bank"></i> Comptes bancaires</a></li>
            @endcan
            @can('viewAny', \App\Models\FinancialPeriod::class)
            <li class="nav-item"><a href="{{ route('financial-periods.index') }}" class="nav-link {{ request()->is('financial-periods*') ? 'active' : '' }}"><i class="bi bi-lock"></i> Periodes financieres</a></li>
            @endcan
            @can('viewAny', \App\Models\Expense::class)
            <li class="mt-2 mb-1 text-uppercase small text-secondary px-2">Depenses</li>
            <li class="nav-item"><a href="{{ route('expenses.index') }}" class="nav-link {{ request()->is('expenses*') ? 'active' : '' }}"><i class="bi bi-wallet2"></i> Depenses / Charges</a></li>
            @endcan
            @can('viewAny', \App\Models\ExpenseCategory::class)
            <li class="nav-item"><a href="{{ route('expense-categories.index') }}" class="nav-link {{ request()->is('expense-categories*') ? 'active' : '' }}"><i class="bi bi-list-ul"></i> Categories de charges</a></li>
            @endcan
            @can('viewAny', \App\Models\Payroll::class)
            <li class="mt-2 mb-1 text-uppercase small text-secondary px-2">Paie enseignants</li>
            <li class="nav-item"><a href="{{ route('payrolls.index') }}" class="nav-link {{ request()->is('payrolls*') ? 'active' : '' }}"><i class="bi bi-file-earmark-person"></i> Bulletins de paie</a></li>
            @endcan
            @can('viewAny', \App\Models\SalaryAdvance::class)
            <li class="nav-item"><a href="{{ route('salary-advances.index') }}" class="nav-link {{ request()->is('salary-advances*') ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Avances salaires</a></li>
            @endcan
            @can('viewAny', \App\Models\TeacherPayrollProfile::class)
            <li class="nav-item"><a href="{{ route('teacher-payroll-profiles.index') }}" class="nav-link {{ request()->is('teacher-payroll-profiles*') ? 'active' : '' }}"><i class="bi bi-person-lines-fill"></i> Profils de paie</a></li>
            @endcan

            <li class="mt-3 mb-1 text-uppercase small text-secondary px-2">Communication</li>
            @can('viewAny', \App\Models\Message::class)
            <li class="nav-item"><a href="{{ route('messages.index') }}" class="nav-link {{ request()->is('messages*') ? 'active' : '' }}"><i class="bi bi-chat-dots"></i> Messagerie</a></li>
            @endcan
            @can('viewAny', \App\Models\Notification::class)
            <li class="nav-item"><a href="{{ route('notifications.index') }}" class="nav-link {{ request()->is('notifications*') ? 'active' : '' }}"><i class="bi bi-bell"></i> Notifications</a></li>
            @endcan

            <li class="mt-3 mb-1 text-uppercase small text-secondary px-2">Administration</li>
            @if(Auth::user()?->hasRole('admin'))
            <li class="nav-item"><a href="{{ route('utilisateurs.index') }}" class="nav-link {{ request()->is('utilisateurs*') ? 'active' : '' }}"><i class="bi bi-people"></i> Utilisateurs</a></li>
            <li class="nav-item"><a href="{{ route('roles.index') }}" class="nav-link {{ request()->is('roles*') ? 'active' : '' }}"><i class="bi bi-shield-lock"></i> Roles</a></li>
            @endif
            @if(Auth::user()?->hasAnyRole(['admin', 'direction']))
            <li class="nav-item"><a href="{{ route('school-years.index') }}" class="nav-link {{ request()->is('school-years*') ? 'active' : '' }}"><i class="bi bi-calendar3"></i> Annees scolaires</a></li>
            <li class="nav-item"><a href="{{ route('academic-periods.index') }}" class="nav-link {{ request()->is('academic-periods*') ? 'active' : '' }}"><i class="bi bi-calendar-range"></i> Periodes</a></li>
            @endif
            @if(Auth::user()?->hasAnyRole(['admin', 'direction']) || Auth::user()?->can('audit-logs.view'))
            <li class="nav-item"><a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->is('audit-logs*') ? 'active' : '' }}"><i class="bi bi-shield-check"></i> Audit logs</a></li>
            @endif
        </ul>
        <div class="mt-auto pt-4">
            <!-- Logout sÃ©curisÃ©e -->
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button class="nav-link text-danger w-100 text-start border-0 bg-transparent" type="submit">
                    <i class="bi bi-box-arrow-left"></i> DÃ©connexion
                </button>
            </form>
        </div>
    </nav>
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar(false)"></div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <nav class="topbar navbar navbar-expand navbar-light shadow-sm px-4">
            <button class="btn btn-outline-secondary d-lg-none me-3" type="button" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <form class="d-none d-md-inline-block ms-auto me-3" action="#" method="GET">
                <input class="form-control" type="search" placeholder="Recherche..." aria-label="Search" name="q">
            </form>
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <!-- Bouton Analytics (desktop only, facultatif) -->
                <li class="nav-item d-none d-lg-block">
                    <a href="{{ route('dashboard.analytics') }}" class="btn btn-outline-primary btn-sm fw-semibold">
                        <i class="bi bi-graph-up-arrow"></i> Analytique
                    </a>
                </li>
                <li class="nav-item me-1">
                    <a class="nav-link position-relative" href="{{ route('notifications.index') }}">
                        <i class="bi bi-bell fs-5"></i>
                        @php
                            $notifCount = Auth::user()->unreadNotifications()->count() ?? 0;
                        @endphp
                        @if($notifCount)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $notifCount }}
                        </span>
                        @endif
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="{{ asset('images/avatar.png') }}" class="avatar me-2"> {{ Auth::user()->name ?? 'Utilisateur' }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Mon profil</a></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-left"></i> DÃ©connexion</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </nav>
        <!-- Content -->
        <main class="py-4 px-3">
            @yield('content')
        </main>
        <footer class="text-center text-muted py-3 small">
            &copy; {{ date('Y') }} - Plateforme Scolaire SaaS - Tous droits rÃ©servÃ©s.
        </footer>
    </div>
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    <script>
    // Sidebar toggle pour mobile
    function toggleSidebar(forceOpen) {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebar-overlay');
        if (forceOpen === true) {
            sidebar.classList.add('active'); overlay.style.display = 'block';
        } else if (forceOpen === false) {
            sidebar.classList.remove('active'); overlay.style.display = 'none';
        } else {
            sidebar.classList.toggle('active');
            overlay.style.display = sidebar.classList.contains('active') ? 'block' : 'none';
        }
    }
    document.getElementById('sidebarToggle').addEventListener('click', function() {
        toggleSidebar();
    });
    window.addEventListener('resize', function() {
        if(window.innerWidth >= 992) {
            toggleSidebar(false);
        }
    });
    </script>
</body>
</html>
