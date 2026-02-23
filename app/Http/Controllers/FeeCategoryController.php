<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeeCategory\StoreFeeCategoryRequest;
use App\Http\Requests\FeeCategory\UpdateFeeCategoryRequest;
use App\Models\FeeCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FeeCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FeeCategory::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $q = trim((string) $request->query('q', ''));
        $kind = trim((string) $request->query('kind', ''));

        $feeCategories = FeeCategory::query()
            ->where('tenant_id', $tenantId)
            ->withCount('schedules')
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('code', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")))
            ->when($kind !== '', fn ($query) => $query->where('kind', $kind))
            ->orderBy('kind')
            ->orderBy('name')
            ->paginate(20);

        return view('finance.fee-categories.index', compact('feeCategories', 'q', 'kind'));
    }

    public function create(): View
    {
        $this->authorize('create', FeeCategory::class);
        return view('finance.fee-categories.create');
    }

    public function store(StoreFeeCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', FeeCategory::class);

        $data = $request->validated();
        $data['tenant_id'] = (int) Auth::user()->tenant_id;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        FeeCategory::query()->create($data);

        return redirect()->route('fee-categories.index')->with('success', 'Categorie de frais creee.');
    }

    public function show(FeeCategory $feeCategory): View
    {
        $this->authorize('view', $feeCategory);

        $feeCategory->load(['schedules' => fn ($q) => $q->latest('effective_from')->limit(10)]);

        return view('finance.fee-categories.show', compact('feeCategory'));
    }

    public function edit(FeeCategory $feeCategory): View
    {
        $this->authorize('update', $feeCategory);
        return view('finance.fee-categories.edit', compact('feeCategory'));
    }

    public function update(UpdateFeeCategoryRequest $request, FeeCategory $feeCategory): RedirectResponse
    {
        $this->authorize('update', $feeCategory);

        $data = $request->validated();
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $feeCategory->update($data);

        return redirect()->route('fee-categories.index')->with('success', 'Categorie de frais modifiee.');
    }

    public function destroy(FeeCategory $feeCategory): RedirectResponse
    {
        $this->authorize('delete', $feeCategory);
        $feeCategory->delete();

        return redirect()->route('fee-categories.index')->with('success', 'Categorie de frais supprimee.');
    }
}
