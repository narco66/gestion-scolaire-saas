<div class="row g-3">
    <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" value="{{ old('code', $cashbox->code ?? '') }}" required></div>
    <div class="col-md-5"><label class="form-label">Nom</label><input class="form-control" name="name" value="{{ old('name', $cashbox->name ?? '') }}" required></div>
    <div class="col-md-2"><label class="form-label">Devise</label><input class="form-control" name="currency" value="{{ old('currency', $cashbox->currency ?? 'XOF') }}"></div>
    @if(!isset($cashbox))
    <div class="col-md-2"><label class="form-label">Solde initial</label><input type="number" step="0.01" class="form-control" name="opening_balance" value="{{ old('opening_balance', 0) }}"></div>
    @endif
    <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" value="{{ old('description', $cashbox->description ?? '') }}"></div>
    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cash_active" @checked(old('is_active', $cashbox->is_active ?? true))><label class="form-check-label" for="cash_active">Active</label></div></div>
    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="cash_default" @checked(old('is_default', $cashbox->is_default ?? false))><label class="form-check-label" for="cash_default">Par defaut</label></div></div>
</div>

