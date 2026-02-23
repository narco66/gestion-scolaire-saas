<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicPeriod\StoreAcademicPeriodRequest;
use App\Http\Requests\AcademicPeriod\UpdateAcademicPeriodRequest;
use App\Models\AcademicPeriod;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AcademicPeriodController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AcademicPeriod::class);

        $periods = AcademicPeriod::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->with('schoolYear')
            ->orderByDesc('start_date')
            ->paginate(20);

        return view('settings.periods.index', compact('periods'));
    }

    public function create(): View
    {
        $this->authorize('create', AcademicPeriod::class);

        $schoolYears = SchoolYear::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->orderByDesc('start_date')
            ->get();

        return view('settings.periods.create', compact('schoolYears'));
    }

    public function store(StoreAcademicPeriodRequest $request): RedirectResponse
    {
        $this->authorize('create', AcademicPeriod::class);

        $data = $request->validated();
        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['is_closed'] = (bool) ($data['is_closed'] ?? false);

        AcademicPeriod::query()->create($data);

        return redirect()->route('academic-periods.index')->with('success', 'Periode academique creee.');
    }

    public function edit(AcademicPeriod $academicPeriod): View
    {
        $this->authorize('update', $academicPeriod);

        $schoolYears = SchoolYear::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->orderByDesc('start_date')
            ->get();

        return view('settings.periods.edit', compact('academicPeriod', 'schoolYears'));
    }

    public function update(UpdateAcademicPeriodRequest $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $this->authorize('update', $academicPeriod);

        $data = $request->validated();
        $data['is_closed'] = (bool) ($data['is_closed'] ?? false);
        $academicPeriod->update($data);

        return redirect()->route('academic-periods.index')->with('success', 'Periode academique modifiee.');
    }

    public function destroy(AcademicPeriod $academicPeriod): RedirectResponse
    {
        $this->authorize('delete', $academicPeriod);
        $academicPeriod->delete();

        return redirect()->route('academic-periods.index')->with('success', 'Periode academique supprimee.');
    }
}
