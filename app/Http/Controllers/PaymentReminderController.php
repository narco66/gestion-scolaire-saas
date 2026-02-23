<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finance\StorePaymentReminderRequest;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Paiement;
use App\Services\Finance\PaymentReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentReminderController extends Controller
{
    public function __construct(private readonly PaymentReminderService $reminderService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Paiement::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $classeId = $request->filled('classe_id') ? (int) $request->query('classe_id') : null;

        $overdues = $this->reminderService->overdueStudents($tenantId, $classeId);
        $history = $this->reminderService->remindersHistory($tenantId)->paginate(20, ['*'], 'history_page');
        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('finance.reminders.index', compact('overdues', 'history', 'classes', 'classeId'));
    }

    public function show(Eleve $eleve)
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant($eleve->tenant_id);

        $eleve->load('classe', 'famille');
        $overdueInvoices = $this->reminderService->overdueInvoicesForStudent($eleve);
        $history = $this->reminderService->remindersHistory((int) $eleve->tenant_id, (int) $eleve->id)->paginate(20);

        return view('finance.reminders.show', compact('eleve', 'overdueInvoices', 'history'));
    }

    public function store(StorePaymentReminderRequest $request, Eleve $eleve)
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant($eleve->tenant_id);

        $payload = $request->validated();
        $reminder = $this->reminderService->createManualReminder($eleve->loadMissing('famille'), $payload, Auth::user());

        $message = $reminder->status === 'queued'
            ? 'Relance mise en file pour envoi asynchrone.'
            : 'Relance enregistree dans l’historique.';

        return redirect()->route('payment-reminders.show', $eleve)->with('success', $message);
    }

    private function ensureSameTenant(int $tenantId): void
    {
        if ((int) Auth::user()->tenant_id !== (int) $tenantId) {
            throw new AccessDeniedHttpException('Acces non autorise.');
        }
    }
}
