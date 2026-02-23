<?php

namespace App\Http\Controllers;

use App\Models\Cashbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashboxController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $this->authorize('viewAny', Cashbox::class);
        $cashboxes = Cashbox::where('tenant_id', Auth::user()->tenant_id)->orderByDesc('is_default')->orderBy('name')->paginate(20);
        return view('finance.cashboxes.index', compact('cashboxes'));
    }

    public function create()
    {
        $this->authorize('create', Cashbox::class);
        return view('finance.cashboxes.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Cashbox::class);
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'name' => 'required|string|max:120',
            'currency' => 'nullable|string|max:10',
            'opening_balance' => 'nullable|numeric',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);
        $data['tenant_id'] = (int) Auth::user()->tenant_id;
        $data['currency'] = $data['currency'] ?? 'XOF';
        $data['opening_balance'] = (float) ($data['opening_balance'] ?? 0);
        $data['current_balance'] = $data['opening_balance'];
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);

        if ($data['is_default']) {
            Cashbox::where('tenant_id', $data['tenant_id'])->update(['is_default' => false]);
        }

        Cashbox::create($data);
        return redirect()->route('cashboxes.index')->with('success', 'Caisse creee.');
    }

    public function edit(Cashbox $cashbox)
    {
        $this->authorize('update', $cashbox);
        return view('finance.cashboxes.edit', compact('cashbox'));
    }

    public function update(Request $request, Cashbox $cashbox)
    {
        $this->authorize('update', $cashbox);
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'name' => 'required|string|max:120',
            'currency' => 'nullable|string|max:10',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);
        $data['currency'] = $data['currency'] ?? 'XOF';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        if ($data['is_default']) {
            Cashbox::where('tenant_id', $cashbox->tenant_id)->where('id', '!=', $cashbox->id)->update(['is_default' => false]);
        }
        $cashbox->update($data);
        return redirect()->route('cashboxes.index')->with('success', 'Caisse modifiee.');
    }
}

