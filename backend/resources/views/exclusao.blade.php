@extends('layout')
@section('title', 'Solicitar exclusão de conta')
@section('content')
    <h1>Solicitar exclusão de conta</h1>
    <p>Confirme as credenciais que usa no app Barbearia para solicitar a exclusão de sua conta individual. O encerramento da barbearia é um procedimento separado.</p>
    <section>
        <form method="post" action="{{ route('exclusao') }}">
            @csrf
            @include('credenciais')
            <button>Solicitar exclusão</button>
        </form>
    </section>
    <a href="{{ route('login') }}">Voltar para o login</a>
@endsection
