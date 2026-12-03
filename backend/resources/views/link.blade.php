@extends('layout')
@section('title','Link de agendamento')
@section('workspace','1')
@section('content')
<link rel="stylesheet" href="{{ asset('link-settings.css') }}?v=1">
<div class="link-settings" id="link-settings">
<div class="ls-heading"><div><p class="ls-overline">AGENDAMENTO ONLINE</p><h1>Link de agendamento</h1><p>Defina o que seus clientes podem reservar e quando sua equipe atende.</p></div></div>
<section class="ls-link"><div><span class="ls-badge" id="link-state"></span><h2>Seu link para receber reservas</h2><a href="{{ $dados['url'] }}" id="saved-url" target="_blank" rel="noopener">{{ $dados['url'] }}</a><p class="ls-help">Compartilhe este endereço com seus clientes. Alterações no endereço valem depois de salvar.</p></div><div class="ls-actions"><button type="button" id="copy-link">Copiar link</button><a class="ls-secondary" href="{{ $dados['url'] }}" target="_blank" rel="noopener">Abrir portal ↗</a></div><p id="copy-feedback" role="status"></p></section>
<form method="post" id="settings">@csrf<input type="hidden" name="config_json" id="payload">
<section><h2>1. Preferências do link</h2><p class="ls-help">Escolha como os serviços e horários aparecem no portal.</p><div class="ls-columns"><label>Endereço do link<input id="slug" autocomplete="off"><small class="ls-error" data-error="slug"></small></label><label>Intervalo entre os horários<select id="interval"></select><small class="ls-help">Define o passo dos horários oferecidos, não a duração do serviço.</small><small class="ls-error" data-error="intervalo_minutos"></small></label></div><div id="preferences"></div></section>
<section><h2>2. Profissionais e disponibilidade</h2><p class="ls-help">Abra um profissional para escolher seus serviços e ajustar a jornada.</p><div id="team"></div></section>
<div class="ls-footer"><span id="draft-state" role="status"></span><div class="ls-actions"><button type="button" class="ls-secondary" id="discard">Cancelar alterações</button><button type="submit" id="save">Salvar configuração</button></div></div>
</form></div>
@php
    $linkBoot = ['saved' => $dados, 'draft' => old('config_json'), 'errors' => $errors->messages(), 'intervalos' => \App\Reservas\Portal::INTERVALOS];
@endphp
<script id="link-settings-data" type="application/json">@json($linkBoot)</script>
<script src="{{ asset('link-settings.js') }}?v=1" defer></script>
@endsection
