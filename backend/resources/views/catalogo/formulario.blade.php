@extends('layout')
@php
    $titulo = $servicos ? ($registro ? 'Editar serviço' : 'Novo serviço')
        : ($registro ? 'Renomear categoria' : 'Nova categoria');
    $valor = function (string $campo) use ($registro): string {
        $entrada = old($campo, $registro->{$campo} ?? '');

        return is_scalar($entrada) ? (string) $entrada : '';
    };
@endphp
@section('title', $titulo)
@section('workspace', '1')
@section('content')
    <div class="workspace-heading"><h1>{{ $titulo }}</h1></div>
    <form class="workspace-record-form" method="post" action="{{ $registro
        ? route($rota.'.atualizar', ['id' => $registro->id] + $filtros)
        : route($rota.'.criar', $filtros) }}">
        @csrf
        @if($registro) @method('PUT') @endif
        <fieldset>
            <legend>{{ $servicos ? 'Dados do serviço' : 'Dados da categoria' }}</legend>
            <div class="workspace-record-fields">
                <label class="workspace-record-wide">Nome
                    <input name="nome" value="{{ $valor('nome') }}" required maxlength="255"
                           @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
                    @error('nome')<small id="erro-nome" class="field-error">{{ $message }}</small>@enderror
                </label>
                @if($servicos)
                    <label class="workspace-record-wide">Categoria
                        <select name="categoria_id" required @error('categoria_id') aria-invalid="true" aria-describedby="erro-categoria" @enderror>
                            <option value="">Selecione uma categoria</option>
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected((string) $categoria->id === $valor('categoria_id'))>{{ $categoria->nome }}</option>
                            @endforeach
                        </select>
                        @error('categoria_id')<small id="erro-categoria" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    @if($categorias->isEmpty())
                        <p class="workspace-record-wide">Cadastre uma categoria na <a href="{{ route('painel.servicos.categorias') }}">lista de categorias</a> para continuar.</p>
                    @endif
                    <label>Duração (minutos)
                        <input name="duracao_minutos" type="number" min="1" max="2147483647" value="{{ $valor('duracao_minutos') }}" required
                               @error('duracao_minutos') aria-invalid="true" aria-describedby="erro-duracao" @enderror>
                        @error('duracao_minutos')<small id="erro-duracao" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>Preço a partir de (R$)
                        <input name="preco_base" inputmode="decimal" value="{{ $valor('preco_base') }}" maxlength="15" required
                               @error('preco_base') aria-invalid="true" aria-describedby="erro-preco" @enderror>
                        @error('preco_base')<small id="erro-preco" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="workspace-record-wide">Observações
                        <textarea name="observacoes" maxlength="5000"
                                  @error('observacoes') aria-invalid="true" aria-describedby="erro-observacoes" @enderror>{{ $valor('observacoes') }}</textarea>
                        @error('observacoes')<small id="erro-observacoes" class="field-error">{{ $message }}</small>@enderror
                    </label>
                @endif
            </div>
        </fieldset>
        <div class="workspace-record-actions">
            <button type="submit" @disabled($servicos && $categorias->isEmpty())>{{ $registro ? 'Salvar alterações' : 'Cadastrar' }}</button>
            <a class="workspace-button button-secondary" href="{{ route($rota, $filtros) }}">Cancelar</a>
        </div>
    </form>
@endsection
