# Decisões de interface

Este documento registra padrões visuais aprovados para orientar futuras telas do Fio. As escolhas abaixo complementam os requisitos funcionais; não alteram fluxos, permissões ou escopo do produto.

## Foto da equipe no topo — 02/12/2026

RF05/RF25/RF31: por solicitação do usuário e referência enviada, o formulário começa com foto circular de 104 px e botões Trocar/Adicionar foto e Remover foto ao lado, usando carvão e borda clara do tema atual. A escolha mostra prévia local; remoção pode ser desfeita antes de salvar. Upload/remoção só são aplicados no envio do formulário, com validação de JPEG/PNG/WebP e até 5 MB no servidor e orientação local. Rótulo e seletor nativo continuam disponíveis quando o JavaScript está desativado. No celular, foto e ações passam para uma coluna.

Compilação Blade, sintaxe JavaScript e integração PostgreSQL em PHP 8.5 aprovadas. No Chrome foram conferidos posicionamento, foto circular, remoção visual e desfazer sem gravar. Upload interativo e visualização em celular não foram exercitados nesta alteração.

## Formulário de equipe — organização em 02/12/2026

RF05/RF25/RF31: Novo acesso e Editar acesso usam o formulário compartilhado de cadastros, com três fieldsets: Dados pessoais, Foto e Acesso ao sistema. Nome ocupa a linha; e-mail/celular e perfil/status ficam em pares no desktop e em uma coluna no celular. Foto, upload e remoção permanecem juntos; Salvar/Criar e Cancelar ficam no rodapé. São preservados campos, valores após validação, filtros de retorno, proteção de Admin e vínculo do profissional. Compilação Blade e integração PostgreSQL com PHP 8.5 aprovadas; edição conferida no Chrome. Conferência visual em celular pendente.

## Meus agendamentos — foto e cancelamento em 02/12/2026

A pedido do usuário (RF05/RF17/RF19), os cartões exibem a foto do profissional quando disponível no catálogo público, com o mesmo endpoint versionado e as restrições existentes de empresa, link, visibilidade, atividade e serviço reservável. O histórico mantém nome e avatar padrão quando a foto não está disponível ou falha. A resposta preserva `profissional` como nome e acrescenta `profissional_foto_url` nullable. A foto permanece visível também em telas estreitas.

O botão de cancelar usa lixeira SVG, com rótulo acessível e dica “Cancelar agendamento”. A confirmação, as condições de cancelamento e a preservação do histórico/financeiro continuam nas regras de RF19. O avatar com fallback é compartilhado entre a seleção de profissional e Meus agendamentos.

Verificação: integração PostgreSQL com PHP 8.5 e sintaxe JavaScript aprovadas. Testes cobrem foto ausente, URL pública versionada, nome preservado e ausência de URL para profissional oculto ou sem serviço reservável. No Chrome foram conferidos foto real, avatar padrão, lixeira e abertura da confirmação; a conferência foi encerrada com “Manter agendamento”. Revisão independente concluída sem desvios. A conferência visual em celular permanece pendente.

## Web — continuidade do tema mobile em 02/12/2026

O usuário autorizou aplicar ao web a temática mobile de perfil minimalista: fundo gelo `#F7F8FA`, cartões brancos, bordas leves, cantos amplos, texto e ações principais em carvão azulado `#151C2C`, botões em cápsula e campos com ícones e foco visível. Essa decisão substitui o verde primário das interfaces web anteriores; o verde permanece nos estados positivos. Os registros e vínculos das referências anteriores são mantidos como histórico.

O tema compartilhado fica em `backend/public/fio-theme.css`, carregado no layout Blade e no portal. Alcança painel, cadastros, agenda, acesso/cadastro de conta, Minha conta, configuração do link, apresentação pública e portal de reservas. O painel mantém menu lateral recolhível no desktop e gaveta no celular. Minha conta passa a apresentar nome e inicial reais. O portal preserva a composição e as etapas de W01–W07, incluindo escolha explícita de profissional e consulta por celular. Os novos estilos não acrescentam funcionalidades.

Campos preservam rótulos, atributos, validação e estados. As tabelas mantêm largura legível de identificação e rolagem horizontal em áreas estreitas; horários da configuração do link passam para menos colunas conforme o espaço. Os IDs e handlers de reservas, carrinho, modais e formulários permanecem nos fluxos existentes.

Requisitos relacionados: RF01, RF03, RF05–RF07, RF12, RF17–RF19, RF25, RF31 e RNF01/RNF04; a continuidade visual com o app atende à direção de RNF02.

Verificações: PHP 8.5.0, compilação Blade e `tests/accounts-smoke.php` aprovados, incluindo permissões, cadastros, agenda e fluxos de reserva/cancelamento com PostgreSQL. Tema, apresentação, login e portal retornaram HTTP 200. No Chrome foram conferidos Clientes, Novo cliente, ícones, foco e catálogo público. A revisão independente identificou e orientou correções na cascata de foco/erro e na busca com ícone próprio. A passagem visual completa em telas estreitas e por todos os estados permanece pendente.

## App mobile — referência de perfil aprovada em 02/12/2026

A pedido do usuário, o app adota a referência enviada de perfil minimalista: fundo gelo (`#F7F8FA`), cartões brancos com cantos amplos e sombra discreta, texto em carvão azulado (`#151C2C`), ações principais escuras em cápsula e navegação inferior escura com aba selecionada destacada. Essa direção substitui o verde como cor principal das ações no mobile; o verde Fio permanece nos detalhes e estados positivos. A referência orienta a composição, com fontes legíveis e controles de pelo menos 44 px.

O padrão abrange abertura, login, cadastro, troca de senha, Início, Agenda, Clientes, Serviços/categorias, Equipe/acessos, Perfil, exclusão individual e configuração do link. Campos mantêm rótulos visíveis, ícones, foco, erros próximos, estados desabilitados e opção de mostrar/ocultar senha. O Perfil apresenta nome, empresa e perfil reais; saída e exclusão individual continuam disponíveis. As métricas sociais e carteira da imagem não fazem parte do produto.

`app-mobile/src/theme.ts` concentra cores, raios e superfícies. `app-mobile/src/components/ui.tsx` fornece `Card`, `PageHeading`, `Field`, `Action`, `IconButton` e `SearchField`. As telas reutilizam esses componentes; `AccountScreens.tsx` mantém as exportações antigas de campos e ações para compatibilidade. Novas telas devem importar os componentes diretamente de `components/ui` e usar os tokens do tema.

Requisitos: RF01, RF03, RF05–RF07, RF12, RF17, RF25, RF30 e RNF01–RNF02/RNF04. A alteração é de apresentação; consultas, gravações, permissões por empresa e seleção/preservação de rascunhos continuam nos fluxos existentes.

Verificação: TypeScript e testes existentes de fotos autenticadas e upload Expo aprovados. Conferidos no emulador Android: Perfil, navegação inferior, listagem de Equipe, Novo acesso com campos de nome/e-mail/celular e Agenda com fotos e status. A revisão independente de aderência não encontrou desvios de fluxo/permissões; os campos de horário do link passam para uma coluna quando falta largura. A conferência visual em iOS e a passagem completa por todos os fluxos permanecem pendentes.

## Referência anterior do painel autenticado

**Data:** 30/11/2026  
**Referência apresentada pelo usuário:** [Volt Laravel Dashboard — formulários](https://volt-laravel-admin-dashboard.updivision.com/forms)

### Direção visual

- Usar a composição de painel administrativo da referência: navegação lateral escura, área de trabalho clara, cabeçalho com caminho da página e identidade da pessoa autenticada.
- Preservar a identidade do Fio. O carvão azulado da navegação (`#202b39`) e o fundo cinza-claro (`#f1f4f5`) apoiam o verde da marca (`#315e4a`) e a terracota (`#c9785d`) nas ações principais.
- Organizar conteúdos em cartões brancos com bordas discretas, títulos claros e hierarquia tipográfica consistente.
- Manter formulários com rótulos visíveis, campos de altura e foco uniformes, mensagens de ajuda e erros próximos ao campo. Em telas estreitas, os campos passam para uma coluna.
- Preservar valores não sensíveis após falhas de validação; nunca repopular campos de senha.
- Manter apenas ações que existam no produto. Elementos demonstrativos da referência, como busca e download, não devem aparecer sem função real.
- Usar ícones SVG coerentes com cada área do menu; manter nomes acessíveis e dicas de texto quando a navegação estiver recolhida.
- No desktop, permitir recolher o menu para uma faixa de ícones e expandi-lo novamente. Guardar essa preferência localmente no navegador. No celular, continuar usando o menu lateral em gaveta.

### Telas alcançadas

- Painel e agenda resumida.
- Gestão da equipe, cadastro de acesso e convite.
- Cadastro de clientes com busca, filtro de status e formulário de criação e edição.
- Minha conta, privacidade e saída.
- Menu lateral adaptado para abrir como navegação móvel.

### Implementação registrada

- `backend/resources/views/layout.blade.php`: tema das telas autenticadas, navegação, cabeçalho, cartões, campos, botões, estados de foco e responsividade.
- `backend/resources/views/workspace-menu.blade.php` e `backend/resources/views/workspace-menu-items.blade.php`: controle de recolher/expandir com estado persistido, ícones SVG e navegação acessível para itens ativos e planejados.
- `backend/resources/views/painel.blade.php`: cabeçalho do espaço e agenda diária em linhas estruturadas.
- `backend/resources/views/equipe.blade.php` e `backend/resources/views/equipe-campos.blade.php`: cartões para cadastro/convite, contagem e estados da equipe, campos com ajuda e validação.
- `backend/resources/views/clientes.blade.php` e `backend/resources/views/cliente-formulario.blade.php` apresentam a lista e os formulários de cadastro e edição em páginas próprias, com ações de desativação e reativação na tabela.
- `backend/resources/views/conta.blade.php`: ações de privacidade e saída em cartões.

### Requisitos relacionados e verificação

Esta decisão apoia a navegação e os perfis de acesso do **RF25**, e a operação responsiva do painel nos **RF30–RF31**. Ela não muda critérios de aceite nem regras de autorização.

Verificação registrada em 30/11/2026: `php artisan view:cache` seguido de `php artisan view:clear`, executados com PHP 8.5.0; os templates Blade compilaram sem erros.

## Padrão atual das áreas autenticadas

O TailAdmin orienta a composição. No painel web, a navegação, o cabeçalho e os cartões são brancos sobre fundo cinza-esverdeado. Controles primários e destaques de navegação usam o verde do Fio. A marca mantém o detalhe em terracota. O layout Blade aplica essa base a Clientes, Agenda, Equipe e Minha conta. [Referência TailAdmin](https://demo.tailadmin.com/file-manager)

Clientes exemplifica o padrão para os demais cadastros. A tabela usa um cartão com busca e filtro, nome e e-mail agrupados, status visível e ações por linha. O formulário organiza campos em seções, com duas colunas em telas largas, uma em telas estreitas e as ações no rodapé. A lista e os formulários usam a mesma largura da área de conteúdo. O menu identifica a seção atual.

No app da equipe, a área autenticada usa o mesmo fundo, cartões, bordas e destaque da seção atual. Em Clientes, busca e filtro ficam no topo. A lista usa linhas compactas com iniciais e dados de contato. Tocar na linha abre a edição, e o menu da linha reúne a ação de mudar o status. O formulário mantém rótulos visíveis, acrescenta ícones nos campos e agrupa dia e mês do aniversário. O cadastro serve de referência para novos formulários operacionais, com campo obrigatório identificado, mensagens de validação junto aos campos e dados preservados após uma falha. Início, Agenda, Equipe e Minha conta usam a base visual em React Native. No celular, as abas e a gaveta mantêm a navegação própria do app.

Novas telas operacionais devem reutilizar o layout Blade no painel e os estilos de `app-mobile/src/theme.ts` no app. Os fluxos e permissões seguem RF03, RF25 e RF30–RF31. A adaptação para iOS e Android segue RNF02.


## Portal público de agendamento — 02/12/2026

A pedido do usuário, o portal segue a composição das capturas W01–W05 em web/1.png a web/5.png: fundo branco, conteúdo centralizado com largura máxima de 950 px, identificação da barbearia, cartões de serviços, seleção visual de profissional, navegação semanal, botões de horários, modal de serviço adicionado, carrinho e identificação em etapa própria, seguidos de confirmação. A marca permanece Fio. As opções de preço e categoria seguem RF17, e a gravação continua no fluxo RF18. RF19 mantém sua etapa posterior. Em telas estreitas, o conteúdo e os sete dias se ajustam à largura disponível.

Verificação: testes de integração do servidor e sintaxe JavaScript aprovados; portal e arquivos CSS/JS retornaram HTTP 200. A conferência visual interativa não foi concluída porque o host de acesso ao navegador estava indisponível.

Na seleção de profissional (RF18), nenhum profissional começa marcado, mesmo quando há somente um disponível. A tela mostra “Selecione um profissional para visualizar seu horário”; calendário e horários aparecem após a escolha explícita. Ao abrir outro serviço, essa escolha é reiniciada.

RF19: o acesso a Meus agendamentos usa o modal da imagem enviada pelo usuário, com título “Confirme o seu número”, campo Celular (WhatsApp) e ações Voltar/Confirmar. Confirmar acessa diretamente pelo telefone, sem etapa de código.


## Configuração do link — reorganização aprovada em 02/12/2026

Escopo restrito à configuração do link no painel web e no app da equipe (RF06, RF17, RF25 e RNF02). Visual claro, com identidade Fio: cartões brancos, fundo discreto, verde nas ações, tipografia legível e textos curtos.

A tela apresenta link e estado, preferências e cartões resumidos da equipe. Abre um profissional por vez, com seções Serviços (busca e contagem) e Horários (dias fechados compactos, expediente e almoço opcionais). As ações Salvar/Cancelar permanecem acessíveis; Cancelar restaura uma cópia independente do último estado salvo. Erros preservam o rascunho e identificam os campos/dias. O endereço compartilhado é sempre o último salvo.

Antes da alteração, backup local criado em backups/2026-12-02_13-40-25: fontes/configurações/arquivos em ZIP e PostgreSQL em formato custom, com manifesto, hashes e roteiro RESTAURAR.md. ZIP/hashes e pg_restore --list conferidos; restauração completa não executada. Para repetir: executar .\backup.ps1 na raiz.

Verificação: testes de integração com rascunho após erro, jornada inválida e serviços compartilhados aprovados; TypeScript e sintaxe JavaScript aprovados. A inspeção visual interativa não pôde ser concluída: host de navegador indisponível e tentativa de acesso nativo retornou continuação expirada.


## Equipe e acessos — listagem e edição em 02/12/2026

A tela segue Clientes: tabela responsiva no painel e linhas compactas no app, com foto/iniciais, nome/e-mail, celular, perfil e status. Busca, filtros por perfil/status e Novo acesso ficam no topo. Tocar/clicar na pessoa abre edição separada; Cancelar/Salvar preservam os filtros. Formulário agrupa dados pessoais, foto e acesso. Criação solicita senha temporária e permite vincular profissional sem login. Editar não altera senha. Campos inválidos preservam valores e apresentam mensagens; por segurança, o navegador exige selecionar novamente o arquivo de foto após erro.

Convites e acompanhamento não são exibidos nesta etapa, por decisão expressa do usuário. A regra está registrada em requisitos.md (RF05/RF25/RF30–RF31/RNF01–RNF02). A nova seção substitui a apresentação anterior da gestão de equipe baseada em criação/convites juntos.

Backup anterior às alterações: backups/2026-12-02_14-21-25, com ZIP, dump PostgreSQL, manifesto e roteiro de restauração; hashes e catálogo do dump conferidos. Testes de integração verificam filtros, edição, vínculo sem duplicidade, permissões e fotos privadas; TypeScript aprovado. A execução visual em Android/iPhone continua pendente.


**Correção de fotos — RF05, RF12 e RF17 (02/12/2026).** A foto sincronizada da conta/profissional é exibida na agenda autenticada web/mobile e nos próximos atendimentos do app. A leitura reaplica empresa e alcance próprio/todos da agenda; a foto privada de equipe permanece restrita ao Admin. Na seleção de profissional no portal, a foto é disponibilizada somente enquanto empresa/link e profissional estiverem ativos, visíveis, realizando serviços e vinculados a serviço reservável. O arquivo não é publicado em diretório estático: endpoint público revalida essas condições. Payloads retornam URL de mídia com versão, sem caminho de arquivo. No app, a origem é resolvida pela API configurada no aparelho; credenciais são enviadas apenas ao backend. Falha ou ausência de imagem exibe iniciais/avatar. Trocar/remover foto invalida a URL e a apresentação anterior.


**Correção de upload e enquadramento — 02/12/2026 (RF05, RF17, RNF02).** Expo 56 instala seu fetch global; seu serializador multipart rejeita o objeto proprietário de arquivo {uri,name,type}. O app agora usa File do expo-file-system (56.0.11), suportado pelo serializador via bytes(), e prepara imagem JPEG de até 1024 px com expo-image-manipulator (56.0.26). Sem imagem, alterações são enviadas por JSON; upload usa multipart e timeout de 60 segundos, sem Content-Type manual. Teste reproduz a rejeição antiga usando o serializador real do Expo e valida o novo transporte. No portal, o avatar tem contêiner fixo de 48 px com recorte circular, imagem posicionada dentro do contêiner e nome separado.

O php.ini local passa a permitir upload de 6 MB, mantendo validação de imagem até 5 MB na aplicação e post_max_size de 8 MB. O inicializador usa esse ini explicitamente no servidor PHP local; opção -ReiniciarBackend encerra apenas o processo PHP registrado pelo inicializador e reinicia com essa configuração. A identificação de portas usa conexão TCP local, dispensando consultas privilegiadas do Windows.

Verificações aprovadas: smoke com PostgreSQL, TypeScript, sintaxe JavaScript, regressão do serializador Expo e upload HTTP real de 3 MB num servidor descartável em porta separada. A porta 8000 permanece no servidor anterior com limite de 2 MB: o Windows bloqueou seu encerramento pelo ambiente de ferramentas. Rodar .\iniciar.ps1 -ReiniciarBackend no computador para aplicar o ini local. A aplicação Android não foi exercitada interativamente nesta correção.


**Exibição de fotos no Android — complemento RF05/RF12 em 02/12/2026.** Após confirmação de envio pelo usuário, a leitura foi alterada para baixar a imagem pelo fetch autenticado da API e exibir um arquivo temporário local no componente Image. Mantém origem restrita, autorização por sessão, validação de MIME e limite de 5 MB. O arquivo é excluído ao desmontar ou em falha; pedidos antigos são abortados/ignorados. Testes simulados de download/arquivo local, HTTP403, MIME e cancelamento aprovados; confirmação visual pelo aparelho ainda pendente. A investigação pelo DevTools foi encerrada; uma tentativa sem Origin gerou aviso no Metro, sem relação com o upload.
