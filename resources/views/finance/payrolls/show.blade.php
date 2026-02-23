@extends('layouts.app')
@section('content')
<div class="container-fluid">
  @if(session('error') && !str_contains(session('error'), 'Periode financiere'))
  <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  @endif
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="fw-bold mb-0">Bulletin de paie {{ $payroll->number }}</h2>
      <div class="text-muted">{{ $payroll->enseignant?->nom }} {{ $payroll->enseignant?->prenom }} | {{ str_pad($payroll->period_month,2,'0',STR_PAD_LEFT) }}/{{ $payroll->period_year }}</div>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('payrolls.print', $payroll) }}" class="btn btn-danger" target="_blank">PDF</a>
      <a href="{{ route('payrolls.index', ['status' => $payroll->status]) }}" class="btn btn-outline-secondary">Retour</a>
    </div>
  </div>
  <div class="row g-4">
    <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-body"><ul class="list-group list-group-flush">
      <li class="list-group-item"><b>Salaire base:</b> {{ number_format((float)$payroll->base_salary,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Heures sup:</b> {{ number_format((float)$payroll->overtime_hours,2,',',' ') }}</li>
      <li class="list-group-item"><b>Montant heures sup:</b> {{ number_format((float)$payroll->overtime_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Primes:</b> {{ number_format((float)$payroll->bonuses_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Retenues:</b> {{ number_format((float)$payroll->deductions_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Avances deduites:</b> {{ number_format((float)$payroll->advances_deducted_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Brut:</b> {{ number_format((float)$payroll->gross_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Net:</b> {{ number_format((float)$payroll->net_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Paye:</b> {{ number_format((float)$payroll->paid_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Reste:</b> {{ number_format((float)$payroll->remaining_amount,0,',',' ') }} CFA</li>
      <li class="list-group-item"><b>Statut:</b> {{ $payroll->status }}</li>
    </ul></div></div></div>
    <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Avances deduites</strong></div><div class="table-responsive">
      <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Avance</th><th>Date</th><th>Montant deduit</th></tr></thead><tbody>
      @forelse($payroll->advanceSettlements as $s)
        <tr><td>{{ $s->advance?->number }}</td><td>{{ optional($s->advance?->advance_date)->format('d/m/Y') }}</td><td>{{ number_format((float)$s->amount,0,',',' ') }} CFA</td></tr>
      @empty
        <tr><td colspan="3" class="text-center text-muted">Aucune avance deduite</td></tr>
      @endforelse
      </tbody></table>
    </div></div>
    <div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white"><strong>Paiements de salaire</strong></div><div class="table-responsive">
      <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Date</th><th>Numero</th><th>Montant</th><th>Mode</th><th>Support</th><th>Statut</th></tr></thead><tbody>
      @forelse($payroll->payments as $p)
        <tr><td>{{ optional($p->payment_date)->format('d/m/Y') }}</td><td>{{ $p->number }}</td><td>{{ number_format((float)$p->amount,0,',',' ') }} CFA</td><td>{{ $p->mode }}</td><td>{{ $p->cashbox?->name ?? ($p->bankAccount?->bank_name.' - '.$p->bankAccount?->account_name) }}</td><td>{{ $p->status }}</td></tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted">Aucun paiement</td></tr>
      @endforelse
      </tbody></table>
    </div></div></div>
  </div>

  @if((float)$payroll->remaining_amount > 0)
  <div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white"><strong>Enregistrer un paiement de salaire</strong></div>
    <div class="card-body">
      <form method="POST" action="{{ route('payrolls.pay', $payroll) }}">
        @csrf
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
          <div class="col-md-3"><label class="form-label">Montant</label><input type="number" step="0.01" min="0.01" max="{{ (float)$payroll->remaining_amount }}" name="amount" class="form-control" value="{{ (float)$payroll->remaining_amount }}" required></div>
          <div class="col-md-3"><label class="form-label">Mode</label><input type="text" name="mode" class="form-control" placeholder="especes / virement"></div>
          <div class="col-md-3"><label class="form-label">Reference</label><input type="text" name="reference" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Caisse</label><select name="cashbox_id" class="form-select"><option value="">-- Aucune --</option>@foreach($cashboxes as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->code }})</option>@endforeach</select></div>
          <div class="col-md-6"><label class="form-label">Compte</label><select name="bank_account_id" class="form-select"><option value="">-- Aucun --</option>@foreach($bankAccounts as $b)<option value="{{ $b->id }}">{{ $b->bank_name }} - {{ $b->account_name }}</option>@endforeach</select></div>
        </div>
        @if(session('error') && str_contains(session('error'), 'Periode financiere'))
        <div class="alert alert-warning rounded-3 border-0 shadow-sm mt-3">
            <div class="d-flex gap-2 align-items-start mb-2">
                <i class="bi bi-lock-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
                <div>
                    <strong>Période financière clôturée</strong>
                    <p class="mb-1 small">{{ session('error') }}</p>
                </div>
            </div>
            <input type="hidden" name="override_closed_period" value="1">
            <label class="form-label fw-semibold small">Raison de l'override administrateur <span class="text-danger">*</span></label>
            <textarea name="override_reason" class="form-control form-control-sm" rows="2"
                      placeholder="Motif justifiant l'écriture dans une période clôturée..." required>{{ old('override_reason') }}</textarea>
            <p class="text-muted small mt-1 mb-0"><i class="bi bi-info-circle me-1"></i>Action auditée et tracée dans les logs.</p>
        </div>
        @endif
        <div class="mt-3"><button class="btn btn-primary">Payer salaire</button></div>
      </form>
    </div>
  </div>
  @endif
</div>
@endsection

