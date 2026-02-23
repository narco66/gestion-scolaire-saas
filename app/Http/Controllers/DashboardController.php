<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Absence;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\Bulletin;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Evenement;
use App\Models\Evaluation;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Tableau de bord principal (vue web).
     */
    public function index(Request $request)
    {
        $eleves_count      = Eleve::count();
        $enseignants_count = Enseignant::count();
        $classes_count     = Classe::count();
        $matieres_count    = Matiere::count();
        $absencesDuJour    = Absence::whereDate('date', Carbon::today())->count();
        $facturesImpayees  = Facture::where('statut', 'impayee')->count();
        $paiements_mois    = Paiement::whereMonth('date_paiement', Carbon::now()->month)
                                     ->whereYear('date_paiement', Carbon::now()->year)
                                     ->sum('montant');
        $bulletinsGeneres  = Bulletin::whereYear('created_at', now()->year)->count();

        // Données enrichies pour le dashboard complet
        $depensesMois = class_exists(Expense::class)
            ? Expense::whereMonth('expense_date', Carbon::now()->month)
                     ->whereYear('expense_date', Carbon::now()->year)
                     ->sum('amount')
            : 0;

        $totalEncaisseAnnee = Paiement::whereYear('date_paiement', now()->year)
            ->where('statut', 'valide')
            ->sum('montant');

        $moyenneGenerale = round((float) Evaluation::avg('note'), 2);

        $totalFactures = Facture::count();
        $facturesPayees = Facture::where('statut', 'payee')->count();
        $tauxRecouvrement = $totalFactures > 0 ? round(($facturesPayees / $totalFactures) * 100, 1) : 0;

        $bulletinsPayrolls = class_exists(Payroll::class)
            ? Payroll::whereYear('created_at', now()->year)->count()
            : 0;

        $avancesSalaires = class_exists(SalaryAdvance::class)
            ? SalaryAdvance::whereMonth('created_at', Carbon::now()->month)
                           ->whereYear('created_at', Carbon::now()->year)
                           ->count()
            : 0;

        $recentPaiements = Paiement::with(['facture.eleve'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentEleves = Eleve::orderByDesc('created_at')->limit(5)->get();

        $paiementsParMois = Paiement::selectRaw('MONTH(date_paiement) as mois, SUM(montant) as total')
            ->whereYear('date_paiement', now()->year)
            ->where('statut', 'valide')
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        $matieresParMois = \App\Models\Matiere::selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
            ->whereYear('created_at', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        // Événements calendrier (FullCalendar)
        $evenements = [];
        if (class_exists(Evenement::class)) {
            $evenements = Evenement::select('id', 'titre as title', 'date_debut as start', 'date_fin as end', 'couleur', 'description')
                ->get()
                ->map(function ($event) {
                    return [
                        'id' => $event->id,
                        'title' => $event->title,
                        'start' => $event->start,
                        'end' => $event->end,
                        'color' => $event->couleur,
                        'description' => $event->description,
                    ];
                })->values();
        }

        // Statistiques graphiques
        $inscriptionsParMois = Eleve::selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
            ->whereYear('created_at', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        $absencesParMois = Absence::selectRaw('MONTH(date) as mois, COUNT(*) as total')
            ->whereYear('date', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        // Notifications et messages récents
        $messagesRecents = Message::where('destinataire_id', Auth::id())
            ->orderByDesc('created_at')->limit(5)->get();

        $notifications = Notification::where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.index', [
            'eleves_count'        => $eleves_count,
            'enseignants_count'   => $enseignants_count,
            'classes_count'       => $classes_count,
            'matieres_count'      => $matieres_count,
            'absencesDuJour'      => $absencesDuJour,
            'facturesImpayees'    => $facturesImpayees,
            'paiements_mois'      => $paiements_mois,
            'bulletinsGeneres'    => $bulletinsGeneres,
            'depensesMois'        => $depensesMois,
            'totalEncaisseAnnee'  => $totalEncaisseAnnee,
            'moyenneGenerale'     => $moyenneGenerale,
            'tauxRecouvrement'    => $tauxRecouvrement,
            'bulletinsPayrolls'   => $bulletinsPayrolls,
            'avancesSalaires'     => $avancesSalaires,
            'recentPaiements'     => $recentPaiements,
            'recentEleves'        => $recentEleves,
            'paiementsParMois'    => $paiementsParMois,
            'matieresParMois'     => $matieresParMois,
            'inscriptionsParMois' => $inscriptionsParMois,
            'absencesParMois'     => $absencesParMois,
            'messagesRecents'     => $messagesRecents,
            'notifications'       => $notifications,
            'evenements'          => $evenements,
        ]);
    }

    /**
     * Statistiques avancées/analytique (vue ou API).
     */
    public function analytics(Request $request)
    {
        $tenantId = (int) ($request->user()?->tenant_id ?? auth()->user()?->tenant_id);

        $totalEleves      = Eleve::where('tenant_id', $tenantId)->count();
        $totalMatieres    = Matiere::where('tenant_id', $tenantId)->count();
        $absencesDuJour   = Absence::where('tenant_id', $tenantId)->whereDate('date', Carbon::today())->count();
        $facturesImpayees = Facture::where('tenant_id', $tenantId)->where('statut', 'impayee')->count();
        $bulletinsGeneres = Bulletin::where('tenant_id', $tenantId)->whereYear('created_at', now()->year)->count();

        // Agrégation par niveau pour éviter les doublons (plusieurs classes d'un même niveau)
        $parNiveau = Classe::query()
            ->where('classes.tenant_id', $tenantId)
            ->leftJoin('eleves', function ($join) use ($tenantId) {
                $join->on('eleves.classe_id', '=', 'classes.id')
                    ->where('eleves.tenant_id', '=', $tenantId);
            })
            ->selectRaw("COALESCE(NULLIF(classes.niveau, ''), classes.nom) as niveau_label, COUNT(eleves.id) as eleves_count")
            ->groupBy('niveau_label')
            ->orderBy('niveau_label')
            ->get();

        $moyenneGenerale = Evaluation::where('tenant_id', $tenantId)->avg('note');

        $topEleves = Eleve::with('evaluations', 'classe')
            ->where('tenant_id', $tenantId)
            ->get()
            ->map(function ($eleve) {
                $moy = $eleve->evaluations->avg('note');
                return [
                    'eleve' => $eleve,
                    'moyenne' => $moy
                ];
            })
            ->filter(fn($item) => $item['moyenne'] !== null)
            ->sortByDesc('moyenne')
            ->take(5)
            ->values();

        $paiementsParMois = Paiement::selectRaw('MONTH(date_paiement) as mois, SUM(montant) as total')
            ->where('tenant_id', $tenantId)
            ->whereYear('date_paiement', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        $inscriptionsParMois = Eleve::selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
            ->where('tenant_id', $tenantId)
            ->whereYear('created_at', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        $absencesParMois = Absence::selectRaw('MONTH(date) as mois, COUNT(*) as total')
            ->where('tenant_id', $tenantId)
            ->whereYear('date', now()->year)
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois')
            ->all();

        $joursOuvres = 200; // À ajuster selon le calendrier réel
        $tauxAbsenteisme = 0;
        if ($totalEleves > 0 && $joursOuvres > 0) {
            $absencesTotales = Absence::where('tenant_id', $tenantId)->whereYear('date', now()->year)->count();
            $tauxAbsenteisme = ($absencesTotales / ($totalEleves * $joursOuvres)) * 100;
        }

        $totalFactures = Facture::where('tenant_id', $tenantId)->count();
        $facturesPayees = Facture::where('tenant_id', $tenantId)->where('statut', 'payee')->count();
        $tauxFacturesPayees = $totalFactures > 0 ? ($facturesPayees / $totalFactures) * 100 : 0;

        return view('dashboard.analytics', [
            'totalEleves'         => $totalEleves,
            'totalMatieres'       => $totalMatieres,
            'absencesDuJour'      => $absencesDuJour,
            'facturesImpayees'    => $facturesImpayees,
            'bulletinsGeneres'    => $bulletinsGeneres,
            'parNiveau'           => $parNiveau,
            'moyenneGenerale'     => round($moyenneGenerale, 2),
            'topEleves'           => $topEleves,
            'paiementsParMois'    => $paiementsParMois,
            'inscriptionsParMois' => $inscriptionsParMois,
            'absencesParMois'     => $absencesParMois,
            'tauxAbsenteisme'     => round($tauxAbsenteisme, 1),
            'tauxFacturesPayees'  => round($tauxFacturesPayees, 1),
        ]);
    }

    /**
     * Données API dashboard.
     */
    public function summary(Request $request)
    {
        return response()->json([
            'eleves'      => Eleve::count(),
            'matieres'    => Matiere::count(),
            'enseignants' => Enseignant::count(),
            'classes'     => Classe::count(),
            'absences'    => Absence::whereDate('date', Carbon::today())->count(),
            'paiements_mois' => Paiement::whereMonth('date_paiement', Carbon::now()->month)
                                        ->whereYear('date_paiement', Carbon::now()->year)
                                        ->sum('montant'),
        ]);
    }
}

