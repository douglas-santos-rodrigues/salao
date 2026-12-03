<label>Nome
    <input name="nome" maxlength="120" value="{{ old('nome') }}" autocomplete="name" required>
    @error('nome')<small class="field-error">{{ $message }}</small>@enderror
</label>
<label>E-mail
    <input name="email" type="email" maxlength="254" value="{{ old('email') }}" autocomplete="email" required>
    @error('email')<small class="field-error">{{ $message }}</small>@enderror
</label>
<label>Perfil
    <select name="perfil">
        <option value="profissional" @selected(old('perfil', 'profissional') === 'profissional')>Profissional</option>
        <option value="recepcionista" @selected(old('perfil') === 'recepcionista')>Recepção</option>
    </select>
    @error('perfil')<small class="field-error">{{ $message }}</small>@enderror
</label>
<label>Vincular profissional existente (opcional)
    <select name="profissional_id">
        <option value="" @selected(old('profissional_id') === null || old('profissional_id') === '')>Sem vínculo existente</option>
        @foreach($profissionais as $profissional)
            <option value="{{ $profissional->id }}" @selected((string) old('profissional_id') === (string) $profissional->id)>{{ $profissional->nome }}</option>
        @endforeach
    </select>
    <small class="field-help">Associe o acesso a um profissional já cadastrado, se aplicável.</small>
    @error('profissional_id')<small class="field-error">{{ $message }}</small>@enderror
</label>
