<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BankAccountController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $this->authorize('viewAny', BankAccount::class);
        $bankAccounts = BankAccount::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('is_default')->orderBy('bank_name')->paginate(20);
        return view('finance.bank-accounts.index', compact('bankAccounts'));
    }

    public function create()
    {
        $this->authorize('create', BankAccount::class);
        return view('finance.bank-accounts.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', BankAccount::class);
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'bank_name' => 'required|string|max:120',
            'account_name' => 'required|string|max:120',
            'account_number' => 'required|string|max:80',
            'currency' => 'nullable|string|max:10',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);
        $data['tenant_id'] = (int) Auth::user()->tenant_id;
        $data['currency'] = $data['currency'] ?? 'XOF';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        if ($data['is_default']) {
            BankAccount::where('tenant_id', $data['tenant_id'])->update(['is_default' => false]);
        }
        BankAccount::create($data);
        return redirect()->route('bank-accounts.index')->with('success', 'Compte cree.');
    }

    public function edit(BankAccount $bankAccount)
    {
        $this->authorize('update', $bankAccount);
        return view('finance.bank-accounts.edit', compact('bankAccount'));
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $this->authorize('update', $bankAccount);
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'bank_name' => 'required|string|max:120',
            'account_name' => 'required|string|max:120',
            'account_number' => 'required|string|max:80',
            'currency' => 'nullable|string|max:10',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);
        $data['currency'] = $data['currency'] ?? 'XOF';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        if ($data['is_default']) {
            BankAccount::where('tenant_id', $bankAccount->tenant_id)->where('id', '!=', $bankAccount->id)->update(['is_default' => false]);
        }
        $bankAccount->update($data);
        return redirect()->route('bank-accounts.index')->with('success', 'Compte modifie.');
    }
}

