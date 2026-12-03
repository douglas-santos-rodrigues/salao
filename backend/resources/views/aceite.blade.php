@extends('layout')
@section('title', $title)
@section('content')
    <h1>{{ $title }}</h1>
    @if($action === 'cadastro')
        <p>Conta para <strong>{{ $email }}</strong></p>
    @endif
    <section>
        <form method="post" action="{{ route($action, $token) }}">
            @csrf
            @if($action === 'convite')
                <label>Confirme o e-mail indicado
                    <input name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required>
                </label>
            @endif
            @include('nova-senha')
            <button>{{ $title }}</button>
        </form>
    </section>
@endsection
