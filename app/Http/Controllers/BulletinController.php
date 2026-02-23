<?php

namespace App\Http\Controllers;

use App\Events\Bulletin\BulletinDeleted;
use App\Events\Bulletin\BulletinSaved;
use App\Http\Requests\Bulletin\StoreBulletinRequest;
use App\Http\Requests\Bulletin\UpdateBulletinRequest;
use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Services\BulletinPdfService;
use App\Services\BulletinRankingService;
use App\Services\BulletinSecurityService;
use App\Services\GradeCalculator;
use App\Services\ReportCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BulletinController extends Controller
{
    public function __construct(
        private readonly GradeCalculator $gradeCalculator,
        private readonly BulletinRankingService $rankingService,
        private readonly BulletinPdfService $bulletinPdfService,
        private readonly ReportCardService $reportCardService,
        private readonly BulletinSecurityService $securityService,
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Bulletin::class);

        $query = Bulletin::where('tenant_id', Auth::user()->tenant_id)
            ->with(['eleve', 'period'])
            ->orderByDesc('created_at');

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q): void {
                $sub->where('periode', 'like', "%{$q}%")
                    ->orWhereHas('eleve', function ($e) use ($q): void {
                        $e->where('nom', 'like', "%{$q}%")
                            ->orWhere('prenom', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('periode')) {
            $query->where('periode', $request->string('periode')->toString());
        }

        $bulletins = $query->paginate(20);

        $periodes = Bulletin::where('tenant_id', Auth::user()->tenant_id)
            ->distinct()
            ->orderBy('periode')
            ->pluck('periode');

        // KPIs
        $base = Bulletin::where('tenant_id', Auth::user()->tenant_id);
        $totalBulletins = (clone $base)->count();
        $admis          = (clone $base)->whereNotNull('moyenne')->where('moyenne', '>=', 10)->count();
        $echec          = (clone $base)->whereNotNull('moyenne')->where('moyenne', '<', 10)->count();
        $moyenneGen     = round((float)(clone $base)->avg('moyenne'), 2);

        if ($request->wantsJson()) {
            return response()->json($bulletins);
        }

        return view('bulletins.index', compact('bulletins', 'periodes', 'totalBulletins', 'admis', 'echec', 'moyenneGen'));
    }

    public function create()
    {
        $this->authorize('create', Bulletin::class);

        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        $periods = AcademicPeriod::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('start_date')->get();

        return view('bulletins.create', compact('eleves', 'periods'));
    }

    public function store(StoreBulletinRequest $request)
    {
        $this->authorize('create', Bulletin::class);

        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;

        if ($response = $this->closedPeriodResponse($validated['academic_period_id'] ?? null, true)) {
            return $response;
        }

        if (! isset($validated['moyenne']) || $validated['moyenne'] === null || $validated['moyenne'] === '') {
            $validated['moyenne'] = $this->gradeCalculator->weightedAverage(
                (int) Auth::user()->tenant_id,
                (int) $validated['eleve_id'],
                isset($validated['academic_period_id']) ? (int) $validated['academic_period_id'] : null
            );
        }

        if (! empty($validated['academic_period_id'])) {
            $period = AcademicPeriod::find($validated['academic_period_id']);
            if ($period) {
                $validated['periode'] = $period->name;
            }
        }

        $bulletin = Bulletin::create($validated);
        event(new BulletinSaved($bulletin));
        $bulletin->refresh();

        if ($request->wantsJson()) {
            return response()->json($bulletin, 201);
        }

        return redirect()->route('bulletins.index')->with('success', 'Bulletin cree.');
    }

    public function show(Bulletin $bulletin)
    {
        $this->authorize('view', $bulletin);
        $bulletin->load(['eleve', 'period']);
        $ranking = $this->rankingService->rankForBulletin($bulletin);

        return view('bulletins.show', compact('bulletin', 'ranking'));
    }

    public function edit(Bulletin $bulletin)
    {
        $this->authorize('update', $bulletin);
        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        $periods = AcademicPeriod::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('start_date')->get();

        return view('bulletins.edit', compact('bulletin', 'eleves', 'periods'));
    }

    public function update(UpdateBulletinRequest $request, Bulletin $bulletin)
    {
        $this->authorize('update', $bulletin);
        $validated = $request->validated();

        if ($response = $this->closedPeriodResponse($validated['academic_period_id'] ?? $bulletin->academic_period_id, true)) {
            return $response;
        }

        if (! isset($validated['moyenne']) || $validated['moyenne'] === null || $validated['moyenne'] === '') {
            $validated['moyenne'] = $this->gradeCalculator->weightedAverage(
                (int) Auth::user()->tenant_id,
                (int) $validated['eleve_id'],
                isset($validated['academic_period_id']) ? (int) $validated['academic_period_id'] : null
            );
        }

        if (! empty($validated['academic_period_id'])) {
            $period = AcademicPeriod::find($validated['academic_period_id']);
            if ($period) {
                $validated['periode'] = $period->name;
            }
        }

        $bulletin->update($validated);
        event(new BulletinSaved($bulletin));
        $bulletin->refresh();

        if ($request->wantsJson()) {
            return response()->json($bulletin);
        }

        return redirect()->route('bulletins.index')->with('success', 'Bulletin modifie.');
    }

    public function destroy(Bulletin $bulletin)
    {
        $this->authorize('delete', $bulletin);

        if ($response = $this->closedPeriodResponse($bulletin->academic_period_id, false)) {
            return $response;
        }

        $storedPdfPath = $bulletin->pdf;
        $bulletinId = (int) $bulletin->id;
        $tenantId = (int) $bulletin->tenant_id;
        $bulletin->delete();
        event(new BulletinDeleted($storedPdfPath, $bulletinId, $tenantId));

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('bulletins.index')->with('success', 'Bulletin supprime.');
    }

    public function ranking(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $classes = Classe::where('tenant_id', $tenantId)->orderBy('nom')->get();
        $periods = AcademicPeriod::where('tenant_id', $tenantId)->orderByDesc('start_date')->get();

        $query = Bulletin::where('tenant_id', $tenantId)
            ->whereNotNull('moyenne')
            ->with(['eleve.classe', 'period']);

        if ($request->filled('classe_id')) {
            $classeId = (int) $request->input('classe_id');
            $query->whereHas('eleve', fn ($q) => $q->where('classe_id', $classeId));
        }

        if ($request->filled('academic_period_id')) {
            $query->where('academic_period_id', (int) $request->input('academic_period_id'));
        }

        $rows = $query->orderByDesc('moyenne')->get();

        $lastScore = null;
        $rank = 0;
        $position = 0;

        $ranking = $rows->map(function ($row) use (&$lastScore, &$rank, &$position) {
            $position++;
            if ($lastScore === null || (float) $row->moyenne < (float) $lastScore) {
                $rank = $position;
            }
            $lastScore = (float) $row->moyenne;

            return [
                'rank' => $rank,
                'bulletin' => $row,
            ];
        });

        return view('bulletins.ranking', compact('ranking', 'classes', 'periods'));
    }

    /**
     * Impression navigateur — layout ministère optimisé @media print.
     */
    public function imprimer(Bulletin $bulletin)
    {
        $this->authorize('view', $bulletin);
        $bulletin->loadMissing(['eleve.classe', 'period', 'generatedBy']);

        // Ensure bulletin is signed before displaying
        if (! $bulletin->hmac_signature || ! $bulletin->bulletin_uid) {
            $this->securityService->sign($bulletin, Auth::id());
            $bulletin->refresh();
        }

        $subjectLines   = $this->reportCardService->computeSubjectLines($bulletin);
        $totals         = $this->reportCardService->computeTotals($subjectLines);
        $generalAverage = $this->reportCardService->computeGeneralAverage($subjectLines) ?? (float) $bulletin->moyenne;
        $ranking        = $this->rankingService->rankForBulletin($bulletin);
        $mention        = $this->reportCardService->determineMention($generalAverage);
        $isFinal        = $this->reportCardService->isFinalTerm($bulletin->period);
        $decision       = $isFinal ? $this->reportCardService->determineFinalDecision($generalAverage) : null;
        $absences       = $this->reportCardService->computeAbsences($bulletin);
        $verifyUrl      = $this->securityService->verificationUrl($bulletin->bulletin_uid);
        $qrCodeBase64   = $this->securityService->generateQrBase64($verifyUrl);

        // Persist decision when final term
        if ($isFinal && $decision && $bulletin->decision !== $decision) {
            $bulletin->forceFill(['decision' => $decision])->saveQuietly();
        }

        return view('bulletins.imprimer', compact(
            'bulletin',
            'subjectLines',
            'totals',
            'generalAverage',
            'ranking',
            'mention',
            'isFinal',
            'decision',
            'absences',
            'verifyUrl',
            'qrCodeBase64',
        ));
    }

    /**
     * Téléchargement PDF — format officiel ministère.
     */
    public function exportPdf(Bulletin $bulletin)
    {
        $this->authorize('view', $bulletin);

        $pdf = $this->bulletinPdfService->buildPdf($bulletin, Auth::id());

        $filename = 'bulletin-'
            . Str::slug(($bulletin->eleve?->nom ?? '') . '-' . ($bulletin->eleve?->prenom ?? ''))
            . '-' . ($bulletin->period?->name ? Str::slug($bulletin->period->name) : 'periode')
            . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Alias de exportPdf pour compatibilité avec les anciens liens.
     */
    public function exportPdfMinistere(Bulletin $bulletin)
    {
        return $this->exportPdf($bulletin);
    }

    private function closedPeriodResponse(?int $academicPeriodId, bool $withInput)
    {
        if (! $academicPeriodId) {
            return null;
        }

        $period = AcademicPeriod::query()->find($academicPeriodId);
        if (! $period?->is_closed) {
            return null;
        }

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'La periode academique est cloturee.',
            ], 422);
        }

        $redirect = redirect()->back()->with('error', 'La periode academique est cloturee.');

        return $withInput ? $redirect->withInput() : $redirect;
    }
}
