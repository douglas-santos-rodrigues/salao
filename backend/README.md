# Barbearia · servidor

Base Laravel 13 com Livewire 4 declarado. O [levantamento](../requisitos.md) e o [plano técnico](../tecnologia-e-primeiros-passos.md) ficam na raiz do projeto. O app e o painel compartilham o cadastro da barbearia, o login por e-mail, a gestão de acessos e a consulta de agenda conforme o perfil.

## Início no Windows

Na raiz do repositório, execute **.\iniciar.ps1** no PowerShell para configurar a chave local, aplicar migrations, carregar os dados de demonstração e iniciar painel, fila e Expo. Em uma primeira execução sem dependências instaladas, o script também chama Composer e npm. A API usa a configuração em **backend/.env**. O PostgreSQL precisa estar acessível. Você pode omitir partes com **-SemAppMobile**, **-SemFila** ou **-SemDadosDemo**. Os processos rodam em segundo plano e gravam logs em **backend/storage/logs/local**.

Use PHP 8.5 com `pdo_pgsql`, Composer e PostgreSQL 16 ou superior. Crie um banco PostgreSQL vazio para desenvolvimento, com `btree_gist` disponível, e use uma conta com permissão para as migrations. Rode os comandos abaixo no PowerShell a partir da raiz do projeto.

```powershell
$env:Path = "C:\tools\php85;$env:Path"
php --version
Set-Location backend
composer install
if (-not (Test-Path -LiteralPath .env)) {
    Copy-Item -LiteralPath .env.example -Destination .env
}
```

Preencha as credenciais do banco de desenvolvimento em `.env`. Se o `APP_KEY` estiver vazio, inicialize-o com `php artisan key:generate`. Rode os comandos abaixo para aplicar a estrutura e iniciar o servidor.

```powershell
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Em outro terminal, `Invoke-RestMethod http://127.0.0.1:8000/api/v1/health` deve retornar `status` igual a `ok`. A rota mede a disponibilidade HTTP. Use `php artisan migrate:status` para conferir as migrations no banco configurado.

O banco da aplicação é inicializado pelas migrations. O `schema.sql` na raiz descreve o modelo, e o snapshot em `database/migrations/sql/` pertence à primeira migration. A migration de acesso atribui e-mails às duas contas de demonstração existentes. Antes de migrar um ambiente com outras contas legadas, identifique essas contas e prepare a atribuição de e-mails reais, confirmados com os titulares, em `usuarios.email`. Até receber e-mail, uma conta legada fica sem novo login. Faça backup para recuperação da atualização. A reversão da migration para o esquema de telefone obrigatório exige que todas as contas ainda tenham telefone.

## Login e agenda do piloto

Rode `php artisan barbearia:demo` depois de aplicar as migrations no banco local. O comando mantém agendas separadas para `ana.centro@example.com` e `bruno.bairro@example.com`. A carga usa o dia atual em São Paulo, aceita `--data=AAAA-MM-DD` e preserva as empresas de demonstração em novas execuções.

```powershell
$base = 'http://127.0.0.1:8000/api/v1'
$login = Invoke-RestMethod -Method Post -Uri "$base/login" -ContentType 'application/json' -Body (@{
    email = 'ana.centro@example.com'
    senha = 'PilotoBarbearia2026!'
} | ConvertTo-Json)
$headers = @{ Authorization = "Bearer $($login.access_token)" }
Invoke-RestMethod -Uri "$base/agenda" -Headers $headers
Invoke-RestMethod -Method Post -Uri "$base/logout" -Headers $headers
```

Em `GET /api/v1/agenda`, o parâmetro opcional `data=AAAA-MM-DD` escolhe o dia no fuso da empresa. O filtro `profissional_id` respeita o alcance do usuário. A permissão usa `agenda` e `consultar` em `permissoes_perfil`. A consulta retorna reservas sem exclusão lógica, com horário local, status e nomes de cliente e profissional.

O piloto usa um guard de requisição do Laravel para a API e sessão Laravel no painel. Os tokens expiram em 12 horas, ficam armazenados como hash no banco e são revogados no logout e na troca de senha temporária. Use HTTP em desenvolvimento. A publicação exige HTTPS e armazenamento seguro da sessão no app.

## Cadastro, convites e exclusão de conta

- Abra `/cadastro` no painel ou **Cadastrar barbearia** no app. O e-mail de confirmação leva à página em que o responsável define a senha do primeiro Admin. A API inicia esse fluxo em `POST /api/v1/cadastros`.
- Na área **Equipe**, use acesso direto, convite por e-mail ou link do WhatsApp. A área lista convites, falhas de envio e opções para reemitir ou revogar. O aceite ocorre no navegador. Um acesso com senha temporária só pode trocar a senha ou sair. Depois da troca, entre novamente com a senha nova.
- Configure `APP_URL` com o endereço alcançável pelo destinatário, `QUEUE_CONNECTION=database` e o remetente em `MAIL_FROM_ADDRESS`. No desenvolvimento, `MAIL_MAILER=log` grava os links em `storage/logs/laravel.log`. Para enviar e-mails reais, configure `MAIL_MAILER=smtp` e as credenciais do provedor. Mantenha o worker em execução e reinicie-o após mudanças de configuração.

```powershell
$env:Path = "C:\tools\php85;$env:Path"
php --version
Set-Location backend
php artisan queue:work database
```

- A exclusão individual pode ser solicitada em **Minha conta** no app e em `/exclusao-de-conta` no navegador. A solicitação é registrada em `usuarios.exclusao_solicitada_em`. Antes da publicação, configure a URL HTTPS na área de segurança de dados da Google Play e estabeleça o atendimento dos pedidos, a política de retenção, o prazo informado e a confirmação de conclusão. O encerramento da barbearia segue o fluxo separado descrito em RF28.

## Teste integrado

A partir da raiz, execute `& C:\tools\php85\php.exe backend/tests/accounts-smoke.php`. O teste usa PostgreSQL local, cria e remove um esquema isolado, faz requisições HTTP à aplicação e verifica envio, falha e reenvio com transporte de teste. A conta do banco precisa poder criar um esquema e ter acesso à extensão `btree_gist`.
