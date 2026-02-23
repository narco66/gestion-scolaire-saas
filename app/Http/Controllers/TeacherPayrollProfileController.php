<?php

namespace App\Http\Controllers;

use App\Models\Enseignant;
use App\Models\TeacherPayrollProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherPayrollProfileController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index()
    {
        $this->authorize('viewAny', TeacherPayrollProfile::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $profiles = TeacherPayrollProfile::query()
            ->where('tenant_id', $tenantId)
            ->with('enseignant')
            ->orderByDesc('is_active')
            ->paginate(20);
        return view('finance.teacher-payroll-profiles.index', compact('profiles'));
    }

    public function create()
    {
        $this->authorize('create', TeacherPayrollProfile::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $enseignants = Enseignant::where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        return view('finance.teacher-payroll-profiles.create', compact('enseignants'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', TeacherPayrollProfile::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $data = $request->validate([
            'enseignant_id' => 'required|integer|exists:enseignants,id',
            'base_salary' => 'required|numeric|min:0',
            'hourly_overtime_rate' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $data['tenant_id'] = $tenantId;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        TeacherPayrollProfile::updateOrCreate(
            ['tenant_id' => $tenantId, 'enseignant_id' => $data['enseignant_id']],
            $data
        );
        return redirect()->route('teacher-payroll-profiles.index')->with('success', 'Profil de paie enregistre.');
    }

    public function edit(TeacherPayrollProfile $teacherPayrollProfile)
    {
        $this->authorize('update', $teacherPayrollProfile);
        return view('finance.teacher-payroll-profiles.edit', ['profile' => $teacherPayrollProfile]);
    }

    public function update(Request $request, TeacherPayrollProfile $teacherPayrollProfile)
    {
        $this->authorize('update', $teacherPayrollProfile);
        $data = $request->validate([
            'base_salary' => 'required|numeric|min:0',
            'hourly_overtime_rate' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $teacherPayrollProfile->update($data);
        return redirect()->route('teacher-payroll-profiles.index')->with('success', 'Profil de paie modifie.');
    }
}

