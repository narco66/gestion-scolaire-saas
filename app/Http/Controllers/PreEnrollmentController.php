<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreEnrollment\StorePreEnrollmentRequest;
use App\Http\Requests\PreEnrollment\UpdatePreEnrollmentRequest;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\PreEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PreEnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PreEnrollment::class);

        $query = PreEnrollment::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->with(['desiredClass', 'enrolledEleve'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q): void {
                $sub->where('student_last_name', 'like', "%{$q}%")
                    ->orWhere('student_first_name', 'like', "%{$q}%")
                    ->orWhere('guardian_name', 'like', "%{$q}%");
            });
        }

        $preEnrollments = $query->paginate(20);

        return view('pre-enrollments.index', compact('preEnrollments'));
    }

    public function create(): View
    {
        $this->authorize('create', PreEnrollment::class);

        $classes = DB::table('classes')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('nom')
            ->get(['id', 'nom']);

        return view('pre-enrollments.create', compact('classes'));
    }

    public function store(StorePreEnrollmentRequest $request): RedirectResponse
    {
        $this->authorize('create', PreEnrollment::class);

        $data = $request->validated();
        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['status'] = 'pending';

        PreEnrollment::query()->create($data);

        return redirect()->route('pre-enrollments.index')->with('success', 'Preinscription creee.');
    }

    public function edit(PreEnrollment $preEnrollment): View
    {
        $this->authorize('update', $preEnrollment);

        $classes = DB::table('classes')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('nom')
            ->get(['id', 'nom']);

        return view('pre-enrollments.edit', compact('preEnrollment', 'classes'));
    }

    public function update(UpdatePreEnrollmentRequest $request, PreEnrollment $preEnrollment): RedirectResponse
    {
        $this->authorize('update', $preEnrollment);

        if ($preEnrollment->status === 'enrolled') {
            return back()->with('error', 'Preinscription deja transformee en inscription.');
        }

        $preEnrollment->update($request->validated());

        return redirect()->route('pre-enrollments.index')->with('success', 'Preinscription mise a jour.');
    }

    public function approve(PreEnrollment $preEnrollment): RedirectResponse
    {
        $this->authorize('update', $preEnrollment);

        if ($preEnrollment->status === 'enrolled') {
            return back()->with('error', 'Impossible: deja enrole.');
        }

        $preEnrollment->update([
            'status' => 'approved',
            'validated_at' => now(),
        ]);

        return back()->with('success', 'Preinscription approuvee.');
    }

    public function reject(PreEnrollment $preEnrollment): RedirectResponse
    {
        $this->authorize('update', $preEnrollment);

        if ($preEnrollment->status === 'enrolled') {
            return back()->with('error', 'Impossible: deja enrole.');
        }

        $preEnrollment->update([
            'status' => 'rejected',
            'validated_at' => now(),
        ]);

        return back()->with('success', 'Preinscription rejetee.');
    }

    public function enroll(PreEnrollment $preEnrollment): RedirectResponse
    {
        $this->authorize('update', $preEnrollment);

        if ($preEnrollment->status !== 'approved') {
            return back()->with('error', 'Seules les preinscriptions approuvees peuvent etre inscrites.');
        }

        if ($preEnrollment->enrolled_eleve_id) {
            return back()->with('error', 'Un eleve a deja ete cree pour cette preinscription.');
        }

        DB::transaction(function () use ($preEnrollment): void {
            $famille = Famille::query()->create([
                'tenant_id' => $preEnrollment->tenant_id,
                'nom' => $preEnrollment->guardian_name,
                'responsable_1' => $preEnrollment->guardian_name,
                'responsable_2' => null,
                'adresse' => $preEnrollment->address,
                'code' => 'FML-' . strtoupper(Str::random(6)),
                'statut' => 'active',
                'telephone' => $preEnrollment->guardian_phone,
                'email' => $preEnrollment->guardian_email,
            ]);

            $eleve = Eleve::query()->create([
                'tenant_id' => $preEnrollment->tenant_id,
                'matricule' => $this->nextMatricule($preEnrollment->tenant_id),
                'nom' => $preEnrollment->student_last_name,
                'prenom' => $preEnrollment->student_first_name,
                'sexe' => $preEnrollment->gender,
                'date_naissance' => $preEnrollment->birth_date,
                'lieu_naissance' => $preEnrollment->birth_place,
                'adresse' => $preEnrollment->address,
                'telephone' => $preEnrollment->guardian_phone,
                'email' => $preEnrollment->guardian_email,
                'photo' => null,
                'famille_id' => $famille->id,
                'classe_id' => $preEnrollment->desired_class_id,
                'etat_dossier' => 'inscrit',
            ]);

            $preEnrollment->update([
                'status' => 'enrolled',
                'enrolled_eleve_id' => $eleve->id,
                'enrolled_at' => now(),
            ]);
        });

        return back()->with('success', 'Inscription finalisee et eleve cree.');
    }

    public function destroy(PreEnrollment $preEnrollment): RedirectResponse
    {
        $this->authorize('delete', $preEnrollment);
        $preEnrollment->delete();

        return redirect()->route('pre-enrollments.index')->with('success', 'Preinscription supprimee.');
    }

    private function nextMatricule(int $tenantId): string
    {
        do {
            $matricule = 'ELV-' . $tenantId . '-' . random_int(100000, 999999);
        } while (Eleve::query()->where('matricule', $matricule)->exists());

        return $matricule;
    }
}
