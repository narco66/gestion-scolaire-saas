<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminNotificationMail;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class AdminEmailController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:admin']);
    }

    /**
     * Affiche le formulaire d’envoi de mail d’alerte.
     */
    public function form(Request $request)
    {
        $utilisateurs = User::where('actif', true)->orderBy('name')->get();

        return view('admin.email_form', [
            'utilisateurs' => $utilisateurs,
        ]);
    }

    /**
     * Gère l’envoi de l’email selon le mode : utilisateurs, rôle ou tous.
     */
    public function send(Request $request)
    {
        $request->validate([
            'destType' => 'required|in:utilisateurs,role,tous',
            'subject'  => 'required|string|max:255',
            'body'     => 'required|string|max:5000',
        ]);

        $users = collect();

        // Mode 1 : destinataires manuels
        if ($request->destType === 'utilisateurs') {
            $request->validate([
                'recipients' => 'required|array|min:1'
            ]);
            $users = User::whereIn('id', $request->recipients)
                ->where('actif', true)
                ->get();

        // Mode 2 : tous les utilisateurs actifs
        } elseif ($request->destType === 'tous') {
            $users = User::where('actif', true)->get();

        // Mode 3 : tous les utilisateurs d’un rôle donné
        } elseif ($request->destType === 'role') {
            $request->validate([
                'role' => 'required|integer|exists:roles,id'
            ]);
            $role = Role::find($request->role);
            if ($role) {
                $users = $role->users()->where('actif', true)->get();
            }
        }

        $success = 0;
        $fails = 0;
        foreach ($users as $user) {
            try {
                // Envoi dans la file d’attente
                Mail::to($user->email)->queue(new AdminNotificationMail(
                    $user,
                    $request->subject,
                    $request->body
                ));
                $success++;
            } catch (\Throwable $e) {
                $fails++;
                Log::error('Erreur envoi email admin à '.$user->email.' : '.$e->getMessage());
            }
        }

        if ($success) {
            $msg = "Email envoyé à $success utilisateur(s).";
            if ($fails) {
                $msg .= " $fails échec(s) (voir log).";
                return $this->error($msg, route('admin.email.form'));
            }
            return $this->success($msg, route('admin.email.form'));
        }
        return $this->error("Aucun email n’a pu être envoyé.", route('admin.email.form'));
    }
}
