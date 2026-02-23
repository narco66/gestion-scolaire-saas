<div class="row g-3">
    <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" value="{{ old('code', $bankAccount->code ?? '') }}" required></div>
    <div class="col-md-3"><label class="form-label">Banque</label><input class="form-control" name="bank_name" value="{{ old('bank_name', $bankAccount->bank_name ?? '') }}" required></div>
    <div class="col-md-3"><label class="form-label">Intitule</label><input class="form-control" name="account_name" value="{{ old('account_name', $bankAccount->account_name ?? '') }}" required></div>
    <div class="col-md-3"><label class="form-label">Numero</label><input class="form-control" name="account_number" value="{{ old('account_number', $bankAccount->account_number ?? '') }}" required></div>
    <div class="col-md-2"><label class="form-label">Devise</label><input class="form-control" name="currency" value="{{ old('currency', $bankAccount->currency ?? 'XOF') }}"></div>
    <div class="col-md-10"><label class="form-label">Description</label><input class="form-control" name="description" value="{{ old('description', $bankAccount->description ?? '') }}"></div>
    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="bank_active" @checked(old('is_active', $bankAccount->is_active ?? true))><label class="form-check-label" for="bank_active">Actif</label></div></div>
    <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="bank_default" @checked(old('is_default', $bankAccount->is_default ?? false))><label class="form-check-label" for="bank_default">Par defaut</label></div></div>
</div>

