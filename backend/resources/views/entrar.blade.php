@extends('layout')
@section('title', 'Entrar no Fio')
@section('content')
<div class="auth-shell">
<a class="auth-brand" href="{{ route('inicio') }}"><span class="auth-mark">f</span><span>fio<small>AGENDA E EQUIPE</small></span></a>
<section class="auth-card">
        <h1>Que bom ter você de volta.</h1>
        <p>Entre para acompanhar sua agenda e sua equipe.</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            @include('credenciais')
            <button>Entrar</button>
        </form>
    </section>
    <div class="auth-links"><a href="{{ route('cadastro.inicio') }}">Criar uma conta</a><a href="{{ route('exclusao') }}">Solicitar exclusão de conta</a></div>
</div>
@endsection
