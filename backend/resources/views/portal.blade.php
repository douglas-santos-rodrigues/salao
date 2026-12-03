<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Agendamento · {{ $dados['empresa']['nome'] }}</title>
<link rel="stylesheet" href="{{ asset('portal.css') }}?v=7">
<link rel="stylesheet" href="{{ asset('fio-theme.css') }}?v={{ filemtime(public_path('fio-theme.css')) }}">
</head>
<body class="fio-portal">
<header class="topbar"><a class="brand" href="{{ url('/agendar/'.$slug) }}"><span class="brand-mark">F</span><span>FIO<span class="brand-light"> AGENDAMENTO</span></span></a><nav class="portal-actions"><button class="neutral" id="my-link">Meus agendamentos</button><button class="neutral" id="cart-link">Carrinho <span id="count">0</span></button></nav></header>
<main>
<div class="welcome" id="welcome"><span class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="16" r="8"/><path d="M8 40c0-16 32-16 32 0"/></svg></span><div><p>Seja bem-vindo(a) ao</p><h1>{{ $dados['empresa']['nome'] }}</h1></div></div>
<div id="catalog"><h2>Serviços</h2><div id="services"></div></div>
<div id="selection" hidden>
<button class="back" id="back-services">‹ Voltar aos serviços</button>
<div class="selection-heading"><strong id="selected-service"></strong><p>Selecione o profissional</p></div>
<div class="professionals" id="professionals"></div>
<p id="professional-prompt" class="professional-prompt" role="status">Selecione um profissional para visualizar seu horário</p>
<div class="calendar" id="calendar" hidden>
<div class="month" id="month"></div>
<div class="week"><button class="week-arrow" id="previous" aria-label="Semana anterior">‹</button><div id="days"></div><button class="week-arrow" id="next" aria-label="Próxima semana">›</button></div>
<label class="date-picker">Escolher outra data <input type="date" id="date"></label>
</div>
<div class="time-selection" id="time-selection" hidden><p>Selecione o horário de início</p><div id="times"></div><p class="timezone">Horários no fuso {{ $dados['empresa']['fuso'] }}</p></div>
</div>
<div id="basket" hidden><h2 class="sr-only">Seu carrinho</h2><div id="cart"></div><p class="hint">Os horários são confirmados somente ao finalizar.</p><div class="basket-actions" id="basket-actions"><button class="neutral" id="more">Adicionar + serviço</button><button class="primary" id="continue">Continuar</button></div>
<form id="booking" hidden><h2>Informações do usuário</h2><label>Nome<input name="nome" autocomplete="name" required maxlength="255"></label><label>Celular (WhatsApp)<input name="telefone" autocomplete="tel" type="tel" required placeholder="(00) 00000-0000"></label><button class="primary" id="finish">Finalizar</button><button type="button" class="neutral" id="back-cart">Voltar</button></form></div>

<div id="appointments" hidden>
<div class="appointments-heading"><h2>Meus agendamentos</h2><button class="primary" id="new-appointment">Novo agendamento</button></div>
<div id="appointments-list"></div><button id="logout-phone" class="neutral" hidden>Sair da consulta / trocar celular</button>
</div>
<div id="success" hidden><div class="success-icon" aria-hidden="true">✓</div><h2>Agendamento concluído</h2><p id="success-detail"></p><button class="primary" id="restart">Novo agendamento</button><button class="neutral" id="success-appointments">Ver meus agendamentos</button></div>
<p id="message" role="status" aria-live="polite"></p>
<noscript>Ative o JavaScript no navegador para consultar horários e agendar.</noscript>
</main>
<dialog id="added" aria-labelledby="added-title"><div class="dialog-heading"><h2 id="added-title">Serviço adicionado</h2><button id="close-dialog" aria-label="Fechar">×</button></div><div class="dialog-content"><div class="question" aria-hidden="true">?</div><p>Serviço adicionado ao carrinho. O que gostaria de fazer agora?</p></div><div class="dialog-actions"><button class="primary" id="dialog-continue">Continuar</button><button class="reserve" id="dialog-more">Adicionar + serviço</button><button class="neutral" id="dialog-cart">Ver carrinho</button></div></dialog>

<dialog id="phone-dialog" aria-labelledby="phone-title">
<div class="dialog-heading"><h2 id="phone-title">Confirme o seu número</h2><button id="close-phone" type="button" aria-label="Fechar">×</button></div>
<form id="phone-form">
<div class="phone-content"><p>Por favor, escreva o número do celular usado para agendar o serviço.</p><label>Celular (WhatsApp)<input name="telefone" type="tel" autocomplete="tel" required placeholder="(00) 00000-0000"></label><p id="phone-error" role="alert"></p></div>
<div class="phone-actions"><button class="neutral" id="back-phone" type="button">Voltar</button><button class="primary" type="submit">Confirmar</button></div>
</form></dialog>
<dialog id="cancel-dialog" aria-labelledby="cancel-title"><div class="dialog-heading"><h2 id="cancel-title">Cancelar agendamento?</h2></div><div class="dialog-content"><p>O horário será liberado para outras reservas.</p></div><div class="dialog-actions"><button class="primary" id="keep-appointment">Manter agendamento</button><button class="danger" id="confirm-cancel">Confirmar cancelamento</button></div></dialog>
<script id="portal-data"  type="application/json">@json(['dados'=>$dados,'base'=>url('/agendar/'.$slug),'csrf'=>csrf_token()])</script>
<script src="{{ asset('portal.js') }}?v={{ filemtime(public_path('portal.js')) }}" defer></script>
</body></html>
