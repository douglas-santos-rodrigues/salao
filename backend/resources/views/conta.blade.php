@extends('layout')
@section('title', 'Minha conta')
@section('workspace', '1')
@section('content')
    <div class="workspace-profile">
        <span class="profile-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr(request()->user()->nome, 0, 1)) }}</span>
        <h1>{{ request()->user()->nome }}</h1>
        <p>Minha conta · Segurança e privacidade</p>
    </div>
    <section aria-label="Ações da conta">
        <h2>Segurança e privacidade</h2>
        <div class="workspace-account-actions">
            <a class="workspace-action-card" href="{{ route('exclusao') }}">
                <span><strong>Solicitar exclusão da conta</strong><small>Revise a solicitação e confirme suas credenciais.</small></span>
                <span aria-hidden="true">→</span>
            </a>
            <div class="workspace-action-card workspace-signout">
                <span><strong>Sair da conta</strong><small>Encerre sua sessão neste dispositivo.</small></span>
                @include('sair')
            </div>
        </div>
    </section>
@endsection
