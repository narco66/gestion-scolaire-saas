@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Relance impaye - {{ $eleve->nom }} {{ $eleve->prenom }}</h2>
            <div class="text-muted">{{ $eleve->matricule }} | {{ $eleve->classe?->nom ?? 'Sans classe' }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('payment-reminders.index') }}" class="btn btn-outline-secondary">Retour relances</a>
            <a href="{{ route('finance.eleves.show', $eleve) }}" class="btn btn-outline-secondary">Situation eleve</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Factures en impaye</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Facture</th>
                                <th>Date</th>
                                <th>Echeance</th>
                                <th>Montant</th>
                                <th>Paye</th>
                                <th>Reste</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($overdueInvoices as $facture)
                            @php($expected = max(0, (float)$facture->montant - (float)$facture->remise))
                            @php($paid = (float)($facture->allocations_sum_amount ?? 0))
                            <tr>
                                <td>{{ $facture->numero }}</td>
                                <td>{{ \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') }}</td>
                                <td>{{ $facture->echeance ? \Carbon\Carbon::parse($facture->echeance)->format('d/m/Y') : '-' }}</td>
                                <td>{{ number_format($expected, 0, ',', ' ') }}</td>
                                <td class="text-success">{{ number_format($paid, 0, ',', ' ') }}</td>
                                <td class="text-danger">{{ number_format(max(0, $expected - $paid), 0, ',', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Aucune facture impayee.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Nouvelle relance (historique)</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('payment-reminders.store', $eleve) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Canal</label>
                                <select name="channel" class="form-select">
                                    @foreach(['manual' => 'Manual', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('channel', 'manual') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Destinataire</label>
                                <input type="text" class="form-control" name="recipient" value="{{ old('recipient', $eleve->famille?->telephone ?? $eleve->telephone ?? $eleve->email) }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Facture cible (optionnel)</label>
                                <select name="facture_id" class="form-select">
                                    <option value="">Toutes / situation globale</option>
                                    @foreach($overdueInvoices as $facture)
                                        <option value="{{ $facture->id }}" @selected((int) old('facture_id') === (int) $facture->id)>{{ $facture->numero }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Objet</label>
                                <input type="text" class="form-control" name="subject" value="{{ old('subject', 'Relance impaye') }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Message</label>
                                <textarea name="message" rows="5" class="form-control">{{ old('message', "Bonjour,\nNous vous rappelons qu'un solde reste a regler pour l'eleve {$eleve->nom} {$eleve->prenom}. Merci de prendre contact avec la comptabilite.") }}</textarea>
                            </div>
                        </div>
                        <div class="mt-3 d-flex gap-2">
                            <button class="btn btn-primary" type="submit">Enregistrer la relance</button>
                            <a href="{{ route('recus.index') }}" class="btn btn-outline-secondary">Recus</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white"><strong>Historique de cet eleve</strong></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Canal</th><th>Destinataire</th><th>Facture</th><th>Statut</th><th>Operateur</th><th>Message</th></tr></thead>
                <tbody>
                @forelse($history as $item)
                    <tr>
                        <td>{{ optional($item->sent_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $item->channel }}</td>
                        <td>{{ $item->recipient ?? '-' }}</td>
                        <td>{{ $item->facture?->numero ?? '-' }}</td>
                        <td>{{ $item->status }}</td>
                        <td>{{ $item->sentBy?->name ?? '-' }}</td>
                        <td class="small">{{ \Illuminate\Support\Str::limit((string) $item->message, 120) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">Aucune relance pour cet eleve.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $history->links() }}</div>
    </div>
</div>
@endsection

