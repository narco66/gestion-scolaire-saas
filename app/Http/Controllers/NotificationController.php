<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Notification;
use Barryvdh\DomPDF\Facade\Pdf;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Liste paginée des notifications de l'utilisateur connecté
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Notification::class);

        $user = Auth::user();

        $notifications = Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    /**
     * Affichage d'une notification (et marquage comme lue)
     */
    public function show($id)
    {
        $user = Auth::user();

        $notification = Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->where('id', $id)
            ->firstOrFail();

        $this->authorize('view', $notification);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return view('notifications.show', compact('notification'));
    }

    /**
     * Marquer une notification comme lue
     */
    public function markAsRead($id)
    {
        $user = Auth::user();

        $notification = Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->where('id', $id)
            ->firstOrFail();

        $this->authorize('update', $notification);

        $notification->markAsRead();

        return redirect()->back()->with('success', 'Notification marquée comme lue.');
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function markAllAsRead()
    {
        $this->authorize('viewAny', Notification::class);

        $user = Auth::user();

        Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->back()->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    /**
     * Supprimer une notification
     */
    public function destroy($id)
    {
        $user = Auth::user();

        $notification = Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->where('id', $id)
            ->firstOrFail();

        $this->authorize('delete', $notification);

        $notification->delete();

        return redirect()->back()->with('success', 'Notification supprimée.');
    }

    /**
     * Export des notifications en PDF (bonus)
     */
    public function exportPdf()
    {
        $this->authorize('viewAny', Notification::class);

        $user = Auth::user();

        $notifications = Notification::where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->orderByDesc('created_at')
            ->get();

        $pdf = Pdf::loadView('notifications.export_pdf', compact('notifications'));

        return $pdf->download('notifications.pdf');
    }
}
