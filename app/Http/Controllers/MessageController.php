<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User as AppUser;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Message::class);

        $authUser = Auth::user();
        $legacyActor = $this->resolveLegacyMessagingActor();

        $query = Message::query()
            ->where('tenant_id', $authUser->tenant_id)
            ->where(function ($q) use ($legacyActor) {
                $q->where('emetteur_id', $legacyActor->id)
                    ->orWhere('destinataire_id', $legacyActor->id);
            });

        if ($request->filled('type')) {
            if ($request->type === 'recus') {
                $query->where('destinataire_id', $legacyActor->id);
            } elseif ($request->type === 'envoyes') {
                $query->where('emetteur_id', $legacyActor->id);
            }
        }

        if ($request->filled('q')) {
            $query->where('objet', 'like', '%'.$request->q.'%');
        }

        $messages = $query->orderByDesc('date')->paginate(20);

        $base = Message::query()
            ->where('tenant_id', $authUser->tenant_id)
            ->where(fn ($q) => $q->where('emetteur_id', $legacyActor->id)->orWhere('destinataire_id', $legacyActor->id));

        $totalMessages = (clone $base)->count();
        $nonLus = (clone $base)->where('destinataire_id', $legacyActor->id)->where('statut', 'non_lu')->count();
        $recus = (clone $base)->where('destinataire_id', $legacyActor->id)->count();
        $envoyes = (clone $base)->where('emetteur_id', $legacyActor->id)->count();

        if ($request->wantsJson()) {
            return response()->json($messages);
        }

        return view('messages.index', compact('messages', 'totalMessages', 'nonLus', 'recus', 'envoyes', 'legacyActor'));
    }

    public function create()
    {
        $this->authorize('create', Message::class);

        $authUser = Auth::user();
        $legacyActor = $this->resolveLegacyMessagingActor();
        $this->syncLegacyRecipientsForTenant((int) $authUser->tenant_id);

        $utilisateurs = Utilisateur::query()
            ->where('tenant_id', $authUser->tenant_id)
            ->where('id', '!=', $legacyActor->id)
            ->orderBy('nom')
            ->get();

        return view('messages.create', compact('utilisateurs'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Message::class);

        $validated = $request->validate([
            'destinataire_id' => 'required|integer|exists:utilisateurs,id',
            'objet' => 'required|string|max:255',
            'contenu' => 'required|string',
            'type' => 'nullable|string|max:20',
        ]);

        $authUser = Auth::user();
        $legacyActor = $this->resolveLegacyMessagingActor();

        $destinataire = Utilisateur::query()
            ->where('tenant_id', $authUser->tenant_id)
            ->findOrFail((int) $validated['destinataire_id']);

        $validated['tenant_id'] = $authUser->tenant_id;
        $validated['emetteur_id'] = $legacyActor->id;
        $validated['destinataire_id'] = $destinataire->id;
        $validated['date'] = now();
        $validated['statut'] = 'non_lu';

        $message = Message::create($validated);

        if ($request->wantsJson()) {
            return response()->json($message, 201);
        }

        return redirect()->route('messages.index')->with('success', 'Message envoye.');
    }

    public function show(Message $message)
    {
        $this->authorize('view', $message);

        $legacyActor = $this->resolveLegacyMessagingActor();
        if ((int) $message->destinataire_id === (int) $legacyActor->id && (string) $message->statut === 'non_lu') {
            $message->update(['statut' => 'lu']);
        }

        return view('messages.show', compact('message'));
    }

    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);
        $message->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('messages.index')->with('success', 'Message supprime.');
    }

    private function resolveLegacyMessagingActor(): Utilisateur
    {
        /** @var \App\Models\User $authUser */
        $authUser = Auth::user();

        $legacy = Utilisateur::query()
            ->where('tenant_id', $authUser->tenant_id)
            ->where('email', $authUser->email)
            ->first();

        if ($legacy) {
            return $legacy;
        }

        return Utilisateur::create([
            'tenant_id' => $authUser->tenant_id,
            'nom' => $authUser->name ?: ('Utilisateur '.$authUser->id),
            'email' => $authUser->email,
            'login' => $this->makeUniqueLegacyLogin($authUser),
            'mot_de_passe' => $authUser->password ?: Hash::make(Str::random(24)),
            'role' => method_exists($authUser, 'getRoleNames') ? ($authUser->getRoleNames()->first() ?? 'utilisateur') : 'utilisateur',
            'statut' => ($authUser->actif ?? true) ? 'actif' : 'inactif',
        ]);
    }

    private function syncLegacyRecipientsForTenant(int $tenantId): void
    {
        $users = AppUser::query()->where('tenant_id', $tenantId)->get();

        foreach ($users as $user) {
            Utilisateur::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'email' => $user->email],
                [
                    'nom' => $user->name ?: ('Utilisateur '.$user->id),
                    'login' => $this->makeUniqueLegacyLogin($user),
                    'mot_de_passe' => $user->password ?: Hash::make(Str::random(24)),
                    'role' => method_exists($user, 'getRoleNames') ? ($user->getRoleNames()->first() ?? 'utilisateur') : 'utilisateur',
                    'statut' => ($user->actif ?? true) ? 'actif' : 'inactif',
                ]
            );
        }
    }

    private function makeUniqueLegacyLogin(AppUser $user): string
    {
        $base = Str::of($user->email ?: ('user'.$user->id))->before('@')->slug('_')->value();
        $base = $base !== '' ? $base : ('user_'.$user->id);

        $login = $base;
        $i = 1;

        while (Utilisateur::query()->where('login', $login)->exists()) {
            $login = $base.'_'.$i;
            $i++;
        }

        return $login;
    }
}

