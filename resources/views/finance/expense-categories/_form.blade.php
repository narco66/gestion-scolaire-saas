<div class="row g-3">
  <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" value="{{ old('code', $expenseCategory->code ?? '') }}" required></div>
  <div class="col-md-5"><label class="form-label">Nom</label><input class="form-control" name="name" value="{{ old('name', $expenseCategory->name ?? '') }}" required></div>
  <div class="col-md-4"><label class="form-label">Description</label><input class="form-control" name="description" value="{{ old('description', $expenseCategory->description ?? '') }}"></div>
  <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="expcat_active" @checked(old('is_active', $expenseCategory->is_active ?? true))><label class="form-check-label" for="expcat_active">Actif</label></div></div>
</div>

