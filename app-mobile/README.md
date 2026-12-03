# Barbearia · aplicativo da equipe

App iOS e Android em React Native, TypeScript e Expo SDK 56. O piloto cobre login por e-mail, cadastro da barbearia, gestão de equipe pelo Admin, consulta diária por perfil e solicitação de exclusão individual. O painel web e o app compartilham o mesmo backend. Confirmação e cancelamento de reservas entram quando a API oferecer essas ações.

## Rodar no emulador Android

Em um PowerShell, na raiz da barbearia, inicie a API local. O PostgreSQL configurado no `backend/.env` precisa estar em execução.

```powershell
$env:Path = "C:\tools\php85;$env:Path"
Set-Location backend
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Em outro PowerShell, na raiz da barbearia, instale as dependências. O Expo SDK 56 funciona com o Node.js 20.19.4 disponível neste ambiente. Abra um emulador Android com Expo Go compatível com o SDK 56 e então inicie o app.

```powershell
Set-Location app-mobile
npm.cmd ci
npm.cmd run android
```

O app usa `http://10.0.2.2:8000/api/v1` por padrão no emulador Android. Para usar outro endereço, copie `.env.example` para `.env` e ajuste `EXPO_PUBLIC_API_URL`. O arquivo informa só o endereço da API. Credenciais e tokens ficam fora das variáveis públicas do Expo.

## Aparelho físico e produção

Para testar por Wi-Fi, execute o Laravel com `php artisan serve --host=0.0.0.0 --port=8000` em uma rede local de teste. No `.env` do app, ajuste `EXPO_PUBLIC_API_URL` para `http://IP-DO-COMPUTADOR:8000/api/v1`. Abra o Expo com `npm.cmd start` e use um cliente compatível com o SDK 56. O Expo Go da loja acompanha o SDK atual. Para este SDK, use a [versão compatível do Expo Go para Android](https://expo.dev/go) ou um [build de desenvolvimento para o iPhone](https://docs.expo.dev/develop/development-builds/introduction/). Em builds de distribuição, o app exige um endereço HTTPS.

## Dados de demonstração

Para popular um banco local vazio, rode `php artisan barbearia:demo` no `backend`. Os agendamentos ficam na data usada na primeira carga. Use os botões da agenda para navegar até esse dia.

| Campo | Dados fictícios |
|---|---|
| E-mail | `ana.centro@example.com` ou `bruno.bairro@example.com` |
| Senha | `PilotoBarbearia2026!` |

A sessão fica no armazenamento seguro do aparelho. A agenda consulta o servidor a cada abertura ou atualização e usa a data e os horários no fuso da empresa. Ao sair, o app apaga a sessão local e pede a revogação ao backend. Se o servidor estiver indisponível, o app informa que a saída remota ficou sem confirmação.

## Teste de cadastro e equipe no aparelho

Inicie o worker de e-mail conforme o [guia do backend](../backend/README.md). Configure `APP_URL` no backend com um endereço que o navegador do aparelho consiga abrir. Inicie o cadastro pelo app, abra a confirmação recebida, defina a senha e entre como Admin. Em **Equipe**, teste acesso direto com senha temporária e os convites por e-mail e WhatsApp. Abra o convite em outro navegador, confirme o e-mail indicado e defina a senha. Teste **Minha conta** com uma conta fictícia para verificar a solicitação de exclusão individual.
