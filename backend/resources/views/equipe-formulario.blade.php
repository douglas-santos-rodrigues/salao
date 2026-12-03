@extends('layout')
@section('title', $conta ? 'Editar acesso' : 'Novo acesso')
@section('workspace', '1')
@section('content')
@php
    $admin = $conta && $conta->perfil === 'gestor';
    $value = fn($key, $default = '') => old($key, $conta?->{$key} ?? $default);
@endphp
<div class="workspace-heading">
    <div>
        <h1>{{ $conta ? 'Editar acesso' : 'Novo acesso' }}</h1>
        <p>Dados da pessoa e permissões para acessar o sistema.</p>
    </div>
</div>
<section aria-label="Formulário de acesso da equipe">
    <form class="workspace-record-form team-access-form" method="post" enctype="multipart/form-data"
          action="{{ $conta ? route('equipe.atualizar', ['id' => $conta->id] + $filtros) : route('equipe.criar', $filtros) }}">
        @csrf
        @if($conta) @method('PUT') @endif
        <fieldset class="team-photo-section">
            <legend class="team-photo-legend">Foto do perfil</legend>
            <div class="team-photo-layout">
                <div class="team-photo-preview" id="team-photo-preview" aria-hidden="true">
                    <span>{{ mb_strtoupper(mb_substr($conta?->nome ?? 'F', 0, 1)) }}</span>
                    @if($conta?->foto_url)
                        <img src="{{ route('equipe.foto', $conta->id) }}" alt="" width="104" height="104" @if(old('remover_foto')) hidden @endif>
                    @endif
                </div>
                <div class="team-photo-controls">
                    <div class="team-photo-buttons">
                        <button type="button" id="team-photo-choose" hidden>{{ $conta?->foto_url ? 'Trocar foto' : 'Adicionar foto' }}</button>
                        <button type="button" id="team-photo-remove" class="button-secondary" hidden>Remover foto</button>
                    </div>
                    <label id="team-photo-file-label">Enviar ou trocar foto
                        <input id="team-photo-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="team-photo-help team-photo-feedback">
                    </label>
                    <small id="team-photo-help" class="field-help">JPG, PNG ou WebP, até 5 MB. A alteração será aplicada ao salvar.</small>
                    @error('foto')<small class="field-error">{{ $message }} Selecione o arquivo novamente.</small>@enderror
                    <label class="team-photo-remove" id="team-photo-remove-label"><input id="team-photo-remove-value" type="checkbox" name="remover_foto" value="1" @checked(old('remover_foto'))>Remover foto atual</label>
                    <small id="team-photo-feedback" class="field-help" role="status" aria-live="polite"></small>
                </div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Dados pessoais</legend>
            <div class="workspace-record-fields">
                <label class="workspace-record-wide">Nome
                    <input name="nome" value="{{ $value('nome') }}" maxlength="120" autocomplete="name" required>
                    @error('nome')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>E-mail
                    <input name="email" type="email" value="{{ $value('email') }}" maxlength="254" autocomplete="email" required>
                    @error('email')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>Celular
                    <input name="telefone" type="tel" value="{{ $value('telefone') }}" maxlength="40" autocomplete="tel" placeholder="(00) 00000-0000">
                    @error('telefone')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </fieldset>
        <fieldset>
            <legend>Acesso ao sistema</legend>
            <div class="workspace-record-fields">
                <label>Perfil
                    <select name="perfil" id="team-role">
                        @if($admin)
                            <option value="gestor">Admin</option>
                        @else
                            <option value="profissional" @selected($value('perfil', 'profissional') === 'profissional')>Profissional</option>
                            <option value="recepcionista" @selected($value('perfil') === 'recepcionista')>Recepção</option>
                        @endif
                    </select>
                    @error('perfil')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                @if(!$admin)
                    <label>Status do acesso
                        <select name="ativo">
                            <option value="1" @selected((string)$value('ativo', '1') === '1')>Ativo</option>
                            <option value="0" @selected((string)$value('ativo', '1') === '0')>Inativo</option>
                        </select>
                        <small class="field-help">Desativar bloqueia o login e preserva os atendimentos.</small>
                        @error('ativo')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    @if($conta?->profissional_id)
                        <input type="hidden" name="profissional_id" value="{{ $conta->profissional_id }}">
                        <p class="field-help workspace-record-wide">O cadastro de atendimento vinculado será preservado ao mudar o perfil.</p>
                    @else
                        <label id="professional-field">Cadastro de profissional
                            <select name="profissional_id" id="professional-id">
                                <option value="">Criar novo ao escolher Profissional</option>
                                @foreach($profissionais as $p)
                                    <option value="{{ $p->id }}" @selected((string)old('profissional_id') === (string)$p->id)>{{ $p->nome }}</option>
                                @endforeach
                            </select>
                            <small class="field-help">Vincule um profissional sem login para preservar sua agenda.</small>
                            @error('profissional_id')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    @endif
                @else
                    <input type="hidden" name="ativo" value="1">
                    <p class="field-help workspace-record-wide">O perfil e o status do Admin não podem ser alterados.</p>
                @endif
                @if(!$conta)
                    <label>Senha temporária
                        <input name="senha" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <small class="field-help">A pessoa definirá uma nova senha no primeiro acesso.</small>
                        @error('senha')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                @endif
            </div>
        </fieldset>
        <div class="workspace-record-actions">
            <button type="submit">{{ $conta ? 'Salvar alterações' : 'Criar acesso' }}</button>
            <a class="workspace-button button-secondary" href="{{ route('equipe', $filtros) }}">Cancelar</a>
        </div>
    </form>
</section>
<script>
(() => {
    const file = document.querySelector('#team-photo-file');
    const choose = document.querySelector('#team-photo-choose');
    const remove = document.querySelector('#team-photo-remove');
    const removal = document.querySelector('#team-photo-remove-value');
    const preview = document.querySelector('#team-photo-preview');
    const feedback = document.querySelector('#team-photo-feedback');
    let image = preview.querySelector('img');
    const savedPhoto = image?.getAttribute('src') ?? '';
    let localPhoto = null;
    document.querySelector('#team-photo-file-label').hidden = true;
    document.querySelector('#team-photo-remove-label').hidden = true;
    choose.hidden = false;
    function releasePreview() {
        if (localPhoto) URL.revokeObjectURL(localPhoto);
        localPhoto = null;
    }
    function showPhoto(url) {
        if (url && !image) {
            image = document.createElement('img');
            image.alt = '';
            preview.append(image);
        }
        if (image) {
            image.hidden = !url;
            if (url) image.src = url;
            else image.removeAttribute('src');
        }
    }
    function updateButtons() {
        choose.textContent = savedPhoto || localPhoto ? 'Trocar foto' : 'Adicionar foto';
        remove.hidden = !savedPhoto && !localPhoto;
        remove.textContent = removal.checked && !localPhoto ? 'Desfazer remoção' : 'Remover foto';
    }
    choose.onclick = () => file.click();
    file.onchange = () => {
        const selected = file.files[0];
        if (!selected) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 5 * 1024 * 1024) {
            file.value = '';
            releasePreview();
            showPhoto(removal.checked ? '' : savedPhoto);
            feedback.textContent = 'Escolha uma imagem JPG, PNG ou WebP de até 5 MB.';
            updateButtons();
            return;
        }
        releasePreview();
        localPhoto = URL.createObjectURL(selected);
        removal.checked = false;
        showPhoto(localPhoto);
        feedback.textContent = 'Nova foto selecionada. Salve para aplicar.';
        updateButtons();
    };
    remove.onclick = () => {
        const undo = removal.checked && !localPhoto;
        file.value = '';
        releasePreview();
        removal.checked = !undo && !!savedPhoto;
        showPhoto(undo ? savedPhoto : '');
        feedback.textContent = undo ? 'Foto atual restaurada.' : savedPhoto ? 'A foto será removida ao salvar.' : 'Seleção de foto removida.';
        updateButtons();
    };
    window.addEventListener('pagehide', releasePreview);
    updateButtons();
    const role = document.querySelector('#team-role');
    const field = document.querySelector('#professional-field');
    if (field) {
        const sync = () => {
            field.hidden = role.value !== 'profissional';
            document.querySelector('#professional-id').disabled = role.value !== 'profissional';
        };
        role.onchange = sync;
        sync();
    }
})();
</script>
@endsection
