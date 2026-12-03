@extends('layout')
@section('title', 'Serviços e categorias')
@section('workspace', '1')
@section('content')
    @php
        $titulo = $servicos ? 'Serviços' : 'Categorias de serviços';
        $edita = $permissoes['editar'];
        $mudaStatus = $permissoes['desativar'] ?? false;
        $inativos = ($filtros['status'] ?? null) === 'inativos';
    @endphp
    <div class="workspace-heading"><h1>Serviços e categorias</h1></div>
    @if($outraListaDisponivel)
        <nav class="workspace-table-actions" aria-label="Catálogo de serviços">
            <a class="workspace-button {{ $servicos ? '' : 'button-secondary' }}" href="{{ route('painel.servicos') }}"
               @if($servicos) aria-current="page" @endif>Serviços</a>
            <a class="workspace-button {{ $servicos ? 'button-secondary' : '' }}" href="{{ route('painel.servicos.categorias') }}"
               @unless($servicos) aria-current="page" @endunless>Categorias</a>
        </nav>
    @endif

    <section class="workspace-table-panel" aria-labelledby="lista-catalogo">
        <div class="workspace-table-toolbar">
            <h2 id="lista-catalogo">{{ $titulo }}</h2>
            <div class="workspace-table-controls">
                <form method="get" action="{{ route($rota) }}">
                    <label class="workspace-search">
                        <span aria-hidden="true"></span>
                        <input type="search" name="busca" aria-label="{{ $servicos ? 'Buscar por nome ou categoria' : 'Buscar categoria por nome' }}"
                               placeholder="{{ $servicos ? 'Nome ou categoria' : 'Nome da categoria' }}" value="{{ $filtros['busca'] ?? '' }}" maxlength="255">
                    </label>
                    @if($servicos)
                        <select name="status" aria-label="Status dos serviços">
                            <option value="ativos" @selected(!$inativos)>Ativos</option>
                            <option value="inativos" @selected($inativos)>Inativos</option>
                        </select>
                    @endif
                    <button type="submit" class="button-secondary">Buscar</button>
                </form>
                @if($permissoes['criar'])
                    <a class="workspace-button" href="{{ route($rota.'.novo', $filtros) }}">{{ $servicos ? 'Novo serviço' : 'Nova categoria' }}</a>
                @endif
            </div>
        </div>
        <div class="workspace-table-scroll" role="region" aria-labelledby="lista-catalogo" tabindex="0">
            <table class="workspace-data-table" aria-labelledby="lista-catalogo">
                <thead><tr>
                    <th scope="col">{{ $servicos ? 'Serviço' : 'Categoria' }}</th>
                    @if($servicos)
                        <th scope="col">Categoria</th>
                        <th scope="col">Duração</th>
                        <th scope="col">A partir de</th>
                        <th scope="col">Status</th>
                    @endif
                    @if($edita || $mudaStatus)<th scope="col">Ações</th>@endif
                </tr></thead>
                <tbody>
                    @forelse($registros as $registro)
                        <tr>
                            <th scope="row">
                                <div class="workspace-table-identity">
                                    <span class="workspace-table-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($registro->nome, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $registro->nome }}</strong>
                                        @if($servicos && $registro->observacoes)<small>{{ $registro->observacoes }}</small>@endif
                                    </div>
                                </div>
                            </th>
                            @if($servicos)
                                <td>{{ $registro->categoria_nome ?? '—' }}</td>
                                <td>{{ $registro->duracao_minutos }} min</td>
                                <td>R$ {{ str_replace('.', ',', $registro->preco_base) }}</td>
                                <td><span @class(['workspace-status', 'workspace-status-inactive' => !$registro->ativo])>{{ $registro->ativo ? 'Ativo' : 'Inativo' }}</span></td>
                            @endif
                            @if($edita || $mudaStatus)
                                <td>
                                    <div class="workspace-table-actions">
                                        @if($edita)
                                            <a class="workspace-button button-secondary"
                                               href="{{ route($rota.'.editar', ['id' => $registro->id] + $filtros) }}"
                                               aria-label="{{ $servicos ? 'Editar' : 'Renomear' }} {{ $registro->nome }}">{{ $servicos ? 'Editar' : 'Renomear' }}</a>
                                        @endif
                                        @if($mudaStatus)
                                            <form method="post" action="{{ route($rota.'.status', ['id' => $registro->id] + $filtros) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="ativo" value="{{ $registro->ativo ? '0' : '1' }}">
                                                <button type="submit" class="button-secondary" aria-label="{{ $registro->ativo ? 'Desativar' : 'Reativar' }} {{ $registro->nome }}">
                                                    {{ $registro->ativo ? 'Desativar' : 'Reativar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($servicos ? 5 : 1) + (int) ($edita || $mudaStatus) }}" class="workspace-empty">
                                @if(($filtros['busca'] ?? '') !== '')
                                    {{ $servicos ? 'Nenhum serviço encontrado.' : 'Nenhuma categoria encontrada.' }}
                                @elseif($servicos)
                                    {{ $inativos ? 'Nenhum serviço inativo.' : 'Nenhum serviço ativo.' }}
                                @else
                                    Nenhuma categoria de serviços cadastrada.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
