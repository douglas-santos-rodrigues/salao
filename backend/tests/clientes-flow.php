<?php

// Executado por accounts-smoke.php com sessões reais e banco isolado.
$clientesApi = '/api/v1/clientes';
$clientesWeb = '/painel/clientes';
$novoWeb = "$clientesWeb/novo";
$dadosCliente = [
    'nome' => 'Maria do Nascimento', 'telefone' => '(11) 98765-4321', 'email' => 'maria@example.com',
    'aniversario_dia' => '29', 'aniversario_mes' => '02', 'observacoes' => 'Prefere a manhã.',
];

endpoint('GET', $clientesApi, 401);
foreach ([$ana, $bruno] as $demo) {
    endpoint('GET', $clientesApi, 200, bearer: $demo['access_token']);
}
endpoint('PATCH', "$clientesApi/$client/status", 204, ['ativo' => false], $ana['access_token']);
$agenda = endpoint('GET', '/api/v1/agenda', 200, bearer: $ana['access_token']);
check(json_decode($agenda->getContent(), true)['agendamentos'][0]['cliente']['id'] === $client,
    'Desativar o cliente não pode remover seu vínculo com a agenda.');
endpoint('PATCH', "$clientesApi/$client/status", 204, ['ativo' => true], $ana['access_token']);
$vazia = endpoint('GET', $clientesWeb, 200, browser: $appBrowser);
checkActiveMenu($vazia->getContent(), 'Clientes');
check(str_contains($vazia->getContent(), 'Nenhum cliente ativo.'), 'O painel precisa mostrar o estado vazio.');
check(str_contains($vazia->getContent(), 'href="http://localhost'.$novoWeb.'"')
    && ! str_contains($vazia->getContent(), 'name="nome"'), 'A listagem deve abrir separada do formulário.');
$cadastroHtml = endpoint('GET', $novoWeb.'?busca=Maria&status=inativos', 200, browser: $appBrowser)->getContent();
checkActiveMenu($cadastroHtml, 'Clientes');
check(str_contains($cadastroHtml, 'name="nome"') && ! str_contains($cadastroHtml, '<table')
    && str_contains($cadastroHtml, 'href="http://localhost'.$clientesWeb.'?busca=Maria&amp;status=inativos">Cancelar'),
    'O cadastro deve abrir em página própria e preservar os filtros ao cancelar.');

$resposta = endpoint('POST', $clientesApi, 201, $dadosCliente + ['empresa_id' => $old, 'ativo' => false], $appToken);
$novoCliente = json_decode($resposta->getContent(), true, flags: JSON_THROW_ON_ERROR);
$clienteId = $novoCliente['id'];
check($novoCliente['telefone'] === '+5511987654321' && $novoCliente['ativo'] === true
    && $novoCliente['aniversario_dia'] === 29 && $novoCliente['aniversario_mes'] === 2,
    'Telefone, aniversário ou status inicial inválido.');

foreach (['maria do nas', '98765-4321', 'MARIA@EXAMPLE.COM'] as $busca) {
    $resposta = endpoint('GET', $clientesApi.'?busca='.rawurlencode($busca), 200, bearer: $professionalToken);
    check(array_column(json_decode($resposta->getContent(), true)['clientes'], 'id') === [$clienteId],
        'A busca deve encontrar o cliente por '.$busca.'.');
}
$resultado = endpoint('GET', $clientesApi.'?empresa_id='.$appCompany, 200, bearer: $webToken);
check(json_decode($resultado->getContent(), true)['clientes'] === [], 'A consulta cruzou empresas.');
endpoint('PUT', "$clientesApi/$clienteId", 404, $dadosCliente, $webToken);
endpoint('PATCH', "$clientesApi/$clienteId/status", 404, ['ativo' => false], $webToken);
endpoint('GET', "$clientesWeb/$clienteId/editar", 404, browser: $browser);

foreach ([
    ['nome' => ''], ['telefone' => 'abc'], ['email' => 'inválido'],
    ['aniversario_dia' => '30'], ['aniversario_mes' => null], ['aniversario_mes' => '13'],
    ['aniversario_dia' => true], ['aniversario_dia' => 1.5],
] as $invalido) {
    endpoint('POST', $clientesApi, 422, $invalido + $dadosCliente, $appToken);
}
endpoint('PATCH', "$clientesApi/$clienteId/status", 422, ['ativo' => 'inválido'], $appToken);
endpoint('POST', $clientesApi, 422, ['telefone' => '+55 11 98765-4321'] + $dadosCliente, $appToken);
endpoint('POST', $clientesApi, 201, $dadosCliente, $webToken);
DB::table('configuracoes')->where('empresa_id', $appCompany)->update(['celular_repetido' => true]);
$resposta = endpoint('POST', $clientesApi, 201, ['nome' => 'Outra Maria'] + $dadosCliente, $receptionToken);
$duplicado = json_decode($resposta->getContent(), true);
check($duplicado['id'] !== $clienteId && $duplicado['telefone'] === $novoCliente['telefone'],
    'Telefone repetido permitido deve criar outro registro.');

$edicao = "$clientesWeb/$clienteId/editar?busca=Maria&status=ativos";
$atualizacao = "$clientesWeb/$clienteId?busca=Maria&status=ativos";
$listaFiltrada = "$clientesWeb?busca=Maria&status=ativos";
$html = endpoint('GET', $listaFiltrada, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'href="http://localhost'.str_replace('&', '&amp;', $edicao).'"')
    && str_contains($html, '29/02'), 'A tabela deve encaminhar à edição com os filtros e exibir o aniversário.');
$html = endpoint('GET', $edicao, 200, browser: $appBrowser)->getContent();
checkActiveMenu($html, 'Clientes');
check(str_contains($html, 'Maria do Nascimento') && str_contains($html, 'Prefere a manhã.') && ! str_contains($html, '<table'),
    'O painel não abriu os dados criados pelo app em um formulário separado.');
$erroEdicao = endpoint('POST', $atualizacao, 302, openForm($edicao, $appBrowser) + [
    '_method' => 'PUT', 'nome' => 'Maria Teste', 'aniversario_dia' => '31', 'aniversario_mes' => '02',
], browser: $appBrowser);
check(str_ends_with($erroEdicao->headers->get('Location'), $edicao), 'Um erro precisa retornar à página de edição.');
$html = endpoint('GET', $edicao, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'value="Maria Teste"') && str_contains($html, 'id="erro-aniversario-dia"'),
    'A edição precisa manter os dados enviados e mostrar o erro junto ao campo.');
$retorno = endpoint('POST', $atualizacao, 302, openForm($edicao, $appBrowser) + [
    '_method' => 'PUT', 'nome' => 'Maria Lopes', 'aniversario_dia' => '08', 'aniversario_mes' => '09',
] + $dadosCliente, browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $listaFiltrada), 'Salvar a edição deve preservar os filtros.');
$edicaoWeb = DB::table('clientes')->find($clienteId);
check($edicaoWeb->nome === 'Maria Lopes' && $edicaoWeb->aniversario_dia === 8 && $edicaoWeb->aniversario_mes === 9,
    'A edição web não foi salva no cadastro compartilhado.');
endpoint('PUT', "$clientesApi/$clienteId", 200, ['nome' => 'Maria Atualizada'], $professionalToken);
$html = endpoint('GET', $clientesWeb.'?busca=Atualizada', 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Maria Atualizada'), 'O painel não mostrou a edição do app.');

endpoint('PATCH', "$clientesApi/$clienteId/status", 204, ['ativo' => false], $receptionToken);
check(DB::table('clientes')->find($clienteId)->ativo === false, 'Desativar precisa preservar o registro.');
$resposta = endpoint('GET', $clientesApi.'?busca=Atualizada', 200, bearer: $appToken);
check(json_decode($resposta->getContent(), true)['clientes'] === [], 'A lista padrão mostrou um cliente inativo.');
$inativosWeb = $clientesWeb.'?status=inativos';
$html = endpoint('GET', $inativosWeb, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Reativar Maria Atualizada'), 'O painel não mostra a opção de reativar.');
endpoint('POST', "$clientesWeb/$clienteId/status?status=inativos", 302, openForm($inativosWeb, $appBrowser) + [
    '_method' => 'PATCH', 'ativo' => '1',
], browser: $appBrowser);
check(DB::table('clientes')->find($clienteId)->ativo === true, 'A reativação pelo painel falhou.');

$retorno = endpoint('POST', $clientesWeb, 302, openForm($novoWeb, $appBrowser) + ['nome' => ['inválido']], browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $novoWeb), 'Erro no cadastro precisa voltar ao formulário.');
$erroWeb = endpoint('GET', $novoWeb, 200, browser: $appBrowser);
check(str_contains($erroWeb->getContent(), 'Informe um texto válido.'), 'O painel não apresentou o erro de validação.');
$resposta = endpoint('GET', $clientesWeb.'?busca[]=a', 302, browser: $appBrowser);
check(str_ends_with($resposta->headers->get('Location'), $clientesWeb), 'Filtro inválido precisa voltar à lista.');
$retorno = endpoint('POST', $clientesWeb.'?busca=Maria&status=inativos', 302, openForm($novoWeb, $appBrowser) + [
    'nome' => 'Cliente do painel',
], browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $clientesWeb), 'Criar deve abrir a lista padrão.');
$resposta = endpoint('GET', $clientesApi.'?busca=Cliente+do+painel', 200, bearer: $receptionToken);
check(count(json_decode($resposta->getContent(), true)['clientes']) === 1, 'O app não encontrou o cadastro feito no painel.');

DB::table('permissoes_perfil')->where('empresa_id', $appCompany)->where('recurso', 'clientes')
    ->where('perfil_id', DB::table('perfis')->where('empresa_id', $appCompany)->where('nome', 'gestor')->value('id'))
    ->update(['alcance' => 'nenhum']);
endpoint('GET', $clientesApi, 403, bearer: $appToken);
endpoint('GET', $novoWeb, 403, browser: $appBrowser);
endpoint('GET', $edicao, 403, browser: $appBrowser);
endpoint('POST', $clientesApi, 403, $dadosCliente, $appToken);
endpoint('PUT', "$clientesApi/$clienteId", 403, $dadosCliente, $appToken);
endpoint('PATCH', "$clientesApi/$clienteId/status", 403, ['ativo' => false], $appToken);
