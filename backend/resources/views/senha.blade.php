@extends('layout')
@section('title', 'Trocar senha temporária')
@section('content')
    <h1>Trocar senha temporária</h1>
    <p>Escolha uma nova senha para liberar o acesso ao painel e ao app.</p>
    <section>
        <form method="post" action="{{ route('senha') }}">
            @csrf
            @include('nova-senha')
            <button>Salvar senha</button>
        </form>
    </section>
    @include('sair')
@endsection
