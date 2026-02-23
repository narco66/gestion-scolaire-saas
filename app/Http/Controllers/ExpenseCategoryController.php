<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseCategory\StoreExpenseCategoryRequest;
use App\Http\Requests\ExpenseCategory\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Support\Facades\Auth;

class ExpenseCategoryController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $this->authorize('viewAny', ExpenseCategory::class);
        $expenseCategories = ExpenseCategory::where('tenant_id', Auth::user()->tenant_id)->orderBy('name')->paginate(20);
        return view('finance.expense-categories.index', compact('expenseCategories'));
    }

    public function create()
    {
        $this->authorize('create', ExpenseCategory::class);
        return view('finance.expense-categories.create');
    }

    public function store(StoreExpenseCategoryRequest $request)
    {
        $this->authorize('create', ExpenseCategory::class);
        $data = $request->validated();
        $data['tenant_id'] = (int) Auth::user()->tenant_id;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        ExpenseCategory::create($data);
        return redirect()->route('expense-categories.index')->with('success', 'Categorie de charge creee.');
    }

    public function edit(ExpenseCategory $expenseCategory)
    {
        $this->authorize('update', $expenseCategory);
        return view('finance.expense-categories.edit', compact('expenseCategory'));
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory)
    {
        $this->authorize('update', $expenseCategory);
        $data = $request->validated();
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $expenseCategory->update($data);
        return redirect()->route('expense-categories.index')->with('success', 'Categorie de charge modifiee.');
    }
}

