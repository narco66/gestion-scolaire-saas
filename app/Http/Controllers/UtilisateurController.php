<?php
namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class UtilisateurController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Utilisateur::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Utilisateur::where('tenant_id', $tenantId);

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q) {
                $sub->where('nom', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('login', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        $statutFilter = null;
        if ($request->filled('statut')) {
            $candidate = trim($request->string('statut')->toString());
            if (in_array($candidate, ['actif', 'inactif'], true)) {
                $statutFilter = $candidate;
            }
        } elseif ($request->filled('actif')) {
            // Compatibilite retroactive des anciennes URLs (?actif=1|0)
            $statutFilter = $request->string('actif')->toString() === '1' ? 'actif' : 'inactif';
        }

        if ($statutFilter !== null) {
            $query->where('statut', $statutFilter);
        }

        $utilisateurs = $query->orderBy('nom')->paginate(20);

        $roles = Utilisateur::where('tenant_id', $tenantId)
            ->whereNotNull('role')
            ->where('role', '!=', '')
            ->distinct()
            ->orderBy('role')
            ->pluck('role')
            ->map(fn (string $role) => (object) ['name' => $role]);

        if ($request->wantsJson()) return response()->json($utilisateurs);
        return view('utilisateurs.index', compact('utilisateurs', 'roles', 'statutFilter'));
    }

    public function create()
    {
        $this->authorize('create', Utilisateur::class);
        $roles = Role::query()->orderBy('name')->get();
        return view('utilisateurs.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Utilisateur::class);

        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:utilisateurs,email',
            'login' => 'required|string|max:50|unique:utilisateurs,login',
            'mot_de_passe' => 'required|string|min:8|confirmed',
            'role' => 'required|string|max:30',
            'statut' => 'nullable|string|max:10',
        ]);
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $validated['mot_de_passe'] = Hash::make($validated['mot_de_passe']);
        $utilisateur = Utilisateur::create($validated);

        if ($request->wantsJson()) return response()->json($utilisateur, 201);
        return redirect()->route('utilisateurs.index')->with('success', 'Utilisateur créé.');
    }

    public function show(Utilisateur $utilisateur)
    {
        $this->authorize('view', $utilisateur);
        return view('utilisateurs.show', compact('utilisateur'));
    }

    public function edit(Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);
        $roles = Role::query()->orderBy('name')->get();
        return view('utilisateurs.edit', compact('utilisateur', 'roles'));
    }

    public function update(Request $request, Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);
        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:utilisateurs,email,'.$utilisateur->id,
            'login' => 'required|string|max:50|unique:utilisateurs,login,'.$utilisateur->id,
            'role' => 'required|string|max:30',
            'statut' => 'nullable|string|max:10',
            'mot_de_passe' => 'nullable|string|min:8|confirmed',
        ]);
        if (!empty($validated['mot_de_passe'])) {
            $validated['mot_de_passe'] = Hash::make($validated['mot_de_passe']);
        } else {
            unset($validated['mot_de_passe']);
        }
        $utilisateur->update($validated);

        if ($request->wantsJson()) return response()->json($utilisateur);
        return redirect()->route('utilisateurs.index')->with('success', 'Utilisateur modifié.');
    }

    public function destroy(Utilisateur $utilisateur)
    {
        $this->authorize('delete', $utilisateur);
        $utilisateur->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('utilisateurs.index')->with('success', 'Utilisateur supprimé.');
    }

    // Méthodes additionnelles pour la gestion MFA et rôles

    public function activate(Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);
        $utilisateur->update(['statut' => 'actif']);
        return back()->with('success', 'Compte activé.');
    }

    public function deactivate(Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);
        $utilisateur->update(['statut' => 'inactif']);
        return back()->with('success', 'Compte désactivé.');
    }

    // Exemples de méthodes MFA (à compléter selon le package choisi)
    public function enableMfa(Utilisateur $utilisateur)
    {
        // Génération du secret, QR code, etc.
    }

    public function disableMfa(Utilisateur $utilisateur)
    {
        // Suppression du secret MFA
    }

    public function toggle(Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);

        $utilisateur->update([
            'statut' => $utilisateur->statut === 'actif' ? 'inactif' : 'actif',
        ]);

        return back()->with('success', 'Statut utilisateur mis a jour.');
    }

    public function roles(Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);

        $roles = Role::query()->orderBy('name')->get();

        return view('utilisateurs.roles', compact('utilisateur', 'roles'));
    }

    public function rolesUpdate(Request $request, Utilisateur $utilisateur)
    {
        $this->authorize('update', $utilisateur);

        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $utilisateur->update(['role' => $validated['role']]);

        return redirect()
            ->route('utilisateurs.show', $utilisateur)
            ->with('success', 'Role utilisateur mis a jour.');
    }
}
