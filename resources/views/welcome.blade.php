<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scolaire SaaS — Plateforme de gestion scolaire unifiée</title>
    <meta name="description" content="Automatisez la gestion pédagogique, administrative et financière de votre établissement scolaire. Solution SaaS moderne, sécurisée et multi-utilisateurs.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --dark: #232E47;
            --accent: #0d6efd;
        }
        * { scroll-behavior: smooth; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #fff; color: #222; }

        /* NAVBAR */
        .navbar-custom {
            background: rgba(35,46,71,.97);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,.06);
        }
        .navbar-custom .nav-link { color: rgba(255,255,255,.75) !important; font-size: .92rem; transition: color .2s; }
        .navbar-custom .nav-link:hover { color: #fff !important; }
        .navbar-brand-custom { font-weight: 700; font-size: 1.3rem; color: #fff !important; }

        /* HERO */
        .hero {
            background: linear-gradient(135deg, #232E47 0%, #1a3a6b 55%, #1a6eb5 100%);
            min-height: 100vh;
            display: flex; align-items: center;
            position: relative; overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .hero-badge { background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.2); font-size: .78rem; padding: .35rem .9rem; border-radius: 50px; display: inline-block; margin-bottom: 1.5rem; letter-spacing: .5px; }
        .hero h1 { font-size: clamp(2.2rem, 5vw, 3.8rem); font-weight: 800; color: #fff; line-height: 1.15; letter-spacing: -.5px; }
        .hero h1 span { background: linear-gradient(90deg, #60a5fa, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .hero p.lead { color: rgba(255,255,255,.78); font-size: 1.15rem; max-width: 520px; }
        .btn-hero-primary { background: #0d6efd; border: none; color: #fff; padding: .75rem 2rem; border-radius: 10px; font-weight: 600; font-size: 1rem; transition: all .25s; box-shadow: 0 8px 25px rgba(13,110,253,.4); display: inline-block; }
        .btn-hero-primary:hover { background: #0b5ed7; transform: translateY(-2px); box-shadow: 0 12px 30px rgba(13,110,253,.5); color: #fff; }
        .btn-hero-outline { background: transparent; border: 1.5px solid rgba(255,255,255,.4); color: #fff; padding: .75rem 2rem; border-radius: 10px; font-weight: 600; font-size: 1rem; transition: all .25s; display: inline-block; }
        .btn-hero-outline:hover { background: rgba(255,255,255,.12); border-color: rgba(255,255,255,.7); color: #fff; transform: translateY(-2px); }

        /* MOCKUP */
        .hero-mockup { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); border-radius: 16px; padding: 1.5rem; backdrop-filter: blur(6px); }
        .mockup-card { background: rgba(255,255,255,.1); border-radius: 10px; padding: .9rem; margin-bottom: .7rem; }
        .mockup-stat { font-size: .95rem; font-weight: 700; color: #fff; }
        .mockup-label { font-size: .7rem; color: rgba(255,255,255,.6); text-transform: uppercase; letter-spacing: .5px; }

        /* SECTION */
        .section-label { font-size: .8rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #0d6efd; margin-bottom: .5rem; }
        .section-title { font-size: clamp(1.8rem, 3vw, 2.6rem); font-weight: 800; color: #232E47; line-height: 1.2; letter-spacing: -.3px; }
        .section-sub { font-size: 1.05rem; color: #6c757d; max-width: 560px; margin: 0 auto; }

        /* FEATURES */
        .feature-card { background: #fff; border-radius: 16px; padding: 1.75rem 1.5rem; border: 1px solid #eaedf3; transition: all .3s ease; height: 100%; box-shadow: 0 2px 12px rgba(35,46,71,.05); }
        .feature-card:hover { transform: translateY(-6px); box-shadow: 0 16px 40px rgba(35,46,71,.12); border-color: #c7d7f5; }
        .feature-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 1.1rem; }
        .feature-card h5 { font-size: 1rem; font-weight: 700; color: #232E47; margin-bottom: .4rem; }
        .feature-list li { font-size: .82rem; color: #6c757d; padding: .15rem 0; list-style: none; }
        .feature-list li::before { content: '·'; margin-right: .4rem; color: #0d6efd; font-weight: 700; }

        /* STATS */
        .stats-section { background: linear-gradient(135deg, #232E47 0%, #1a3a6b 100%); }
        .stat-number { font-size: clamp(2.5rem, 5vw, 4rem); font-weight: 800; color: #fff; line-height: 1; display: inline-block; }
        .stat-plus { font-size: 2rem; color: #60a5fa; vertical-align: super; margin-left: .1rem; }
        .stat-label { color: rgba(255,255,255,.65); font-size: .9rem; margin-top: .4rem; }

        /* STEPS */
        .step-number { width: 56px; height: 56px; border-radius: 50%; background: linear-gradient(135deg, #0d6efd, #6610f2); color: #fff; font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.2rem; box-shadow: 0 8px 20px rgba(13,110,253,.3); }

        /* TESTIMONIALS */
        .testimonial-card { background: #fff; border-radius: 16px; padding: 2rem 1.75rem; border: 1px solid #eaedf3; height: 100%; box-shadow: 0 2px 12px rgba(35,46,71,.05); transition: all .3s; }
        .testimonial-card:hover { box-shadow: 0 12px 35px rgba(35,46,71,.10); transform: translateY(-4px); }
        .testimonial-avatar { width: 52px; height: 52px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; font-weight: 700; color: #fff; flex-shrink: 0; }
        .stars { color: #ffc107; font-size: 1rem; }
        .quote-icon { font-size: 3rem; color: #e8f0fe; line-height: 1; margin-bottom: .5rem; font-family: Georgia, serif; }

        /* FAQ */
        .faq .accordion-button { font-weight: 600; color: #232E47; background: #fff; }
        .faq .accordion-button:not(.collapsed) { color: #0d6efd; background: #e8f0fe; box-shadow: none; }
        .faq .accordion-item { border: 1px solid #eaedf3; border-radius: 12px !important; margin-bottom: .75rem; overflow: hidden; }

        /* CTA */
        .cta-section { background: linear-gradient(135deg, #232E47 0%, #1a6eb5 100%); }

        /* FOOTER */
        .footer { background: #1a2236; color: rgba(255,255,255,.65); }
        .footer h6 { color: #fff; font-weight: 700; font-size: .85rem; letter-spacing: .5px; margin-bottom: 1rem; }
        .footer a { color: rgba(255,255,255,.55); text-decoration: none; font-size: .85rem; line-height: 2; transition: color .2s; }
        .footer a:hover { color: #fff; }

        /* ANIMATIONS */
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .animate-in { animation: fadeInUp .7s ease both; }
        .delay-1 { animation-delay: .15s; }
        .delay-2 { animation-delay: .3s; }
        .delay-3 { animation-delay: .45s; }
        .delay-4 { animation-delay: .6s; }
        @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        .float-anim { animation: float 4s ease-in-out infinite; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top py-3">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom d-flex align-items-center gap-2" href="#">
            <div style="width:34px;height:34px;background:linear-gradient(135deg,#0d6efd,#6610f2);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-mortarboard-fill text-white" style="font-size:1rem;"></i>
            </div>
            Scolaire SaaS
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-1">
                <li class="nav-item"><a class="nav-link" href="#features">Fonctionnalités</a></li>
                <li class="nav-item"><a class="nav-link" href="#stats">Chiffres clés</a></li>
                <li class="nav-item"><a class="nav-link" href="#how">Démarrage</a></li>
                <li class="nav-item"><a class="nav-link" href="#testimonials">Témoignages</a></li>
                <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
            </ul>
            <div class="d-flex gap-2 mt-3 mt-lg-0">
                <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm px-4 rounded-3">Connexion</a>
                <a href="{{ route('register') }}" class="btn btn-hero-primary btn-sm px-4">Créer un compte</a>
            </div>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero pt-5" id="home">
    <div class="container position-relative py-5" style="z-index:1;">
        <div class="row align-items-center g-5 py-4">
            <div class="col-lg-6">
                <div class="hero-badge animate-in">
                    <i class="bi bi-stars me-1"></i> Nouvelle génération EdTech
                </div>
                <h1 class="animate-in delay-1">
                    Gérez votre école avec<br><span>intelligence & efficacité</span>
                </h1>
                <p class="lead animate-in delay-2 mt-3 mb-4">
                    Automatisez la scolarité, la pédagogie, la finance et les ressources humaines de votre établissement. Plateforme SaaS sécurisée, multi-rôles et disponible 24h/24.
                </p>
                <div class="d-flex flex-wrap gap-3 animate-in delay-3">
                    <a href="{{ route('register') }}" class="btn-hero-primary text-decoration-none">
                        <i class="bi bi-rocket-takeoff me-2"></i>Démarrer gratuitement
                    </a>
                    <a href="{{ route('login') }}" class="btn-hero-outline text-decoration-none">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-4 mt-4 animate-in delay-4">
                    <div class="text-white-50 small"><i class="bi bi-shield-check text-success me-1"></i>HTTPS sécurisé</div>
                    <div class="text-white-50 small"><i class="bi bi-people text-info me-1"></i>Multi-utilisateurs</div>
                    <div class="text-white-50 small"><i class="bi bi-phone text-warning me-1"></i>100% Responsive</div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block animate-in delay-2 float-anim">
                <div class="hero-mockup">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:10px;height:10px;border-radius:50%;background:#ff5f57;"></div>
                        <div style="width:10px;height:10px;border-radius:50%;background:#ffbd2e;"></div>
                        <div style="width:10px;height:10px;border-radius:50%;background:#28c840;"></div>
                        <div style="flex:1;height:6px;border-radius:3px;background:linear-gradient(90deg,#60a5fa,#a78bfa);margin-left:.5rem;"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-3"><div class="mockup-card"><div class="mockup-stat">247</div><div class="mockup-label">Élèves</div></div></div>
                        <div class="col-3"><div class="mockup-card"><div class="mockup-stat" style="color:#60a5fa;">18</div><div class="mockup-label">Classes</div></div></div>
                        <div class="col-3"><div class="mockup-card"><div class="mockup-stat" style="color:#34d399;">94%</div><div class="mockup-label">Recouvr.</div></div></div>
                        <div class="col-3"><div class="mockup-card"><div class="mockup-stat" style="color:#f59e0b;">3</div><div class="mockup-label">Alertes</div></div></div>
                    </div>
                    <div class="mockup-card">
                        <div class="mockup-label mb-2">Encaissements — {{ date('Y') }}</div>
                        <div class="d-flex align-items-end gap-1" style="height:60px;">
                            @foreach([30,50,40,70,60,85,75,90,80,95,88,100] as $h)
                            <div style="flex:1;height:{{ $h }}%;background:linear-gradient(180deg,#60a5fa,rgba(96,165,250,.2));border-radius:3px 3px 0 0;"></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-6"><div class="mockup-card d-flex align-items-center gap-2"><div style="width:8px;height:8px;border-radius:50%;background:#34d399;flex-shrink:0;"></div><span style="color:rgba(255,255,255,.65);font-size:.72rem;">12 paiements aujourd'hui</span></div></div>
                        <div class="col-6"><div class="mockup-card d-flex align-items-center gap-2"><div style="width:8px;height:8px;border-radius:50%;background:#f59e0b;flex-shrink:0;"></div><span style="color:rgba(255,255,255,.65);font-size:.72rem;">5 factures impayées</span></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div style="position:absolute;bottom:0;left:0;right:0;">
        <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;">
            <path d="M0 80L60 68C120 56 240 32 360 24C480 16 600 24 720 32C840 40 960 48 1080 44C1200 40 1320 24 1380 16L1440 8V80H0Z" fill="#f8f9fc"/>
        </svg>
    </div>
</section>

<!-- FEATURES -->
<section style="background:#f8f9fc;padding:6rem 0;" id="features">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Fonctionnalités</div>
            <h2 class="section-title">Tout ce dont votre école a besoin</h2>
            <p class="section-sub mt-3">30+ modules intégrés couvrant l'intégralité des besoins d'un établissement scolaire moderne.</p>
        </div>
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e8f0fe;"><i class="bi bi-people-fill" style="color:#0d6efd;"></i></div>
                    <h5>Scolarité</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Inscriptions, élèves, familles, classes et enseignants en un seul endroit.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Pré-inscriptions en ligne</li>
                        <li>Dossiers élèves complets</li>
                        <li>Gestion des familles</li>
                        <li>Affectation aux classes</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e9f7ef;"><i class="bi bi-pencil-square" style="color:#198754;"></i></div>
                    <h5>Pédagogie</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Évaluations, bulletins, absences et emplois du temps centralisés.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Saisie des notes</li>
                        <li>Bulletins PDF automatiques</li>
                        <li>Suivi des absences</li>
                        <li>Emploi du temps</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#fff3cd;"><i class="bi bi-cash-coin" style="color:#ffc107;"></i></div>
                    <h5>Finance</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Facturation, paiements, reçus et tableaux de bord financiers en temps réel.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Génération de factures</li>
                        <li>Encaissement multi-mode</li>
                        <li>Reçus PDF & vérification</li>
                        <li>Relances automatiques</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#f3e8ff;"><i class="bi bi-safe2" style="color:#6f42c1;"></i></div>
                    <h5>Trésorerie</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Caisses, comptes bancaires et mouvements de fonds en direct.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Gestion multi-caisses</li>
                        <li>Comptes bancaires</li>
                        <li>Journal de caisse</li>
                        <li>Rapprochement bancaire</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#fde8e8;"><i class="bi bi-wallet2" style="color:#dc3545;"></i></div>
                    <h5>Dépenses</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Suivi des charges et dépenses par catégorie avec exports complets.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Catégories de charges</li>
                        <li>Pièces justificatives</li>
                        <li>Tableau de bord charges</li>
                        <li>Export Excel / PDF</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e8f4fd;"><i class="bi bi-person-lines-fill" style="color:#0dcaf0;"></i></div>
                    <h5>Paie Enseignants</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Bulletins de salaire, avances et profils de paie pour votre équipe.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Profils de rémunération</li>
                        <li>Bulletins de paie PDF</li>
                        <li>Avances sur salaire</li>
                        <li>Historique des paiements</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e6faf5;"><i class="bi bi-chat-dots-fill" style="color:#20c997;"></i></div>
                    <h5>Communication</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Messagerie interne et notifications pour garder toute l'équipe informée.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Messagerie interne</li>
                        <li>Notifications temps réel</li>
                        <li>Alertes impayés</li>
                        <li>Communications ciblées</li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#f0f0f0;"><i class="bi bi-shield-lock-fill" style="color:#495057;"></i></div>
                    <h5>Administration</h5>
                    <p style="font-size:.88rem;color:#6c757d;">Rôles, permissions, années scolaires et journaux d'audit complets.</p>
                    <ul class="feature-list ps-0 mt-2">
                        <li>Rôles & permissions</li>
                        <li>Gestion des utilisateurs</li>
                        <li>Années scolaires</li>
                        <li>Journal d'audit complet</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- STATS -->
<section class="stats-section" id="stats" style="padding:5rem 0;">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="stat-number" data-target="5000">0</div><span class="stat-plus">+</span>
                <div class="stat-label">Élèves gérés</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-number" data-target="30">0</div><span class="stat-plus">+</span>
                <div class="stat-label">Modules intégrés</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-number" data-target="99">0</div><span class="stat-plus">%</span>
                <div class="stat-label">Disponibilité</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-number" data-target="50">0</div><span class="stat-plus">+</span>
                <div class="stat-label">Établissements</div>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section style="padding:6rem 0;background:#fff;" id="how">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">En 3 étapes</div>
            <h2 class="section-title">Démarrez en quelques minutes</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="step-number">1</div>
                <h5 style="color:#232E47;font-weight:700;" class="mb-2">Créez votre compte</h5>
                <p class="text-muted">Inscrivez-vous gratuitement, configurez votre établissement et définissez les années scolaires en moins de 5 minutes.</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="step-number">2</div>
                <h5 style="color:#232E47;font-weight:700;" class="mb-2">Importez vos données</h5>
                <p class="text-muted">Ajoutez vos classes, élèves, enseignants et familles. Import Excel disponible pour une migration rapide.</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="step-number">3</div>
                <h5 style="color:#232E47;font-weight:700;" class="mb-2">Gérez au quotidien</h5>
                <p class="text-muted">Paiements, absences, bulletins, paie — tout depuis un tableau de bord unifié accessible à toute l'équipe.</p>
            </div>
        </div>
    </div>
</section>

<!-- TESTIMONIALS -->
<section style="background:#f8f9fc;padding:6rem 0;" id="testimonials">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Témoignages</div>
            <h2 class="section-title">Ce qu'ils en disent</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote-icon">"</div>
                    <p class="mb-4" style="color:#444;font-size:.97rem;line-height:1.7;">Scolaire SaaS a transformé notre gestion financière. En 3 mois, notre taux de recouvrement est passé de 67% à 94%. Les relances automatiques font vraiment la différence.</p>
                    <div class="stars mb-3">★★★★★</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="testimonial-avatar" style="background:linear-gradient(135deg,#0d6efd,#6610f2);">MK</div>
                        <div>
                            <div style="font-weight:700;color:#232E47;">M. Koné Ibrahima</div>
                            <div class="text-muted" style="font-size:.82rem;">Directeur, Lycée Excellence — Abidjan</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote-icon">"</div>
                    <p class="mb-4" style="color:#444;font-size:.97rem;line-height:1.7;">La génération automatique des bulletins nous fait économiser 2 semaines de travail par trimestre. Les parents reçoivent les résultats plus rapidement, tout le monde est satisfait.</p>
                    <div class="stars mb-3">★★★★★</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="testimonial-avatar" style="background:linear-gradient(135deg,#198754,#20c997);">AD</div>
                        <div>
                            <div style="font-weight:700;color:#232E47;">Mme Aïssatou Diallo</div>
                            <div class="text-muted" style="font-size:.82rem;">Proviseure, Collège Avenir — Dakar</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote-icon">"</div>
                    <p class="mb-4" style="color:#444;font-size:.97rem;line-height:1.7;">Le module paie enseignants est excellent. On gère les salaires, les avances et les bulletins de paie sans erreur. Le journal d'audit nous rassure sur la traçabilité complète.</p>
                    <div class="stars mb-3">★★★★☆</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="testimonial-avatar" style="background:linear-gradient(135deg,#ffc107,#fd7e14);">BT</div>
                        <div>
                            <div style="font-weight:700;color:#232E47;">B. Touré Mamadou</div>
                            <div class="text-muted" style="font-size:.82rem;">Comptable, Institut Polyvalent — Bamako</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="faq" id="faq" style="padding:6rem 0;background:#fff;">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">FAQ</div>
            <h2 class="section-title">Questions fréquentes</h2>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                <i class="bi bi-question-circle me-2 text-primary"></i> Combien d'utilisateurs peut-on avoir sur la plateforme ?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">La plateforme est multi-utilisateurs sans limite. Vous pouvez créer autant de comptes que nécessaire (directeurs, comptables, enseignants, secrétaires) avec des rôles et permissions différenciés.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                <i class="bi bi-question-circle me-2 text-primary"></i> Les données sont-elles sécurisées ?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">Oui. La plateforme utilise HTTPS, les mots de passe sont hachés (bcrypt), chaque action est enregistrée dans un journal d'audit. L'authentification à deux facteurs (MFA) est disponible.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                <i class="bi bi-question-circle me-2 text-primary"></i> Peut-on importer des données depuis Excel ?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">Oui, l'import Excel est disponible pour les élèves. Des exports vers Excel et PDF sont disponibles pour tous les modules principaux (factures, paiements, bulletins, etc.).</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                <i class="bi bi-question-circle me-2 text-primary"></i> La plateforme fonctionne-t-elle sur mobile ?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">Totalement. L'interface est entièrement responsive et s'adapte aux smartphones et tablettes. Un menu latéral rétractable optimise l'expérience mobile.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                <i class="bi bi-question-circle me-2 text-primary"></i> Gère-t-on plusieurs établissements ?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">L'architecture multi-tenant permet de déployer une instance par établissement avec une isolation complète des données. Idéal pour les réseaux scolaires.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA FINAL -->
<section class="cta-section" style="padding:6rem 0;">
    <div class="container text-center">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <h2 style="font-size:clamp(2rem,4vw,3rem);font-weight:800;color:#fff;" class="mb-3">Prêt à moderniser votre école ?</h2>
                <p class="text-white-50 mb-4 fs-5">Rejoignez des établissements qui ont déjà digitalisé leur gestion avec Scolaire SaaS.</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('register') }}" class="btn-hero-primary text-decoration-none" style="padding:.9rem 2.5rem;font-size:1.05rem;">
                        <i class="bi bi-rocket-takeoff me-2"></i>Commencer maintenant — C'est gratuit
                    </a>
                    <a href="{{ route('login') }}" class="btn-hero-outline text-decoration-none" style="padding:.9rem 2.5rem;font-size:1.05rem;">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer" style="padding:4rem 0 2rem;">
    <div class="container">
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;background:linear-gradient(135deg,#0d6efd,#6610f2);border-radius:9px;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-mortarboard-fill text-white" style="font-size:1.1rem;"></i>
                    </div>
                    <span style="font-size:1.2rem;font-weight:700;color:#fff;">Scolaire SaaS</span>
                </div>
                <p style="font-size:.88rem;line-height:1.7;">Plateforme de gestion scolaire complète pour établissements d'enseignement primaire, secondaire et supérieur.</p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#"><i class="bi bi-facebook fs-5"></i></a>
                    <a href="#"><i class="bi bi-twitter-x fs-5"></i></a>
                    <a href="#"><i class="bi bi-linkedin fs-5"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Scolarité</h6>
                <a href="{{ route('login') }}" class="d-block">Élèves</a>
                <a href="{{ route('login') }}" class="d-block">Familles</a>
                <a href="{{ route('login') }}" class="d-block">Classes</a>
                <a href="{{ route('login') }}" class="d-block">Enseignants</a>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Finance</h6>
                <a href="{{ route('login') }}" class="d-block">Facturation</a>
                <a href="{{ route('login') }}" class="d-block">Paiements</a>
                <a href="{{ route('login') }}" class="d-block">Reçus PDF</a>
                <a href="{{ route('login') }}" class="d-block">Trésorerie</a>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Pédagogie</h6>
                <a href="{{ route('login') }}" class="d-block">Évaluations</a>
                <a href="{{ route('login') }}" class="d-block">Bulletins</a>
                <a href="{{ route('login') }}" class="d-block">Absences</a>
                <a href="{{ route('login') }}" class="d-block">Emploi du temps</a>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Compte</h6>
                <a href="{{ route('login') }}" class="d-block">Connexion</a>
                <a href="{{ route('register') }}" class="d-block">Inscription</a>
                <a href="#faq" class="d-block">FAQ</a>
                <a href="#" class="d-block">Support</a>
            </div>
        </div>
        <hr style="border-color:rgba(255,255,255,.1);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size:.83rem;">
            <span>&copy; {{ date('Y') }} Scolaire SaaS — Tous droits réservés.</span>
            <div class="d-flex gap-3">
                <a href="#">Confidentialité</a>
                <a href="#">CGU</a>
                <a href="#">Contact</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Compteurs animés
function animateCounters() {
    document.querySelectorAll('[data-target]').forEach(el => {
        const target = parseInt(el.dataset.target);
        let current = 0;
        const step = target / 80;
        const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = Math.floor(current).toLocaleString();
            if (current >= target) clearInterval(timer);
        }, 20);
    });
}
const statsSection = document.querySelector('.stats-section');
if (statsSection) {
    new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) { animateCounters(); }
    }, { threshold: 0.3 }).observe(statsSection);
}

// Animations d'entrée
document.querySelectorAll('.feature-card, .testimonial-card').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(25px)';
    el.style.transition = `opacity .5s ease ${i * 0.07}s, transform .5s ease ${i * 0.07}s`;
    new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }
    }, { threshold: 0.15 }).observe(el);
});
</script>
</body>
</html>
