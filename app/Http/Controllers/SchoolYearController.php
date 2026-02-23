<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolYear\StoreSchoolYearRequest;
use App\Http\Requests\SchoolYear\UpdateSchoolYearRequest;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SchoolYearController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', SchoolYear::class);

        $schoolYears = SchoolYear::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->orderByDesc('start_date')
            ->paginate(20);

        return view('settings.school-years.index', compact('schoolYears'));
    }

    public function create(): View
    {
        $this->authorize('create', SchoolYear::class);

        return view('settings.school-years.create');
    }

    public function store(StoreSchoolYearRequest $request): RedirectResponse
    {
        $this->authorize('create', SchoolYear::class);

        $data = $request->validated();
        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($data['is_active']) {
            SchoolYear::query()
                ->where('tenant_id', Auth::user()->tenant_id)
                ->update(['is_active' => false]);
        }

        SchoolYear::query()->create($data);

        return redirect()->route('school-years.index')->with('success', 'Annee scolaire creee.');
    }

    public function edit(SchoolYear $schoolYear): View
    {
        $this->authorize('update', $schoolYear);

        return view('settings.school-years.edit', compact('schoolYear'));
    }

    public function update(UpdateSchoolYearRequest $request, SchoolYear $schoolYear): RedirectResponse
    {
        $this->authorize('update', $schoolYear);

        $data = $request->validated();
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($data['is_active']) {
            SchoolYear::query()
                ->where('tenant_id', Auth::user()->tenant_id)
                ->where('id', '!=', $schoolYear->id)
                ->update(['is_active' => false]);
        }

        $schoolYear->update($data);

        return redirect()->route('school-years.index')->with('success', 'Annee scolaire modifiee.');
    }

    public function destroy(SchoolYear $schoolYear): RedirectResponse
    {
        $this->authorize('delete', $schoolYear);
        $schoolYear->delete();

        return redirect()->route('school-years.index')->with('success', 'Annee scolaire supprimee.');
    }
}
