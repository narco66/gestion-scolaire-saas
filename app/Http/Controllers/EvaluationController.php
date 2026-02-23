<?php

namespace App\Http\Controllers;

use App\Http\Requests\Evaluation\StoreEvaluationRequest;
use App\Http\Requests\Evaluation\UpdateEvaluationRequest;
use App\Models\AcademicPeriod;
use App\Models\Evaluation;
use App\Models\Eleve;
use App\Models\Matiere;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EvaluationController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Evaluation::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Evaluation::where('tenant_id', $tenantId)->with(['eleve', 'period']);

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('matiere', 'like', '%'.$request->q.'%')
                  ->orWhereHas('eleve', fn($e) => $e->where('nom', 'like', '%'.$request->q.'%')
                      ->orWhere('prenom', 'like', '%'.$request->q.'%'));
            });
        }
        if ($request->filled('matiere')) {
            $query->where('matiere', $request->matiere);
        }

        $evaluations = $query->orderByDesc('date')->paginate(20);

        $matieres = Evaluation::where('tenant_id', $tenantId)
            ->distinct()->orderBy('matiere')->pluck('matiere');

        // KPIs
        $base = Evaluation::where('tenant_id', $tenantId);
        $totalEvals    = (clone $base)->count();
        $moyenneGen    = round((float)(clone $base)->avg('note'), 2);
        $bonnesNotes   = (clone $base)->where('note', '>=', 14)->count();
        $mauvaisNotes  = (clone $base)->where('note', '<', 10)->count();

        if ($request->wantsJson()) return response()->json($evaluations);
        return view('evaluations.index', compact(
            'evaluations', 'matieres', 'totalEvals', 'moyenneGen', 'bonnesNotes', 'mauvaisNotes'
        ));
    }

    public function create()
    {
        $this->authorize('create', Evaluation::class);

        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        $periods = AcademicPeriod::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('start_date')->get();
        $matieres = Matiere::where('tenant_id', Auth::user()->tenant_id)->orderBy('nom')->get();
        return view('evaluations.create', compact('eleves', 'periods', 'matieres'));
    }

    public function store(StoreEvaluationRequest $request)
    {
        $this->authorize('create', Evaluation::class);

        $validated = $request->validated();

        if (! empty($validated['academic_period_id'])) {
            $period = AcademicPeriod::query()->find($validated['academic_period_id']);
            if ($period?->is_closed) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'message' => 'La periode academique est cloturee.',
                        'errors' => ['academic_period_id' => ['La periode academique est cloturee.']],
                    ], 422);
                }

                return back()->withErrors([
                    'academic_period_id' => 'La periode academique est cloturee.',
                ])->withInput();
            }
        }

        $validated['tenant_id'] = Auth::user()->tenant_id;
        $evaluation = Evaluation::create($validated);

        if ($request->wantsJson()) return response()->json($evaluation, 201);
        return redirect()->route('evaluations.index')->with('success', 'Évaluation créée.');
    }

    public function show(Evaluation $evaluation)
    {
        $this->authorize('view', $evaluation);
        $evaluation->load(['eleve', 'period']);
        return view('evaluations.show', compact('evaluation'));
    }

    public function edit(Evaluation $evaluation)
    {
        $this->authorize('update', $evaluation);
        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        $periods = AcademicPeriod::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('start_date')->get();
        $matieres = Matiere::where('tenant_id', Auth::user()->tenant_id)->orderBy('nom')->get();
        return view('evaluations.edit', compact('evaluation', 'eleves', 'periods', 'matieres'));
    }

    public function update(UpdateEvaluationRequest $request, Evaluation $evaluation)
    {
        $this->authorize('update', $evaluation);
        $validated = $request->validated();

        if (! empty($validated['academic_period_id'])) {
            $period = AcademicPeriod::query()->find($validated['academic_period_id']);
            if ($period?->is_closed) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'message' => 'La periode academique est cloturee.',
                        'errors' => ['academic_period_id' => ['La periode academique est cloturee.']],
                    ], 422);
                }

                return back()->withErrors([
                    'academic_period_id' => 'La periode academique est cloturee.',
                ])->withInput();
            }
        }

        $evaluation->update($validated);

        if ($request->wantsJson()) return response()->json($evaluation);
        return redirect()->route('evaluations.index')->with('success', 'Évaluation modifiée.');
    }

    public function destroy(Evaluation $evaluation)
    {
        $this->authorize('delete', $evaluation);

        if ($evaluation->academic_period_id) {
            $period = AcademicPeriod::query()->find($evaluation->academic_period_id);
            if ($period?->is_closed) {
                if (request()->wantsJson()) {
                    return response()->json([
                        'message' => 'La periode academique est cloturee.',
                    ], 422);
                }

                return back()->withErrors([
                    'academic_period_id' => 'La periode academique est cloturee.',
                ]);
            }
        }

        $evaluation->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('evaluations.index')->with('success', 'Évaluation supprimée.');
    }
}
