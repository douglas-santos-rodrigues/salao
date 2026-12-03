@extends('layout')
@section('title', 'Painel')
@section('workspace', '1')
@section('content')
    <div class="workspace-heading">
        <div>
            <p class="workspace-overline">PAINEL DO ESPAÇO</p>
            <h1>{{ $empresa }}</h1>
            <p>Resumo da agenda e da rotina da equipe.</p>
        </div>
        <span class="workspace-date">{{ $agenda === null ? now()->format('d/m/Y') : \Carbon\CarbonImmutable::parse($agenda['data'])->format('d/m/Y') }}</span>
    </div>
    <section aria-labelledby="agenda-title">
        @if($agenda === null)
            <h2 id="agenda-title">Agenda de hoje</h2>
            <p>Esta conta não tem acesso à agenda.</p>
        @else
            <div class="workspace-section-heading">
                <div>
                    <p class="workspace-overline">ACOMPANHAMENTO DIÁRIO</p>
                    <h2 id="agenda-title">Agenda de {{ \Carbon\CarbonImmutable::parse($agenda['data'])->format('d/m/Y') }}</h2>
                </div>
                <span class="workspace-count">{{ count($agenda['agendamentos']) }} {{ count($agenda['agendamentos']) === 1 ? 'atendimento' : 'atendimentos' }}</span>
            </div>
            <ul class="entries workspace-appointments">
                @forelse($agenda['agendamentos'] as $reserva)
                    <li>
                        <time>{{ substr($reserva['inicio'], 11, 5) }}</time>
                        <div class="workspace-appointment-person">
                            <span class="workspace-appointment-avatar" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($reserva['profissional']['nome'], 0, 1)) }}
                                @if($reserva['profissional']['foto_url'])
                                    <img src="{{ route('agenda.foto', $reserva['profissional']['id']).'?'.(parse_url($reserva['profissional']['foto_url'], PHP_URL_QUERY) ?? '') }}" alt="" width="40" height="40" onerror="this.hidden=true">
                                @endif
                            </span>
                            <span class="workspace-appointment-details">
                                <strong>{{ $reserva['cliente']['nome'] }}</strong>
                                <small>{{ $reserva['profissional']['nome'] }}</small>
                            </span>
                        </div>
                        <span class="workspace-status">{{ match ($reserva['status']) { 'confirmado' => 'Confirmado', 'cancelado' => 'Cancelado', 'finalizado' => 'Finalizado', default => 'Agendado' } }}</span>
                    </li>
                @empty
                    <li class="workspace-empty">Nenhum atendimento para hoje. Os novos agendamentos aparecerão aqui.</li>
                @endforelse
            </ul>
        @endif
    </section>
@endsection
