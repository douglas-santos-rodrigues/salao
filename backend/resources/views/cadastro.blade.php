@extends('layout')
@section('title', 'Criar conta no Fio')
@section('content')
<div class="auth-shell">
<a class="auth-brand" href="{{ route('inicio') }}"><span class="auth-mark">f</span><span>fio<small>AGENDA E EQUIPE</small></span></a>
<section class="auth-card">
        <h1>Seu espaço começa aqui.</h1>
        <p>Você receberá um link para confirmar o e-mail e definir a senha da conta Admin.</p>
        <form method="post" action="{{ route('cadastro.inicio') }}">
            @csrf
            <label>Nome da barbearia
                <input name="empresa_nome" autocomplete="organization" maxlength="120" value="{{ old('empresa_nome') }}" required>
            </label>
            <label>Seu nome
                <input name="nome" autocomplete="name" maxlength="120" value="{{ old('nome') }}" required>
            </label>
            <label>E-mail
                <input name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required>
            </label>
            <button>Enviar confirmação</button>
        </form>
    </section>
    <div class="auth-links"><a href="{{ route('login') }}">Já tem uma conta? Entrar</a><a href="{{ route('inicio') }}">Voltar ao início</a></div>
</div>
@endsection
