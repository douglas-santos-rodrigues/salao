@extends('layout')
@section('title', $cliente ? 'Editar cliente' : 'Novo cliente')
@section('workspace', '1')
@section('content')
    @php
        $valor = function (string $campo) use ($cliente): string {
            $entrada = old($campo, $cliente->{$campo} ?? '');

            return is_scalar($entrada) ? (string) $entrada : '';
        };
    @endphp
    <div class="workspace-heading">
        <h1>{{ $cliente ? 'Editar cliente' : 'Novo cliente' }}</h1>
    </div>
    <section aria-label="Formulário de cliente">
        <form class="workspace-record-form" method="post" action="{{ $cliente
            ? route('painel.clientes.atualizar', ['id' => $cliente->id] + $filtros)
            : route('painel.clientes.criar', $filtros) }}">
            @csrf
            @if($cliente) @method('PUT') @endif
            <fieldset>
                <legend>Dados do cliente</legend>
                <div class="workspace-record-fields">
                    <label class="workspace-record-wide">Nome
                        <input name="nome" autocomplete="section-cliente name" value="{{ $valor('nome') }}" required maxlength="255"
                               @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
                        @error('nome')<small id="erro-nome" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>Telefone
                        <input name="telefone" type="tel" autocomplete="section-cliente tel" value="{{ $valor('telefone') }}" maxlength="40"
                               @error('telefone') aria-invalid="true" aria-describedby="erro-telefone" @enderror>
                        @error('telefone')<small id="erro-telefone" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>E-mail
                        <input name="email" type="email" autocomplete="section-cliente email" value="{{ $valor('email') }}" maxlength="254"
                               @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
                        @error('email')<small id="erro-email" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>Dia do aniversário
                        <input name="aniversario_dia" type="number" min="1" max="31" value="{{ $valor('aniversario_dia') }}"
                               @error('aniversario_dia') aria-invalid="true" aria-describedby="erro-aniversario-dia" @enderror>
                        @error('aniversario_dia')<small id="erro-aniversario-dia" class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>Mês do aniversário
                        <input name="aniversario_mes" type="number" min="1" max="12" value="{{ $valor('aniversario_mes') }}"
                               @error('aniversario_mes') aria-invalid="true" aria-describedby="erro-aniversario-mes" @enderror>
                        @error('aniversario_mes')<small id="erro-aniversario-mes" class="field-error">{{ $message }}</small>@enderror
                    </label>
                </div>
            </fieldset>
            <fieldset>
                <legend>Observações</legend>
                <label>
                    <textarea name="observacoes" aria-label="Observações" maxlength="5000"
                              @error('observacoes') aria-invalid="true" aria-describedby="erro-observacoes" @enderror>{{ $valor('observacoes') }}</textarea>
                    @error('observacoes')<small id="erro-observacoes" class="field-error">{{ $message }}</small>@enderror
                </label>
            </fieldset>
            <div class="workspace-record-actions">
                <button type="submit">{{ $cliente ? 'Salvar alterações' : 'Cadastrar cliente' }}</button>
                <a class="workspace-button button-secondary" href="{{ route('painel.clientes', $filtros) }}">Cancelar</a>
            </div>
        </form>
    </section>
@endsection
