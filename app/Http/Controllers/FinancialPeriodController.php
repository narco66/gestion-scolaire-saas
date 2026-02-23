<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\CloseFinancialPeriodRequest;
use App\Http\Requests\Finance\ReopenFinancialPeriodRequest;
use App\Http\Requests\Finance\StoreFinancialPeriodRequest;
use App\Models\AcademicPeriod;
use App\Models\FinancialPeriod;
use App\Models\SchoolYear;
use App\Services\Finance\FinancialPeriodService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class FinancialPeriodController extends Controller
{
    public function __construct(private readonly FinancialPeriodService $service)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', FinancialPeriod::class);
        $tenantId = (int) Auth::user()->tenant_id;

        $status = (string) $request->query('status', '');
        $scope  = (string) $request->query('scope', '');

        $periods = FinancialPeriod::query()
            ->where('tenant_id', $tenantId)
            ->with(['creator', 'closedBy', 'reopenedBy', 'schoolYear'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($scope !== '',  fn ($q) => $q->where('scope', $scope))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(20);

        // KPIs
        $base       = FinancialPeriod::where('tenant_id', $tenantId);
        $totalCount = (clone $base)->count();
        $openCount  = (clone $base)->where('status', 'open')->count();
        $closedCount= (clone $base)->where('status', 'closed')->count();
        $scopes     = (clone $base)->distinct()->pluck('scope')->count();

        return view('finance.periods.index', compact(
            'periods', 'status', 'scope',
            'totalCount', 'openCount', 'closedCount', 'scopes'
        ));
    }

    public function create()
    {
        $this->authorize('create', FinancialPeriod::class);
        $tenantId = (int) Auth::user()->tenant_id;

        return view('finance.periods.create', [
            'schoolYears'     => SchoolYear::where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
            'academicPeriods' => AcademicPeriod::where('tenant_id', $tenantId)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreFinancialPeriodRequest $request)
    {
        $this->authorize('create', FinancialPeriod::class);

        $period = $this->service->create($request->validated(), Auth::user());

        return redirect()
            ->route('financial-periods.show', $period)
            ->with('success', 'Période financière créée.');
    }

    public function show(FinancialPeriod $financialPeriod)
    {
        $this->authorize('view', $financialPeriod);
        $financialPeriod->load(['creator', 'closedBy', 'reopenedBy', 'schoolYear', 'academicPeriod']);

        return view('finance.periods.show', compact('financialPeriod'));
    }

    public function close(CloseFinancialPeriodRequest $request, FinancialPeriod $financialPeriod)
    {
        $this->authorize('close', $financialPeriod);

        try {
            $this->service->close(
                $financialPeriod,
                (string) $request->validated('closure_reason'),
                Auth::user()
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('financial-periods.show', $financialPeriod)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('financial-periods.show', $financialPeriod)
            ->with('success', 'Période clôturée. Les écritures dans cette plage sont maintenant verrouillées.');
    }

    public function reopen(ReopenFinancialPeriodRequest $request, FinancialPeriod $financialPeriod)
    {
        $this->authorize('reopen', $financialPeriod);

        try {
            $this->service->reopen(
                $financialPeriod,
                (string) $request->validated('reopen_reason'),
                Auth::user()
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('financial-periods.show', $financialPeriod)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('financial-periods.show', $financialPeriod)
            ->with('success', 'Période réouverte. Les écritures dans cette plage sont de nouveau autorisées.');
    }
}
