@extends('layout')
@section('title', 'Clientes')
@section('workspace', '1')
@section('content')
    <div class="workspace-heading"><h1>Clientes</h1></div>

    <section class="workspace-table-panel" aria-labelledby="lista-clientes">
        <div class="workspace-table-toolbar">
            <h2 id="lista-clientes">Lista de clientes</h2>
            <div class="workspace-table-controls">
                <form method="get" action="{{ route('painel.clientes') }}">
                    <label class="workspace-search">
                        <span aria-hidden="true"></span>
                        <input type="search" name="busca" aria-label="Buscar por nome, telefone ou e-mail"
                               placeholder="Nome, telefone ou e-mail" value="{{ $filtros['busca'] }}" maxlength="255">
                    </label>
                    <select name="status" aria-label="Status dos clientes">
                        <option value="ativos" @selected($filtros['status'] !== 'inativos')>Ativos</option>
                        <option value="inativos" @selected($filtros['status'] === 'inativos')>Inativos</option>
                    </select>
                    <button type="submit" class="button-secondary">Buscar</button>
                </form>
                @if($podeCriar)
                    <a class="workspace-button" href="{{ route('painel.clientes.novo', $filtros) }}">Novo cliente</a>
                @endif
            </div>
        </div>
        <div class="workspace-table-scroll" role="region" aria-labelledby="lista-clientes" tabindex="0">
            <table class="workspace-data-table" aria-labelledby="lista-clientes">
                <thead>
                    <tr>
                        <th scope="col">Cliente</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">Aniversário</th>
                        <th scope="col">Status</th>
                        @if($podeEditar || $podeMudarStatus)<th scope="col">Ações</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($clientes as $cliente)
                        <tr>
                            <th scope="row">
                                <div class="workspace-table-identity">
                                    <span class="workspace-table-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($cliente->nome, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $cliente->nome }}</strong>
                                        @if($cliente->email)<small>{{ $cliente->email }}</small>@endif
                                    </div>
                                </div>
                            </th>
                            <td>{{ $cliente->telefone ?? '—' }}</td>
                            <td>{{ $cliente->aniversario_dia ? sprintf('%02d/%02d', $cliente->aniversario_dia, $cliente->aniversario_mes) : '—' }}</td>
                            <td><span @class(['workspace-status', 'workspace-status-inactive' => !$cliente->ativo])>{{ $cliente->ativo ? 'Ativo' : 'Inativo' }}</span></td>
                            @if($podeEditar || $podeMudarStatus)
                                <td>
                                    <div class="workspace-table-actions">
                                        @if($podeEditar)
                                            <a class="workspace-button button-secondary"
                                               href="{{ route('painel.clientes.editar', ['id' => $cliente->id] + $filtros) }}"
                                               aria-label="Editar {{ $cliente->nome }}">Editar</a>
                                        @endif
                                        @if($podeMudarStatus)
                                            <form method="post" action="{{ route('painel.clientes.status', ['id' => $cliente->id] + $filtros) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="ativo" value="{{ $cliente->ativo ? '0' : '1' }}">
                                                <button type="submit" class="button-secondary"
                                                        aria-label="{{ $cliente->ativo ? 'Desativar' : 'Reativar' }} {{ $cliente->nome }}">
                                                    {{ $cliente->ativo ? 'Desativar' : 'Reativar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $podeEditar || $podeMudarStatus ? 5 : 4 }}" class="workspace-empty">
                                <span>
                                    @if(($filtros['busca'] ?? '') !== '') Nenhum cliente encontrado.
                                    @elseif($filtros['status'] === 'inativos') Nenhum cliente inativo.
                                    @else Nenhum cliente ativo.
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
