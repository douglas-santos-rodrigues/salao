@extends('layout')
@section('title','Equipe e acessos')
@section('workspace','1')
@section('content')
@php $perfis=['gestor'=>'Admin','profissional'=>'Profissional','recepcionista'=>'Recepção']; @endphp
<div class="workspace-heading"><h1>Equipe e acessos</h1></div>
<section class="workspace-table-panel">
<div class="workspace-table-toolbar"><h2>Lista da equipe</h2><div class="workspace-table-controls">
<form method="get" action="{{ route('equipe') }}">
<label class="workspace-search"><input type="search" name="busca" aria-label="Buscar por nome, e-mail ou celular" placeholder="Nome, e-mail ou celular" maxlength="255" value="{{ $filtros['busca'] }}"></label>
<select name="perfil" aria-label="Perfil"><option value="">Todos os perfis</option>@foreach($perfis as $key=>$label)<option value="{{ $key }}" @selected($filtros['perfil']===$key)>{{ $label }}</option>@endforeach</select>
<select name="status" aria-label="Status"><option value="ativos" @selected($filtros['status']==='ativos')>Ativos</option><option value="inativos" @selected($filtros['status']==='inativos')>Inativos</option><option value="todos" @selected($filtros['status']==='todos')>Todos</option></select><button class="button-secondary">Buscar</button>
</form><a class="workspace-button" href="{{ route('equipe.novo',$filtros) }}">Novo acesso</a></div></div>
<div class="workspace-table-scroll" role="region" aria-label="Contas da equipe" tabindex="0"><table class="workspace-data-table"><thead><tr><th>Pessoa</th><th>Celular</th><th>Perfil</th><th>Status</th><th>Ações</th></tr></thead><tbody>
@forelse($contas as $conta)
<tr data-edit="{{ route('equipe.editar',['id'=>$conta->id]+$filtros) }}">
<th scope="row"><a style="text-decoration:none;color:inherit" class="workspace-table-identity" href="{{ route('equipe.editar',['id'=>$conta->id]+$filtros) }}">
@if($conta->foto_url)<img src="{{ route('equipe.foto',$conta->id) }}" alt="" width="40" height="40" style="border-radius:50%;object-fit:cover">@else<span class="workspace-table-initial">{{ mb_strtoupper(mb_substr($conta->nome,0,1)) }}</span>@endif
<div><strong>{{ $conta->nome }}</strong><small>{{ $conta->email }}</small></div></a></th>
<td>{{ $conta->telefone ?? '—' }}</td><td>{{ $perfis[$conta->perfil] ?? $conta->perfil }}</td><td><span @class(['workspace-status','workspace-status-inactive'=>!$conta->ativo])>{{ $conta->ativo?'Ativo':'Inativo' }}</span></td>
<td><a class="workspace-button button-secondary" aria-label="Editar {{ $conta->nome }}" href="{{ route('equipe.editar',['id'=>$conta->id]+$filtros) }}">Editar</a></td></tr>
@empty<tr><td colspan="5" class="workspace-empty">Nenhum acesso encontrado para estes filtros.</td></tr>@endforelse
</tbody></table></div></section>
<script>document.querySelectorAll('[data-edit]').forEach(row=>{row.style.cursor='pointer';row.addEventListener('click',event=>{if(!event.target.closest('a,button,input,select')&&!window.getSelection().toString())window.location.href=row.dataset.edit;});});</script>
@endsection
