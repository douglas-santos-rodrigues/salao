<?php

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$console = $app->make(ConsoleKernel::class);
$console->bootstrap();
if (! $app->environment(['local', 'testing']) || config('database.default') !== 'pgsql') {
    throw new RuntimeException('Use PostgreSQL em ambiente local ou de teste.');
}

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function checkActiveMenu(string $html, string $label): void
{
    preg_match_all('/<nav aria-label="Menu do painel">.*?<\/nav>/s', $html, $menus);
    preg_match_all('/<a\b[^>]*\baria-current="page"[^>]*>/', implode('', $menus[0]), $links);
    check(count($links[0]) === 2, 'Cada versão do menu deve ter um único item ativo.');
    foreach ($links[0] as $link) {
        check(str_contains($link, 'aria-label="'.$label.'"'), 'O item ativo no menu deve ser '.$label.'.');
    }
}

function endpoint(string $method, string $path, int $status, array $data = [], ?string $bearer = null, ?array &$browser = null, array $files = []): Response
{
    global $app;
    Auth::forgetGuards();
    Auth::shouldUse('web');
    $app['session']->driver()->flush();
    static $requestNumber = 0;
    $server = ['HTTP_REFERER' => 'http://localhost'.$path, 'REMOTE_ADDR' => '192.0.2.'.++$requestNumber];
    if ($browser === null) {
        $server['HTTP_ACCEPT'] = 'application/json';
    }
    if ($bearer) {
        $server['HTTP_AUTHORIZATION'] = 'Bearer '.$bearer;
    }
    $request = Request::create($path, $method, $data, $browser['cookies'] ?? [], $files, $server);
    $kernel = $app->make(HttpKernel::class);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    check($response->getStatusCode() === $status, "$method $path esperava $status, recebeu ".$response->getStatusCode());
    if ($browser !== null) {
        foreach ($response->headers->getCookies() as $cookie) {
            $browser['cookies'][$cookie->getName()] = $cookie->getValue();
        }
    }

    return $response;
}

function openForm(string $path, array &$browser): array
{
    $response = endpoint('GET', $path, 200, browser: $browser);
    preg_match('/name="_token" value="([^"]+)"/', $response->getContent(), $matches);
    check(isset($matches[1]), 'Formulário sem token CSRF.');

    return ['_token' => $matches[1]];
}

function login(string $email, string $password, int $status = 200): array
{
    $response = endpoint('POST', '/api/v1/login', $status, ['email' => $email, 'senha' => $password]);

    return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
}

function runMail(string $route, bool $fail = false): ?string
{
    $queue = app('queue')->connection('database');
    $job = $queue->pop('default');
    check($job !== null, 'A fila precisa conter o envio de e-mail.');
    if ($fail) {
        config(['mail.default' => 'transporte-inexistente']);
        try {
            $job->fire();
            throw new LogicException('O transporte inválido deveria falhar.');
        } catch (InvalidArgumentException $error) {
            $job->fail($error);
        } finally {
            config(['mail.default' => 'array']);
        }

        return null;
    }
    $transport = Mail::mailer('array')->getSymfonyTransport();
    $transport->flush();
    $job->fire();
    $job->delete();
    $sent = $transport->messages()->last();
    if ($sent === null) {
        return null;
    }
    preg_match('~/'.$route.'/[a-f0-9]{64}~', $sent->getOriginalMessage()->getTextBody(), $matches);
    check(isset($matches[0]), 'O e-mail precisa conter o link web.');

    return $matches[0];
}

$schema = 'teste_contas_'.bin2hex(random_bytes(6));
$exit = 0;
DB::statement('CREATE SCHEMA '.$schema);
try {
    DB::statement('SET search_path TO '.$schema.', public');
    check(DB::selectOne('select current_schema() as nome')->nome === $schema, 'Isolamento do banco de teste indisponível.');
    config([
        'app.url' => 'http://localhost', 'app.debug' => false, 'cache.default' => 'array',
        'session.driver' => 'array', 'queue.default' => 'database', 'mail.default' => 'array', 'hashing.bcrypt.rounds' => 4,
        'cache.limiter' => 'array',
    ]);

    $migrations = 'database/migrations/';
    foreach (['000000_create_barbearia_schema', '000001_create_queue_tables', '000002_create_api_tokens_table'] as $file) {
        check($console->call('migrate', ['--path' => [$migrations.'2026_11_30_'.$file.'.php'], '--force' => true]) === 0, $console->output());
    }
    check($console->call('migrate',['--path'=>['database/migrations/2026_12_02_000001_add_team_photo.php'],'--force'=>true])===0,$console->output());
    // A carga antiga precede a nova coluna na simulação da atualização.
    $day = now('America/Sao_Paulo')->toDateString();
    $old = DB::table('empresas')->insertGetId(['nome' => 'Barbearia Demo Centro', 'slug' => 'barbearia-demo-centro']);
    $profile = DB::table('perfis')->insertGetId(['empresa_id' => $old, 'nome' => 'profissional']);
    DB::table('permissoes_perfil')->insert([
        'empresa_id' => $old, 'perfil_id' => $profile, 'recurso' => 'agenda', 'acao' => 'consultar', 'alcance' => 'proprio',
    ]);
    $demoPassword = 'PilotoBarbearia2026!';
    $oldHash = password_hash($demoPassword, PASSWORD_BCRYPT, ['cost' => 4]);
    $oldUser = DB::table('usuarios')->insertGetId([
        'empresa_id' => $old, 'perfil_id' => $profile, 'nome' => 'Ana Demo',
        'telefone' => '+5511990000101', 'senha_hash' => $oldHash,
    ]);
    $oldStaff = DB::table('profissionais')->insertGetId(['empresa_id' => $old, 'usuario_id' => $oldUser, 'nome' => 'Ana Demo']);
    $otherStaff = DB::table('profissionais')->insertGetId(['empresa_id' => $old, 'nome' => 'Carla Demo']);
    $client = DB::table('clientes')->insertGetId(['empresa_id' => $old, 'nome' => 'Cliente Demo']);
    foreach ([$oldStaff => 'propria', $otherStaff => 'colega'] as $id => $suffix) {
        DB::table('agendamentos')->insert([
            'empresa_id' => $old, 'profissional_id' => $id, 'cliente_id' => $client,
            'inicio' => $day.'T10:00:00-03:00', 'fim' => $day.'T10:30:00-03:00',
            'chave_operacao' => 'barbearia:demo:agenda-'.$suffix,
        ]);
    }
    check($console->call('migrate', ['--force' => true]) === 0, $console->output());
    check(DB::table('usuarios')->find($oldUser)->senha_hash === $oldHash, 'A senha antiga foi alterada.');
    check($console->call('barbearia:demo', ['--data' => $day]) === 0, $console->output());
    check(DB::table('config_agendamento')->where('empresa_id', $old)->value('ativo') === true,
        'A demo legada deve receber configuração pública inicial.');
    endpoint('GET', '/agendar/barbearia-demo-centro', 200);
    DB::table('config_agendamento')->where('empresa_id', $old)->update(['ativo' => false]);
    check($console->call('barbearia:demo', ['--data' => $day]) === 0, $console->output());
    check(DB::table('config_agendamento')->where('empresa_id', $old)->value('ativo') === false,
        'Reexecutar demo não pode reativar link desativado.');
    $indisponivel = endpoint('GET', '/agendar/barbearia-demo-centro', 404)->getContent();
    check(str_contains($indisponivel, 'Agendamento online indisponível'), 'Link inativo deve explicar indisponibilidade.');
    DB::table('config_agendamento')->where('empresa_id', $old)->update(['ativo' => true]);

    $ana = login(' ANA.CENTRO@EXAMPLE.COM ', $demoPassword);
    $bruno = login('bruno.bairro@example.com', $demoPassword);
    check($ana['empresa']['slug'] === 'barbearia-demo-centro' && $bruno['empresa']['slug'] === 'barbearia-demo-bairro', 'Demo abriu empresa incorreta.');
    $demoAgenda = endpoint('GET', '/api/v1/agenda', 200, bearer: $ana['access_token']);
    check(count(json_decode($demoAgenda->getContent(), true)['agendamentos']) === 1, 'Escopo próprio da demo não foi preservado.');
    endpoint('GET', '/api/v1/agenda?profissional_id='.$otherStaff, 403, bearer: $ana['access_token']);
    endpoint('GET', '/api/v1/equipe', 403, bearer: $ana['access_token']);

    $browser = [];
    $passwd = ['senha' => 'PrimeiraBoa!32', 'senha_confirmation' => 'PrimeiraBoa!32'];
    $appData = ['nome' => 'Admin App', 'empresa_nome' => 'Cadastro App', 'email' => 'admin.app@example.com'];
    endpoint('POST', '/api/v1/cadastros', 202, $appData);
    check(! DB::table('empresas')->where('nome', 'Cadastro App')->exists(), 'A empresa nasceu antes da confirmação.');
    login('admin.app@example.com', $passwd['senha'], 401);
    $path = runMail('cadastro');
    $confirm = openForm($path, $browser);
    check(! DB::table('empresas')->where('nome', 'Cadastro App')->exists(), 'A prévia do link consumiu a confirmação.');
    endpoint('POST', $path, 302, $confirm + $passwd, browser: $browser);
    endpoint('POST', $path, 410, $confirm + $passwd, browser: $browser);
    $appAdmin = login('admin.app@example.com', $passwd['senha']);
    $appToken = $appAdmin['access_token'];

    $webData = ['nome' => 'Admin Web', 'empresa_nome' => 'Cadastro Web', 'email' => 'admin.web@example.com'];
    endpoint('POST', '/cadastro', 302, openForm('/cadastro', $browser) + $webData, browser: $browser);
    $path = runMail('cadastro');
    endpoint('POST', $path, 302, openForm($path, $browser) + $passwd, browser: $browser);
    $webAdmin = login('admin.web@example.com', $passwd['senha']);
    $webToken = $webAdmin['access_token'];
    $companies = DB::table('empresas')->whereIn('slug', [$appAdmin['empresa']['slug'], $webAdmin['empresa']['slug']])->pluck('id', 'slug');
    check($companies->count() === 2 && DB::table('usuarios as u')->join('perfis as p', 'p.id', '=', 'u.perfil_id')
        ->whereIn('u.empresa_id', $companies->values())->where('p.nome', 'gestor')->count() === 2, 'Cada novo cadastro deve ter um Admin.');

    endpoint('POST', '/entrar', 302, openForm('/entrar', $browser) + ['email' => $webData['email']] + $passwd, browser: $browser);
    $dashboard = endpoint('GET', '/painel', 200, browser: $browser)->getContent();
    check(str_contains($dashboard, 'Equipe e acessos') && str_contains($dashboard, '<small>Planejado</small>')
        && str_contains($dashboard, 'aria-current="page"'), 'Admin deve ver o catálogo e a seção ativa.');
    checkActiveMenu($dashboard, 'Agenda');
    checkActiveMenu(endpoint('GET', '/painel/equipe', 200, browser: $browser)->getContent(), 'Equipe e acessos');
    $accountPage = endpoint('GET', '/painel/conta', 200, browser: $browser)->getContent();
    checkActiveMenu($accountPage, 'Minha conta');
    check(str_contains($accountPage, 'Solicitar exclusão da conta') && str_contains($accountPage, '>Sair</button>'),
        'Minha conta precisa oferecer exclusão e saída.');
    $guestBrowser = [];
    endpoint('GET', '/painel/conta', 302, browser: $guestBrowser);

    $appCompany = $companies[$appAdmin['empresa']['slug']];
    $existing = DB::table('profissionais')->insertGetId(['empresa_id' => $appCompany, 'nome' => 'Cadastro existente']);
    $direct = ['nome' => 'Pessoa da equipe', 'email' => 'prof@example.com', 'perfil' => 'profissional', 'profissional_id' => $existing, 'senha' => 'Temporaria!12'];
    endpoint('POST', '/api/v1/equipe/contas', 422, $direct, $webToken);
    endpoint('POST', '/api/v1/equipe/contas', 201, $direct, $appToken);
    $account = login($direct['email'], $direct['senha']);
    check($account['troca_senha_obrigatoria'], 'Senha temporária não foi sinalizada.');
    check(DB::table('profissionais')->find($existing)->usuario_id === $account['usuario']['id'], 'Vínculo existente não foi preservado.');
    endpoint('GET', '/api/v1/agenda', 403, bearer: $account['access_token']);
    endpoint('GET', '/api/v1/equipe', 403, bearer: $account['access_token']);
    endpoint('GET', '/api/v1/clientes', 403, bearer: $account['access_token']);
    $otherToken = login($direct['email'], $direct['senha'])['access_token'];
    $tempWeb = [];
    endpoint('POST', '/entrar', 302, openForm('/entrar', $tempWeb) + $direct, browser: $tempWeb);
    $redirect = endpoint('GET', '/painel', 302, browser: $tempWeb);
    check(str_ends_with($redirect->headers->get('Location'), '/senha'), 'Painel permitiu primeiro acesso sem trocar senha.');
    $redirect = endpoint('GET', '/painel/conta', 302, browser: $tempWeb);
    check(str_ends_with($redirect->headers->get('Location'), '/senha'), 'Minha conta permitiu primeiro acesso com senha temporária.');
    $passwordPage = endpoint('GET', '/senha', 200, browser: $tempWeb)->getContent();
    check(! str_contains($passwordPage, 'id="workspace-menu-open"'), 'Menu visível durante a troca obrigatória.');
    endpoint('POST', '/api/v1/senha', 204, $passwd, $account['access_token']);
    endpoint('GET', '/api/v1/agenda', 401, bearer: $otherToken);
    endpoint('GET', '/painel', 302, browser: $tempWeb);
    $professionalToken = login($direct['email'], $passwd['senha'])['access_token'];
    endpoint('GET', '/api/v1/agenda', 200, bearer: $professionalToken);
    endpoint('POST', '/api/v1/equipe/contas', 403, [], $professionalToken);
    endpoint('POST', '/api/v1/equipe/contas', 422, ['email' => ' PROF@EXAMPLE.COM ', 'perfil' => 'recepcionista'] + array_diff_key($direct, ['profissional_id' => true]), $webToken);

    $emailInvite = ['nome' => 'Recepção', 'email' => 'recepcao@example.com', 'perfil' => 'recepcionista', 'canal' => 'email'];
    endpoint('POST', '/api/v1/equipe/convites', 201, $emailInvite, $appToken);
    runMail('convite', fail: true);
    $inviteId = DB::table('convites_equipe')->where('email', $emailInvite['email'])->value('id');
    check(DB::table('convites_equipe')->find($inviteId)->envio === 'falhou', 'A falha não ficou visível.');
    $appBrowser = [];
    endpoint('POST', '/entrar', 302, openForm('/entrar', $appBrowser) + ['email' => $appData['email']] + $passwd, browser: $appBrowser);
    $teamPage = endpoint('GET', '/painel/equipe', 200, browser: $appBrowser)->getContent();
    check(!str_contains($teamPage, 'Convidar para a equipe') && !str_contains($teamPage, 'Reenviar') && str_contains($teamPage,'Novo acesso'), 'Equipe deve mostrar listagem e ocultar convites.');
    endpoint('POST', "/api/v1/equipe/convites/$inviteId/reenviar", 404, [], $webToken);
    endpoint('POST', "/api/v1/equipe/convites/$inviteId/reenviar", 200, [], $appToken);
    $path = runMail('convite');
    check(DB::table('convites_equipe')->find($inviteId)->envio === 'enviado', 'O reenvio não atualizou o estado.');
    endpoint('POST', $path, 302, openForm($path, $browser) + $passwd + ['email' => $emailInvite['email']], browser: $browser);
    endpoint('GET', $path, 410, browser: $browser);
    $receptionToken = login($emailInvite['email'], $passwd['senha'])['access_token'];
    endpoint('GET', '/api/v1/agenda', 200, bearer: $receptionToken);
    endpoint('POST', '/api/v1/equipe/convites', 403, [], $receptionToken);
    foreach ([$direct['email'], $emailInvite['email']] as $staffEmail) {
        $staffBrowser = [];
        endpoint('POST', '/entrar', 302, openForm('/entrar', $staffBrowser) + ['email' => $staffEmail] + $passwd, browser: $staffBrowser);
        $staffDashboard = endpoint('GET', '/painel', 200, browser: $staffBrowser)->getContent();
        check(str_contains($staffDashboard, 'Minha conta') && str_contains($staffDashboard, 'aria-label="Clientes"')
            && ! str_contains($staffDashboard, 'Equipe e acessos')
            && ! str_contains($staffDashboard, '<small>Planejado</small>'), 'Menu de profissional ou recepção exibiu opções de Admin.');
        endpoint('GET', '/painel/equipe', 403, browser: $staffBrowser);
        endpoint('POST', '/sair', 302, openForm('/painel/conta', $staffBrowser), browser: $staffBrowser);
        endpoint('GET', '/painel/conta', 302, browser: $staffBrowser);
    }
    DB::table('profissionais')->where('id', $existing)->update(['ativo' => false]);
    $limitedBrowser = [];
    endpoint('POST', '/entrar', 302, openForm('/entrar', $limitedBrowser) + ['email' => $direct['email']] + $passwd, browser: $limitedBrowser);
    $limitedDashboard = endpoint('GET', '/painel', 403, browser: $limitedBrowser)->getContent();
    check(str_contains($limitedDashboard, 'Esta conta não tem acesso à agenda.') && str_contains($limitedDashboard, 'Minha conta'),
        'Agenda indisponível deve manter o menu e o acesso à conta.');
    endpoint('GET', '/painel/conta', 200, browser: $limitedBrowser);
    endpoint('GET', '/api/v1/agenda', 403, bearer: $professionalToken);

    $whats = ['nome' => 'Convite WhatsApp', 'email' => 'whats@example.com', 'perfil' => 'profissional', 'canal' => 'whatsapp'];
    $generated = endpoint('POST', '/api/v1/equipe/convites', 201, $whats, $appToken);
    $oldPath = parse_url(json_decode($generated->getContent(), true)['link'], PHP_URL_PATH);
    $inviteId = DB::table('convites_equipe')->where('email', $whats['email'])->value('id');
    DB::table('convites_equipe')->where('id', $inviteId)->update(['expira_em' => now()->subMinute()]);
    endpoint('GET', $oldPath, 410, browser: $browser);
    $generated = endpoint('POST', "/api/v1/equipe/convites/$inviteId/reenviar", 200, [], $appToken);
    $revokedPath = parse_url(json_decode($generated->getContent(), true)['link'], PHP_URL_PATH);
    $generated = endpoint('POST', "/api/v1/equipe/convites/$inviteId/reenviar", 200, [], $appToken);
    $path = parse_url(json_decode($generated->getContent(), true)['link'], PHP_URL_PATH);
    check($revokedPath !== $path, 'Reemissão reutilizou o token.');
    endpoint('GET', $revokedPath, 410, browser: $browser);
    endpoint('DELETE', "/api/v1/equipe/convites/$inviteId", 204, bearer: $appToken);
    endpoint('GET', $path, 410, browser: $browser);

    $generated = endpoint('POST', '/api/v1/equipe/convites', 201, $whats, $appToken);
    $path = parse_url(json_decode($generated->getContent(), true)['link'], PHP_URL_PATH);
    $confirm = openForm($path, $browser);
    endpoint('POST', $path, 302, $confirm + $passwd + ['email' => 'outro@example.com'], browser: $browser);
    check(! DB::table('usuarios')->where('email', $whats['email'])->exists(), 'Aceite com e-mail errado criou a conta.');
    endpoint('POST', $path, 302, $confirm + $passwd + ['email' => ' WHATS@EXAMPLE.COM '], browser: $browser);
    login($whats['email'], $passwd['senha']);

    require __DIR__.'/clientes-flow.php';
    require __DIR__.'/catalogo-flow.php';
    require __DIR__.'/portal-flow.php';
    require __DIR__.'/meus-agendamentos-flow.php';
    require __DIR__.'/equipe-directory-flow.php';

    endpoint('POST', '/api/v1/conta/exclusao', 403, $passwd + ['email' => $webData['email']], $appToken);
    endpoint('POST', '/api/v1/conta/exclusao', 202, $passwd + ['email' => $appData['email']], $appToken);
    $public = [];
    endpoint('POST', '/exclusao-de-conta', 302, openForm('/exclusao-de-conta', $public) + $passwd + ['email' => $webData['email']], browser: $public);
    check(DB::table('usuarios')->whereIn('email', [$appData['email'], $webData['email']])->whereNotNull('exclusao_solicitada_em')->count() === 2
        && DB::table('empresas')->whereIn('id', $companies->values())->whereNull('exclusao_solicitada_em')->count() === 2,
        'Exclusão individual foi confundida com encerramento da empresa.');

    echo "Cadastro, login, agenda, clientes, catálogo, equipe, convites e exclusão individual verificados.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    $exit = 1;
} finally {
    DB::statement('SET search_path TO public');
    DB::statement('DROP SCHEMA '.$schema.' CASCADE');
}
exit($exit);
