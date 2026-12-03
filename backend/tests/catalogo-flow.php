<?php

use Illuminate\Support\Facades\DB;

// Executado por accounts-smoke.php no mesmo esquema isolado e com sessões dos três perfis.
$servicosApi = '/api/v1/servicos';
$categoriasApi = '/api/v1/categorias-servicos';
$servicosWeb = '/painel/servicos';
$categoriasWeb = "$servicosWeb/categorias";
$json = static fn ($response): array => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);

foreach ([$servicosApi, $categoriasApi] as $url) {
    endpoint('GET', $url, 401);
    foreach ([$ana['access_token'], $professionalToken] as $token) {
        $permissoes = $json(endpoint('GET', $url, 200, bearer: $token))['permissoes'];
        check($permissoes['consultar'] && ! $permissoes['criar'] && ! $permissoes['editar']
            && ! ($permissoes['desativar'] ?? false), 'Profissional deve apenas consultar o catálogo.');
    }
    foreach ([$appToken, $receptionToken] as $token) {
        $permissoes = $json(endpoint('GET', $url, 200, bearer: $token))['permissoes'];
        check(! in_array(false, $permissoes, true), 'Admin e Recepção devem gerenciar o catálogo.');
    }
    endpoint('POST', $url, 403, ['nome' => 'Sem permissão'], $professionalToken);
}

$html = endpoint('GET', $servicosWeb, 200, browser: $appBrowser)->getContent();
checkActiveMenu($html, 'Serviços e categorias');
check(str_contains($html, 'Nenhum serviço ativo.') && str_contains($html, 'Novo serviço') && str_contains($html, '<table'),
    'A lista de serviços deve mostrar a tabela e seu estado vazio.');
$html = endpoint('GET', $categoriasWeb, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Nenhuma categoria de serviços cadastrada.'), 'A lista de categorias deve mostrar seu estado vazio.');

$categoria = $json(endpoint('POST', $categoriasApi, 201, ['nome' => 'Barba e cabelo', 'empresa_id' => $old, 'tipo' => 'produto'], $receptionToken));
$categoriaId = $categoria['id'];
$produtoId = DB::table('categorias')->insertGetId(['empresa_id' => $appCompany, 'tipo' => 'produto', 'nome' => 'Produtos de teste']);
$outraCategoria = $json(endpoint('POST', $categoriasApi, 201, ['nome' => 'Barba e cabelo'], $webToken))['id'];
endpoint('POST', $categoriasApi, 422, ['nome' => 'BARBA E CABELO'], $appToken);
endpoint('PUT', "$categoriasApi/$produtoId", 404, ['nome' => 'Inválida'], $appToken);
endpoint('PUT', "$categoriasApi/$outraCategoria", 404, ['nome' => 'Inválida'], $appToken);
endpoint('PUT', "$categoriasApi/$categoriaId", 403, ['nome' => 'Inválida'], $professionalToken);
check($json(endpoint('GET', "$categoriasApi?busca=CABELO", 200, bearer: $professionalToken))['categorias'] === [$categoria],
    'A busca de categorias deve ignorar caixa e restringir à empresa e ao tipo.');

$novo = "$servicosWeb/novo?busca=Barba&status=ativos";
$lista = "$servicosWeb?busca=Barba&status=ativos";
$html = endpoint('GET', $novo, 200, browser: $appBrowser)->getContent();
checkActiveMenu($html, 'Serviços e categorias');
check(str_contains($html, 'Barba e cabelo') && ! str_contains($html, 'Produtos de teste') && ! str_contains($html, '<table')
    && str_contains($html, 'href="http://localhost'.str_replace('&', '&amp;', $lista).'">Cancelar'),
    'O formulário deve mostrar a categoria da API e preservar filtros ao cancelar.');

$dados = ['nome' => 'Acabamento', 'categoria_id' => $categoriaId, 'duracao_minutos' => '25',
    'preco_base' => '30,05', 'observacoes' => 'Inclui toalha quente.'];
foreach ([
    'categoria_id' => [$produtoId, $outraCategoria, true, '1.0'],
    'duracao_minutos' => ['0', '-3', '2,5', '2147483648', true],
    'preco_base' => ['-1', '1,001', '1e2', '1000000000000.00', true, ['1']],
    'nome' => [''],
] as $campo => $invalidos) {
    foreach ($invalidos as $valor) {
        $erro = $json(endpoint('POST', $servicosApi, 422, [$campo => $valor] + $dados, $appToken));
        check(isset($erro['errors'][$campo]), 'A validação deve identificar o campo '.$campo.'.');
    }
}
$retorno = endpoint('POST', $lista, 302, openForm($novo, $appBrowser) + $dados, browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $lista), 'O cadastro web deve manter busca e filtro.');
foreach (['ACABA', 'CABELO'] as $busca) {
    $itens = $json(endpoint('GET', "$servicosApi?busca=$busca", 200, bearer: $professionalToken))['servicos'];
    check(count($itens) === 1 && $itens[0]['preco_base'] === '30.05' && $itens[0]['observacoes'] === $dados['observacoes'],
        'O app precisa buscar o serviço do painel e receber o preço exato como texto.');
}
$servicoId = $itens[0]['id'];
$extra = $json(endpoint('POST', $servicosApi, 201, ['nome' => 'Teste decimal', 'preco_base' => '999999999999.99'] + $dados, $appToken));
check($extra['preco_base'] === '999999999999.99', 'O limite do decimal deve ser transmitido sem arredondamento.');
check($json(endpoint('GET', "$servicosApi?empresa_id=$appCompany", 200, bearer: $webToken))['servicos'] === [],
    'A consulta de serviços cruzou empresas.');

endpoint('PUT', "$servicosApi/$servicoId", 404, $dados, $webToken);
endpoint('PATCH', "$servicosApi/$servicoId/status", 404, ['ativo' => false], $webToken);
endpoint('PUT', "$servicosApi/$servicoId", 403, $dados, $professionalToken);
endpoint('PATCH', "$servicosApi/$servicoId/status", 403, ['ativo' => false], $professionalToken);
endpoint('GET', "$servicosWeb/$servicoId/editar", 404, browser: $browser);

$html = endpoint('GET', $lista, 200, browser: $limitedBrowser)->getContent();
check(str_contains($html, 'Acabamento') && ! str_contains($html, 'Novo serviço') && ! str_contains($html, 'Desativar Acabamento'),
    'O profissional deve visualizar a lista sem ações de gestão.');
endpoint('GET', "$servicosWeb/$servicoId/editar", 403, browser: $limitedBrowser);
endpoint('GET', "$categoriasWeb/$categoriaId/editar", 403, browser: $limitedBrowser);

$agendamento = DB::table('agendamentos')->insertGetId([
    'empresa_id' => $appCompany, 'cliente_id' => $clienteId, 'profissional_id' => $existing,
    'inicio' => $day.'T10:00:00-03:00', 'fim' => $day.'T10:25:00-03:00',
]);
DB::table('agendamento_servicos')->insert([
    'empresa_id' => $appCompany, 'agendamento_id' => $agendamento, 'servico_id' => $servicoId,
    'preco_estimado' => '30.05', 'duracao_minutos' => 25,
]);
$comanda = DB::table('comandas')->insertGetId(['empresa_id' => $appCompany, 'cliente_id' => $clienteId, 'data_operacao' => $day]);
DB::table('comanda_itens')->insert([
    'empresa_id' => $appCompany, 'comanda_id' => $comanda, 'servico_id' => $servicoId,
    'descricao' => 'Acabamento', 'preco_unitario' => '28.90',
]);

$edicao = "$servicosWeb/$servicoId/editar?busca=Barba&status=ativos";
$atualizacao = "$servicosWeb/$servicoId?busca=Barba&status=ativos";
$retorno = endpoint('POST', $atualizacao, 302, openForm($edicao, $appBrowser) + [
    '_method' => 'PUT', 'preco_base' => '40,789', 'nome' => 'Acabamento atualizado',
] + $dados, browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $edicao), 'A validação web deve retornar ao mesmo formulário.');
$html = endpoint('GET', $edicao, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Acabamento atualizado') && str_contains($html, '40,789') && str_contains($html, 'id="erro-preco"'),
    'A validação deve preservar o rascunho e mostrar o erro junto ao preço.');
$retorno = endpoint('POST', $atualizacao, 302, openForm($edicao, $appBrowser) + [
    '_method' => 'PUT', 'preco_base' => '40,78', 'duracao_minutos' => '30',
] + $dados, browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $lista), 'A edição web deve retornar à lista filtrada.');
$itens = $json(endpoint('GET', "$servicosApi?busca=Acabamento", 200, bearer: $receptionToken))['servicos'];
check($itens[0]['preco_base'] === '40.78' && $itens[0]['duracao_minutos'] === 30, 'A edição web deve aparecer no app.');

endpoint('PUT', "$servicosApi/$servicoId", 200, ['nome' => 'Acabamento do app', 'preco_base' => '45.00'] + $dados, $receptionToken);
$html = endpoint('GET', $lista, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Acabamento do app') && str_contains($html, 'R$ 45,00'), 'A edição do app deve aparecer no painel.');

$edicaoCategoria = "$categoriasWeb/$categoriaId/editar?busca=Barba";
$retorno = endpoint('POST', "$categoriasWeb/$categoriaId?busca=Barba", 302, openForm($edicaoCategoria, $appBrowser) + [
    '_method' => 'PUT', 'nome' => 'Tratamentos de barba',
], browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), "$categoriasWeb?busca=Barba"), 'A renomeação deve preservar a busca.');
$itens = $json(endpoint('GET', "$servicosApi?busca=Tratamentos", 200, bearer: $professionalToken))['servicos'];
check($itens[0]['categoria_nome'] === 'Tratamentos de barba', 'O app deve mostrar o novo nome da categoria no serviço.');
endpoint('PUT', "$categoriasApi/$categoriaId", 200, ['nome' => 'Barba premium'], $receptionToken);
check(str_contains(endpoint('GET', $lista, 200, browser: $appBrowser)->getContent(), 'Barba premium'),
    'A renomeação do app deve aparecer no painel.');

endpoint('PATCH', "$servicosApi/$servicoId/status", 204, ['ativo' => false], $receptionToken);
check($json(endpoint('GET', "$servicosApi?busca=Acabamento", 200, bearer: $appToken))['servicos'] === [], 'O filtro padrão deve listar somente ativos.');
$inativos = "$servicosWeb?busca=Acabamento&status=inativos";
$html = endpoint('GET', $inativos, 200, browser: $appBrowser)->getContent();
check(str_contains($html, 'Reativar Acabamento do app'), 'O filtro web deve mostrar serviços inativos.');
$retorno = endpoint('POST', "$servicosWeb/$servicoId/status?busca=Acabamento&status=inativos", 302,
    openForm($inativos, $appBrowser) + ['_method' => 'PATCH', 'ativo' => '1'], browser: $appBrowser);
check(str_ends_with($retorno->headers->get('Location'), $inativos), 'A reativação deve preservar os filtros.');
check(DB::table('servicos')->find($servicoId)->ativo === true, 'A reativação deve conservar o serviço.');
$reserva = DB::table('agendamento_servicos')->where('servico_id', $servicoId)->first();
$venda = DB::table('comanda_itens')->where('servico_id', $servicoId)->first();
check($reserva->preco_estimado === '30.05' && $reserva->duracao_minutos === 25 && $venda->preco_unitario === '28.90',
    'Alterar e desativar o serviço deve preservar os valores já registrados na reserva e na comanda.');

// O esquema legado permitia que um serviço apontasse para uma categoria de produto da própria empresa.
DB::table('servicos')->where('id', $extra['id'])->update(['categoria_id' => $produtoId]);
$legado = $json(endpoint('GET', "$servicosApi?busca=Teste", 200, bearer: $appToken))['servicos'];
check(count($legado) === 1 && $legado[0]['categoria_nome'] === null, 'O serviço legado deve ficar visível sem expor a categoria de produto.');
