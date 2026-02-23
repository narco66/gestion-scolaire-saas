<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeeSchedule\StoreFeeScheduleRequest;
use App\Http\Requests\FeeSchedule\UpdateFeeScheduleRequest;
use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FeeScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FeeSchedule::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $categoryId = (int) $request->query('fee_category_id', 0);
        $schoolYearId = (int) $request->query('school_year_id', 0);

        $feeSchedules = FeeSchedule::query()
            ->where('tenant_id', $tenantId)
            ->with(['feeCategory', 'schoolYear', 'academicPeriod', 'classe'])
            ->when($categoryId > 0, fn ($q) => $q->where('fee_category_id', $categoryId))
            ->when($schoolYearId > 0, fn ($q) => $q->where('school_year_id', $schoolYearId))
            ->orderByDesc('effective_from')
            ->orderByDesc('version')
            ->paginate(20);

        $feeCategories = FeeCategory::query()->where('tenant_id', $tenantId)->orderBy('name')->get();
        $schoolYears = SchoolYear::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get();

        return view('finance.fee-schedules.index', compact('feeSchedules', 'feeCategories', 'schoolYears', 'categoryId', 'schoolYearId'));
    }

    public function create(): View
    {
        $this->authorize('create', FeeSchedule::class);

        return view('finance.fee-schedules.create', $this->formData());
    }

    public function store(StoreFeeScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', FeeSchedule::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $data = $request->validated();
        $data['tenant_id'] = $tenantId;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        DB::transaction(function () use (&$data, $tenantId): void {
            $scope = $this->versionScopeQuery($tenantId, $data);
            $data['version'] = ((int) $scope->max('version')) + 1;

            if ($data['is_active']) {
                $this->versionScopeQuery($tenantId, $data)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            FeeSchedule::query()->create($data);
        });

        return redirect()->route('fee-schedules.index')->with('success', 'Tarif versionne cree.');
    }

    public function show(FeeSchedule $feeSchedule): View
    {
        $this->authorize('view', $feeSchedule);
        $feeSchedule->load(['feeCategory', 'schoolYear', 'academicPeriod', 'classe', 'creator']);

        return view('finance.fee-schedules.show', compact('feeSchedule'));
    }

    public function edit(FeeSchedule $feeSchedule): View
    {
        $this->authorize('update', $feeSchedule);
        return view('finance.fee-schedules.edit', array_merge($this->formData(), compact('feeSchedule')));
    }

    public function update(UpdateFeeScheduleRequest $request, FeeSchedule $feeSchedule): RedirectResponse
    {
        $this->authorize('update', $feeSchedule);

        $tenantId = (int) Auth::user()->tenant_id;
        $data = $request->validated();
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        DB::transaction(function () use ($feeSchedule, $data, $tenantId): void {
            if ($data['is_active']) {
                $this->versionScopeQuery($tenantId, $data)
                    ->where('id', '!=', $feeSchedule->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $feeSchedule->update($data);
        });

        return redirect()->route('fee-schedules.index')->with('success', 'Tarif versionne modifie.');
    }

    public function destroy(FeeSchedule $feeSchedule): RedirectResponse
    {
        $this->authorize('delete', $feeSchedule);
        $feeSchedule->delete();

        return redirect()->route('fee-schedules.index')->with('success', 'Tarif versionne supprime.');
    }

    private function formData(): array
    {
        $tenantId = (int) Auth::user()->tenant_id;

        return [
            'feeCategories' => FeeCategory::query()->where('tenant_id', $tenantId)->orderBy('name')->get(),
            'schoolYears' => SchoolYear::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
            'academicPeriods' => AcademicPeriod::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
            'classes' => Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get(),
        ];
    }

    private function versionScopeQuery(int $tenantId, array $data)
    {
        return FeeSchedule::query()
            ->where('tenant_id', $tenantId)
            ->where('fee_category_id', $data['fee_category_id'])
            ->where('billing_frequency', $data['billing_frequency'])
            ->where('school_year_id', $data['school_year_id'] ?? null)
            ->where('academic_period_id', $data['academic_period_id'] ?? null)
            ->where('classe_id', $data['classe_id'] ?? null);
    }
}

