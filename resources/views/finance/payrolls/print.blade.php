<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>Bulletin paie {{ $payroll->number }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color:#222; }
table { width:100%; border-collapse: collapse; margin-top: 8px; }
th,td { border:1px solid #ddd; padding:6px; }
th { background:#f4f4f4; text-align:left; }
.title { font-size:16px; font-weight:bold; }
.muted { color:#666; font-size:10px; }
.right { text-align:right; }
</style></head>
<body>
  <div class="title">Bulletin de paie {{ $payroll->number }}</div>
  <div class="muted">{{ $payroll->enseignant?->nom }} {{ $payroll->enseignant?->prenom }} | Periode {{ str_pad($payroll->period_month,2,'0',STR_PAD_LEFT) }}/{{ $payroll->period_year }}</div>
  <table>
    <tr><th>Salaire de base</th><td class="right">{{ number_format((float)$payroll->base_salary,0,',',' ') }} CFA</td></tr>
    <tr><th>Heures sup</th><td class="right">{{ number_format((float)$payroll->overtime_hours,2,',',' ') }}</td></tr>
    <tr><th>Montant heures sup</th><td class="right">{{ number_format((float)$payroll->overtime_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Primes</th><td class="right">{{ number_format((float)$payroll->bonuses_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Retenues</th><td class="right">{{ number_format((float)$payroll->deductions_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Avances deduites</th><td class="right">{{ number_format((float)$payroll->advances_deducted_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Brut</th><td class="right">{{ number_format((float)$payroll->gross_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Net</th><td class="right">{{ number_format((float)$payroll->net_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Paye</th><td class="right">{{ number_format((float)$payroll->paid_amount,0,',',' ') }} CFA</td></tr>
    <tr><th>Reste</th><td class="right">{{ number_format((float)$payroll->remaining_amount,0,',',' ') }} CFA</td></tr>
  </table>

  <h4 style="margin-top:12px;">Paiements</h4>
  <table>
    <thead><tr><th>Date</th><th>Numero</th><th>Montant</th><th>Mode</th><th>Support</th></tr></thead>
    <tbody>
      @forelse($payroll->payments as $p)
        <tr>
          <td>{{ optional($p->payment_date)->format('d/m/Y') }}</td>
          <td>{{ $p->number }}</td>
          <td class="right">{{ number_format((float)$p->amount,0,',',' ') }}</td>
          <td>{{ $p->mode }}</td>
          <td>{{ $p->cashbox?->name ?? ($p->bankAccount?->bank_name.' - '.$p->bankAccount?->account_name) }}</td>
        </tr>
      @empty
        <tr><td colspan="5">Aucun paiement.</td></tr>
      @endforelse
    </tbody>
  </table>
</body></html>

