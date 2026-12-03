# Requisitos e modelo de dados — referência Salon Soft

**Base:** 63 capturas mobile e 7 web, feitas em 27/11/2026. Levantamento inicial em 28/11/2026, com revisão de escopo para publicação em 30/11/2026. O documento preserva o levantamento e registra as decisões do Barbearia. As migrations do backend mantêm o esquema da aplicação em PostgreSQL 16+.

## 1. Evidências e limites

- **[O] Observado:** campo, ação ou texto legível nos prints.
- **[S] Site:** módulo declarado oficialmente, sem comprovação de suas regras internas.
- **[P] Proposto:** escolha para implementar um sistema equivalente; não descreve o banco nem regras internas do Salon Soft.
- Todo o modelo físico e toda regra não expressamente marcada [O] são **[P]**. Fotos, nomes e telefones reais não são reproduzidos nos exemplos. Notificações pessoais do sistema operacional são irrelevantes.
- Fontes oficiais: [funções](https://www.salonsoft.com.br/funcoes.php), [apresentação e planos](https://www.salonsoft.com.br/), [agendamentos](https://www.salonsoft.com.br/agendamentos.php), [comissões](https://www.salonsoft.com.br/calculo-de-comissoes.php), [pacotes](https://www.salonsoft.com.br/controle-de-pacotes.php). Confirmam a oferta dos módulos. Algumas páginas contêm textos genéricos/placeholder e vídeos; não fornecem especificação suficiente para completar campos ou cálculos.
- Preços comerciais do aplicativo e do site podem divergir: não gravar preços desses prints como constantes. Emissão fiscal e ordens de compra citadas no marketing não têm fluxos nos prints e ficam fora deste modelo.

## 2. Requisitos funcionais

Perfis: gestor, profissional e recepcionista [O]; cliente no portal público [O]. As permissões configuráveis devem ser verificadas no servidor [P]. A identidade operacional inclui sempre a empresa.

| ID / evidência | Requisito e campos | Regra / aceite |
|---|---|---|
| RF01 · M01–02, M37–39 | [O] Criar conta: nome, estabelecimento, celular, senha, treinamento WhatsApp, termos; editar dados e senha; sair. O mecanismo de confirmação não aparece nas capturas. | [P] Iniciar cadastro pelo app ou pelo painel e definir a senha após confirmação do e-mail. Uma transação cria a empresa e seu primeiro Admin (`gestor`). Login por e-mail globalmente único e senha. Celular é contato. Hash seguro, aceite versionado e uso da senha atual em alterações de senha já estabelecida. |
| RF02 · M48–49, M02 | [O] Planos Básico/Ideal e aviso de teste expirado; [S] plano Avançado no site. | [P] Plano com recursos habilitados e assinatura por período. Venda de planos digitais fica para uma etapa posterior, sujeita às políticas das lojas. Dados de cartão ficam com o provedor de pagamento. |
| RF03 · M11–16, M58 | [O] Clientes: nome, telefone, e-mail, dia/mês de aniversário, foto, observações; busca; filtros todos/agendados/crédito/débito. | [O] Consultar saldo, adicionar valor, próximos/passados e histórico de comandas fechadas. [P] Nome obrigatório; contato opcional internamente; validar dia/mês juntos. |
| RF04 · M14, M12, [S] fiados | [O] Saldo na casa e filtros crédito/débito; [S] controle de fiados. | [P] Crédito pré-pago e dívida separados em livro de movimentos; soma positiva = crédito, dívida registrada negativa. Não confundir depósito com receita de serviço. |
| RF05 · M17–19 | [O] Profissionais: nome, especialidade, acesso, tipo, celular, realiza serviço, recebe comissão, ordem, aniversário, observações e foto. | [P] Ao conceder acesso, o Admin pode criar um cadastro profissional ou vincular um profissional ativo sem login da própria empresa. Desativação preserva histórico. Jornada por dia, habilitação, início/fim e almoço [O]. |
| RF06 · M04–06, M20, M28 | [O] Vincular serviços aos profissionais; comissão padrão ou diferente por profissional. | [P] Um único vínculo profissional/serviço serve às duas telas. Regra individual prevalece quando o serviço estiver nesse modo; caso contrário, usar percentual padrão. Sem comissão quando profissional não a recebe. |
| RF07 · M25–30 | [O] Serviços: nome, categoria, duração, preço “a partir de”, observações; listar/buscar/adicionar/editar/excluir; categorias editáveis. | [P] Duração positiva, preço não negativo; preço de catálogo é estimativa e será congelado na reserva/venda. Categorias de serviços e produtos separadas por tipo. |
| RF08 · M31–33 | [O] Produtos: nome, categoria, foto, marca/código opcionais, vendável, preço, comissão, controle de estoque, mínimo e atual. | [P] Saldo atual vem dos movimentos, inclusive entrada inicial. Categorias obrigatórias; código único por empresa quando informado. Produto de uso interno não pode ser vendido. |
| RF09 · M31 | [O] Entrada/saída de estoque, filtros e indicadores em dia/perto do mínimo/utilizando mínimo/esgotado. | [P] Proposta de faixas: esgotado ≤ 0; utilizando mínimo: 0 < saldo ≤ mínimo; perto: mínimo < saldo ≤ 1,2 × mínimo; em dia acima disso. Se mínimo = 0, saldo positivo fica em dia. Limite de 20% não foi observado. |
| RF10 · M34 | [O] Pacotes ativos/inativos, busca e adicionar. [S] Controle de pacotes. | [P] Pacote contém quantidades de serviços, preço, validade e comissão; aquisição congela direitos/validade. Cada consumo referencia serviço realizado e não pode exceder saldo nem validade. Formulário ausente. |
| RF11 · M35 | [O] Fornecedores: lista, busca e adicionar. | [P] Cadastro mínimo com nome, telefone, e-mail, documento e observações; relação N:N com produtos. Campos não comprovados por formulário. |
| RF12 · M50–56 | [O] Agenda diária, navegação por data, seleção de profissional, início visual e modos calendário/lista. | [P] Preferência de modo por usuário. Disponibilidade considera jornada, almoço, feriados, ausências e ocupação. Início da grade é apenas visual. |
| RF13 · M57–62 | [O] Novo agendamento: cliente, um ou mais serviços, profissional, data, início/fim, observações e incluir na comanda no dia. | [P] Exigir ao menos um serviço habilitado para o profissional e término posterior ao início. Ao salvar, atualizar imediatamente a agenda. |
| RF14 · M61 | [O] Recorrência única, semanal, a cada 15 dias ou mensal. | [P] Série sem fim materializa 90 dias à frente; tarefa diária amplia a janela. Quinzenal = 15 dias. Mensal preserva dia de origem e usa último dia quando necessário. Conflito bloqueia a ocorrência e gera pendência; nunca cria encaixe automaticamente. Alterações atingem só a ocorrência selecionada nesta versão. |
| RF15 · M63 | [O] Estados agendado/confirmado/cancelado/finalizado; alterar, encaixe, excluir, compartilhar WhatsApp e ver comanda. | [P] Exclusão lógica; cancelamento libera horário. Finalizar atendimento não prova recebimento nem fecha automaticamente a comanda. Encaixe exige permissão do gestor e registro de auditoria. |
| RF16 · M53, M57 | [O] Registrar feriado e ausência. | [P] Feriado bloqueia dia inteiro da empresa; ausência bloqueia intervalo do profissional. Inserir bloqueio sobre reservas existentes exige resolver/reagendar as reservas antes. |
| RF17 · M03–06 | [O] Link público editável, ativo/inativo; intervalo de 10 a 240 minutos conforme opções da tela; mostrar preço, agrupar categoria, profissionais visíveis e seus serviços/horários. | [P] Slug único; portal inativo não aceita reservas. Mostrar só profissionais ativos/visíveis e serviços habilitados. Passo dos horários não substitui duração dos serviços. |
| RF18 · W01–05 | [O] Portal: categoria/serviço → profissional → dia/horário → carrinho → nome/celular → concluir. Adicionar outro serviço/remover item. | [P] Carrinho temporário no navegador; não reserva vaga. Conclusão atômica revalida disponibilidade e cria cliente/reservas; cada item pode ter profissional/horário próprios. Falha em um item impede concluir todos. |
| RF19 · W06–07 | [O] Meus agendamentos: informar celular, consultar estado e ação de exclusão. | [P] A tela não comprova verificação de posse do telefone. Decisão atual autorizada: acessar somente pelo celular informado, sem código SMS/WhatsApp, com sessão de consulta por empresa e telefone por 30 minutos. Conhecer o número permite consultar e cancelar suas reservas. Exclusão pública cancela a reserva. |
| RF20 · M07, M16, M60, M63 | [O] Comandas abertas/fechadas, vendas do dia, nova comanda, fechar e vínculo com agenda; histórico só após fechamento. | [P] Itens de serviço/produto/pacote, responsável, quantidade, preço e desconto; múltiplos pagamentos. Formulário de fechamento ausente: regras detalhadas na seção 3 são propostas. |
| RF21 · M08 | [O] Despesas: adicionar, pesquisar, filtrar mês/ano e totais total/pago/pendente. | [P] Descrição, valor, vencimento, categoria, fornecedor opcional e baixas parciais. Pago/pendente derivados de baixas não estornadas. |
| RF22 · M09–10 | [O] Relatórios de vendas/despesas/visão geral; vendas por item, pagamento e profissional; serviços/produtos/pacotes e Pix/débito/crédito/dinheiro. | [P] Vendas por fechamento da comanda; recebimentos pela data real do pagamento. Excluir cancelamentos/estornos e impedir multiplicação por joins de itens × pagamentos. Visões gerais: fórmulas originais não demonstradas. |
| RF23 · M21–24 | [O] Comissões a pagar, cálculo por período, pagas, filtro por profissional e emitir vale; separação serviço/produto/pacote e desconto de vales. | [P] Apurar no fechamento; congelar base/percentual; liquidar por lote; vale descontado uma única vez até seu valor. Detalhes na seção 3. |
| RF24 · M40 | [O] Taxas de débito, crédito à vista e parcelado; descontar taxa da comissão sim/não. | [P] Percentuais 0–100; gravar taxa histórica no recebimento. Ratear a taxa entre itens proporcionalmente ao líquido quando a opção estiver habilitada. |
| RF25 · M41–42 | [O] Permissões profissionais: agenda/escopo, excluir reserva, telefone do cliente, comandas/escopo, criar comanda, cálculo próprio, clientes, fotos. Recepção: agenda, caixa, reabrir/excluir, cadastros, aniversários e suporte. | [P] Só o Admin gerencia acessos na própria empresa e pode conceder Profissional ou Recepção. O acesso direto exige troca de senha temporária antes da agenda. Convites por e-mail em fila ou WhatsApp duram 48 horas, são revogáveis e de uso único. Permissões operacionais usam perfil/recurso/ação/alcance nenhum/próprio/todos. Ausência de permissão nega acesso e “próprio” verifica o profissional vinculado. |
| RF26 · M43–44 | [O] Configurar duplicidade de celular, gaveta, comandas anteriores, pacotes, custo de produtos, auxiliares, estoque, fornecedores, país/idioma/moeda. | [P] Mudanças não apagam histórico. Habilitar auxiliares/custo somente registra a preferência: distribuição entre auxiliares e consumo por receita técnica não aparecem e ficam pendentes. Sem conversão cambial automática. |
| RF27 · M36, M37, M46, M52 | [O] Aniversariantes do mês; mensagem de aniversário; confirmação com variáveis {cliente}, {data}, {hora}, {dia}, {servico}, {empresa}; compartilhar WhatsApp. | [P] Renderizar modelo e abrir compartilhamento; envio automático citado no site depende de integração futura e não é garantido pelo DDL. Aniversário por dia/mês, sem exigir ano. |
| RF28 · M45 | [O] Excluir conta e dados do salão digitando EXCLUIR. | [P] Somente gestor autenticado, revogar acesso, registrar solicitação e executar expurgo por dependência. DDL não executa expurgo nem presume política de retenção. |
| RF29 · M02, M37, M46–47 | [O] Suporte, termos, privacidade e usuário de suporte. | [P] Links não exigem tabelas próprias; eventual acesso de suporte precisa concessão temporária explícita e auditoria, sem acesso universal permanente. Sua tela interna não aparece. |
| RF30 · Escopo do produto | [P] App da equipe para iOS e Android, com cadastro da barbearia, login, gestão de equipe pelo Admin, agenda diária por profissional, criação e atualização de reservas, confirmação e cancelamento, consulta e cadastro básico de clientes e comanda simples. | App e painel exibem os mesmos dados e aplicam as mesmas permissões. O cliente final reserva pelo portal web. |
| RF31 · Escopo do produto | [P] Painel web responsivo para gestão da empresa, configuração e operação no computador ou celular, com página inicial pública de apresentação. | Página inicial com acesso ao login e cadastro. Cadastro de empresas, profissionais e serviços, jornada e gestão de acessos no primeiro ciclo. O painel mostra falhas de envio e permite reenviar convites. O aceite pelo navegador pode ser feito antes de instalar o app. |

### 2.1 Escopo da primeira entrega

- **Piloto móvel.** Entregar login e agenda diária por empresa e perfil, com confirmação e cancelamento. Validar em iPhone e Android pelo TestFlight e pela trilha de teste do Google Play.
- **Primeira versão pública.** Concluir os fluxos do app e do painel previstos em RF30–RF31. O plano aprovado amplia o cadastro de barbearia e a criação de acessos da equipe para app e painel (RF01, RF05, RF25). Entregar cadastros básicos (RF03, RF05–RF07), agenda e bloqueios (RF12, RF13 e RF16), estados e ações básicas da reserva (RF15, com encaixes previstos para depois), portal público (RF17–RF18) e os requisitos de publicação abaixo. Na comanda simples (RF20), registrar o pagamento integral já efetuado por Pix ou dinheiro.
- **Depois da primeira versão.** Consulta e cancelamento pelo cliente (RF19) foram antecipados por decisão atual, com acesso pelo celular informado e sem código. Entregar posteriormente recorrência (RF14), encaixes de gestor, pagamentos parciais, crédito/fiado, estornos, comissões, estoque e demais módulos. Os requisitos levantados continuam aplicáveis à evolução do produto.

**Navegação do app e do painel (RF25, RF30–RF31).** Após o login e a troca de senha temporária, quando exigida, o menu lateral abre Agenda, Clientes, Serviços e categorias e Minha conta para os perfis operacionais, conforme suas permissões. Admin também acessa Equipe e vê os demais módulos do levantamento com o rótulo **Planejado**, sem link. Minha conta concentra saída e solicitação individual de exclusão (RNF04).

**Cadastro básico de clientes (RF03, RF25, RF30–RF31, RNF01–RNF02).** Admin, Profissional e Recepção podem consultar, criar, editar, desativar e reativar qualquer cliente da própria empresa. A lista mostra ativos por padrão, com opção de consultar inativos e busca por nome, telefone ou e-mail. Nome é obrigatório. Telefone, e-mail, dia e mês do aniversário e observações são opcionais. Dia e mês são informados juntos e seguem o calendário, incluindo 29 de fevereiro. Desativar preserva o cadastro e seus vínculos. Foto, filtros de agendamentos/crédito/débito, saldo e histórico ficam para etapas posteriores.

No painel e no app, Clientes abre a listagem. As ações **Novo cliente** e **Editar** abrem formulários em telas próprias. Cancelar ou salvar uma edição retorna à lista com a busca e o filtro anteriores. Criar um cliente abre a lista de ativos sem busca. Se a validação falhar, o formulário mantém o que foi digitado e mostra os erros junto aos campos.

**Catálogo básico de serviços (RF07, RF25, RF30–RF31, RNF01–RNF02).** Admin e Recepção gerenciam serviços e categorias da própria empresa. Profissional consulta o catálogo. A lista começa pelos serviços ativos, permite consultar inativos e buscar por nome ou categoria. O formulário exige nome, categoria de serviço, duração inteira positiva e preço a partir de, com valor não negativo e até duas casas decimais. Observações são opcionais. A desativação e a reativação preservam vínculos, reservas e vendas. A lista de categorias permite buscar, criar e renomear, com nomes únicos por empresa no catálogo de serviços. Uma categoria criada aparece no formulário de serviços dos dois canais. Painel e app preservam busca e filtro ao cancelar ou salvar uma edição e mostram erros junto aos campos. Os vínculos com profissionais e as comissões entram em RF06.

**Início do app (RF12, RF30, RNF02).** Após a autenticação, o app abre o Início com saudação, atalhos e até três próximos atendimentos do dia da empresa, a partir da consulta da agenda autorizada para o perfil. A navegação inferior dá acesso a Início, Agenda e Perfil, além de Equipe para Admin.

### 2.2 Requisitos técnicos e de publicação

**Persistência da sessão no app (RF01, RNF01).** A opção **Lembrar-me** no login vem desmarcada. Quando marcada, o app guarda o token no armazenamento seguro do aparelho e restaura a sessão até a expiração. Sem a seleção, o token fica em memória durante a execução do app. Sair remove a sessão local e solicita a revogação do token.

| ID | Requisito | Aceite |
|---|---|---|
| RNF01 | API HTTPS versionada para o app, com autenticação revogável e regras de negócio compartilhadas com a web. | O servidor valida empresa, perfil e alcance em cada operação. O app protege as credenciais de sessão em armazenamento seguro. App, painel e portal usam a mesma regra de disponibilidade e gravação de reservas. |
| RNF02 | App com fluxos operacionais próprios e identidade visual do projeto. | Login, agenda, clientes e comanda funcionam em iPhone e Android. O app informa falhas de conexão e conflitos de agenda. Gravações de reservas e financeiras dependem de conexão. |
| RNF03 | Política de privacidade pública e declarações de dados nas lojas. | Informar os dados coletados, suas finalidades e o tratamento aplicado, incluindo SDKs. Publicar a política e preencher App Privacy e Data safety. |
| RNF04 | Exclusão de conta compatível com as políticas das lojas. | Registrar a solicitação individual autenticada dentro do app e pela página web pública `/exclusao-de-conta`. O encerramento do estabelecimento segue RF28. Antes da submissão, definir retenção e prazo, operar o processamento da exclusão e comunicar a conclusão ao titular. |
| RNF05 | Preparação e submissão à App Store e à Google Play. | Testar nas duas plataformas, manter o backend acessível à revisão, fornecer conta de demonstração com dados fictícios, publicar os materiais das lojas e conferir as exigências vigentes de SDK, testes e revisão. |

Fontes das regras de publicação. [App Store Review Guidelines](https://developer.apple.com/app-store/review/guidelines/) · [Privacidade na App Store](https://developer.apple.com/app-store/app-privacy-details/) · [Exclusão de conta na Google Play](https://support.google.com/googleplay/android-developer/answer/13327111) · [Testes no Google Play](https://support.google.com/googleplay/android-developer/answer/14151465)

## 3. Regras propostas para implementação

Todas as regras desta seção são **[P]**, mesmo quando apoiadas por controles visíveis.

### 3.1 Isolamento, identidade e segurança

- Cada tabela operacional possui `empresa_id`; referências compostas `(empresa_id, id)` impedem relações entre empresas. Usuários pertencem a uma empresa; uma pessoa em várias empresas terá acessos separados nesta versão.
- **FKs não controlam leitura**: toda consulta exige empresa da sessão, nunca um valor arbitrário do cliente. Antes de expor dados, implementar autorização no servidor. O script não cria roles nem políticas RLS e não é uma API segura por si só.
- Senha com Argon2id/bcrypt na aplicação; nunca guardar senha original. Tokens/códigos de verificação, expiração e sessões exigirão implementação específica de autenticação; não estão modelados como fluxo confirmado.
- Telefone normalizado com país; não usar telefone como PK. Com `celular_repetido=false`, a aplicação bloqueia duplicados sob trava da linha da empresa; impedir desabilitar essa opção enquanto houver duplicados. Não há UNIQUE fixo em clientes, pois contrariaria a opção observada. Se houver mais de um cliente com mesmo telefone, o portal exige escolha após verificação e nunca mescla silenciosamente.
- Categoria deve ter o tipo do cadastro associado; DDL valida existência/empresa, aplicação valida tipo. Inativar catálogos com histórico em vez de apagá-los.

### 3.2 Agenda e reservas

- Horários instantâneos em `timestamptz`; jornada e feriados interpretados no fuso da empresa. Intervalos são `[início,fim)`: 09h–10h e 10h–11h são adjacentes.
- Restrição GiST com `btree_gist` impede sobreposição de reservas regulares, inclusive sob concorrência. Canceladas/excluídas não ocupam horário. Reservas finalizadas preservam sua ocupação histórica. Encaixes são exceção explícita e podem conflitar; todos os horários, inclusive encaixes, devem ser considerados indisponíveis no portal.
- DDL não compara agenda com ausências/feriados/jornada. A aplicação trava a linha do profissional em qualquer escrita de reserva, jornada ou ausência; alterações de feriado travam a empresa e seus profissionais em ordem de ID. Revalidar tudo na mesma transação. Encaixe interno pode ignorar conflito com reserva, mas não ausência/jornada/feriado.
- Ao criar ou alterar, confirmar que cada serviço pertence ao profissional. Reserva interna admite término ajustado; web calcula pela soma das durações. Horário que ultrapassa expediente não é ofertado. Nesta versão jornadas não atravessam meia-noite.
- Recorrências usam a mesma validação. Não repetir efeitos financeiros ao gerar/reexecutar ocorrências. A primeira ocorrência precisa ser válida; pendências futuras são registradas na auditoria e apresentadas ao gestor.
- `incluir_comanda=true` gera uma única comanda no dia local do atendimento, por tarefa diária ou ao abrir atendimento, em operação idempotente. Cancelar antes do atendimento cancela a comanda automática somente se vazia de operações financeiras. Ver comanda permite criá-la sob a mesma regra.
- Transições internas entre os quatro estados são permitidas a usuários com permissão; reservas canceladas que voltarem a ocupar horário são revalidadas. Alterar estado não altera venda/caixa. Excluir mantém trilha lógica.

### 3.3 Comandas, valores e saldos

- Total = soma de `quantidade × preço_unitário − desconto_do_item`, arredondado para centavos. Quantidades positivas, dinheiro decimal; não usar ponto flutuante. Cada item aponta para exatamente um serviço/produto/pacote.
- No fechamento, bloquear a comanda e validar itens, valores, pagamentos, saldo e estoque. Salvar tudo em uma transação: fechar, gerar comissão, baixar estoque, emitir direitos de pacote, consumir crédito e registrar fiado. Usar chaves de operação e unicidade para impedir efeitos repetidos.
- Soma dos pagamentos não estornados não excede total. Se menor, registrar diferença como dívida negativa em `movimentos_cliente`, natureza fiado. Quitação posterior adiciona pagamento e movimento positivo de fiado na mesma transação. Fechada não significa integralmente paga.
- Crédito pré-pago: depósito positivo; pagamento por saldo gera movimento negativo e exige saldo suficiente. Fiado e crédito aparecem separados em `vw_saldos_cliente`; saldo exibido consolidado = crédito + fiado. Crédito e saldo físico de caixa não são a mesma coisa.
- Reabertura de comanda com efeitos financeiros exige estorno dos efeitos antes da edição; nunca remover movimentos históricos. Estoque/crédito/caixa recebem contramovimentos. Comissões não liquidadas podem ser estornadas; com comissão liquidada bloquear reabertura até reversão do lote. Direitos de pacote já consumidos bloqueiam estorno da aquisição até reversão dos consumos. Após correção, reativar apurações existentes sob sua chave única, preservando eventos na auditoria.
- Taxa do cartão deriva do meio e parcelamento; líquido recebido = valor − taxa. Se houver desconto da taxa na comissão, base de cada item = líquido do item menos taxa proporcional. Arredondar a duas casas; diferença de centavos atribuída ao último item. “Saldo” não é uma receita recebida novamente.
- Produto controlado: fechar gera saída; estoque inicial é movimento próprio. Reverter venda gera entrada. Bloquear saída maior que saldo, sob trava do produto. `vw_estoque` calcula saldo; o DDL sozinho não impede estoque negativo.
- Despesas: total pago é soma das baixas sem estorno; bloquear soma acima da obrigação sob trava da despesa. Pendência = valor − pago; canceladas ficam fora dos totais correntes.
- Gaveta opcional: somente dinheiro físico movimenta caixa. Saldo esperado = inicial + movimentos assinados; contagem permite diferença informada. Reabertura é ação auditada com permissão; uma sessão aberta por empresa. Vendas por cartão/Pix não entram na gaveta.

### 3.4 Comissões e pacotes

- Comissão gerada uma vez por item/profissional no fechamento; base, percentual e valor ficam históricos. Serviço usa configuração padrão/individual; produto usa percentual do produto; pacote usa percentual próprio proposto. Base não inclui valores de outros itens.
- Aquisição de pacote congela composição e validade; consumo verifica cliente, serviço, quantidade disponível e expiração sob trava dos direitos. Atendimento coberto por pacote registra serviço com preço zero e consumo associado, sem uma segunda receita/comissão. Comissão do pacote é atribuída na venda; regra original de remuneração por sessão permanece não comprovada.
- Pagamento de comissão = soma das comissões selecionadas menos vales selecionados. Todos precisam pertencer ao mesmo profissional. Lote não pode ser negativo; excesso de vale permanece para o próximo lote. Não liquidar comissão estornada nem compensar vale cancelado; impedir desconto total maior que valor do vale sob trava.
- DDL impede incluir a mesma comissão em mais de um lote. Ao estornar lote, manter cabeçalho marcado, registrar auditoria e liberar suas associações em transação antes de novo pagamento; esta remoção de associações não apaga a comissão nem o registro auditado.
- Compras de pacote com quantidade fracionária não são permitidas pela aplicação: um item de aquisição representa um contrato. Compras repetidas usam itens separados.

### 3.5 Operação, dados e privacidade

- Fotos são referências a arquivos privados, não binários no banco. A aplicação deve controlar acesso e removê-las no expurgo.
- Slug e nomes de domínio identificam empresa; não concedem autorização. Usuários do portal não acessam cadastros financeiros.
- Relatórios calculam dados, sem tabela de “total de relatório”. Vendas por data local do fechamento, recebimentos por recebimento real; despesas por vencimento e baixas por pagamento. Filtrar todos os estados de cancelamento/estorno adequadamente. Faturamento, caixa e lucro não são sinônimos; custo histórico disponível ainda não constitui apuração contábil completa.
- Idioma/moeda são preferências; valores históricos não são convertidos quando moeda muda. Bloquear mudança de moeda com operações financeiras existentes nesta versão.
- Auditoria registra autor, entidade, ação e metadados mínimos. Tabelas não recebem atualização automática de trilha por trigger: a aplicação grava eventos na mesma transação das alterações relevantes.
- O SQL é uma criação inicial para banco vazio, não uma migração incremental. Sem DROP, seeds pessoais ou preços de assinatura fixos. Não define prazo legal de retenção nem integra pagamento, WhatsApp ou emissão fiscal.

## 4. Estrutura e execução

`schema.sql` contém tabelas, FKs, CHECKs, índices e três visões: `vw_estoque`, `vw_saldos_cliente`, `vw_totais_comanda`.

- PKs bigint identity; FKs operacionais compostas por empresa; `criado_em` em todas as tabelas. A coluna é criação, não data de toda operação financeira.
- Valores e descontos: `numeric(14,2)`; quantidades: `numeric(14,3)`; percentuais: `numeric(7,4)`. Moeda não é inferida de locale do servidor.
- Relacionamentos centrais: empresa 1:N cadastros; profissional N:N serviço; cliente 1:N agenda/comanda; agenda 1:N serviços e 0:1 comanda; comanda 1:N itens/pagamentos; pacote 1:N composição/aquisições; aquisição 1:N direitos/consumos; profissional 1:N comissões/vales/lotes.
- Regras agregadas e autorização descritas na seção 3 dependem da aplicação transacional. Ter uma FK não garante coincidência semântica entre cliente, item, profissional ou contrato: verificar essas relações no serviço de negócio.

Executar somente em banco descartável de validação ou banco novo destinado ao projeto:

```sh
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f schema.sql
```

A variável deve apontar para o destino correto e o usuário deve poder criar a extensão `btree_gist`. FKs usam restrição de exclusão padrão; exclusão física do estabelecimento exige rotina própria em ordem inversa de dependência.

## 5. Aceite e validação

| Cenário | Resultado esperado | Responsável |
|---|---|---|
| Cobertura | Todos os 70 arquivos relacionados a requisito; repetidos agrupados. | Documento |
| DDL inicial | Executar integralmente em PostgreSQL 16+ vazio, sem erro. | Banco |
| Isolamento | Referenciar cadastro de outra empresa falha por FK composta. Leitura cruzada também deve ser negada pelo servidor. | Banco + aplicação |
| Horários | Reservas regulares sobrepostas para o mesmo profissional falham; adjacentes ou profissionais diferentes passam. Cancelada libera vaga. | Banco |
| Concorrência web | Duas confirmações para a mesma vaga: uma conclui; outra recebe indisponibilidade sem gravação parcial. | Banco + aplicação |
| Disponibilidade | Almoço, ausência, feriado, profissional oculto ou serviço não habilitado impedem reserva pública. | Aplicação |
| Recorrência | Quinzenal soma 15 dias; mensal trata dia 31; conflito gera pendência sem encaixe implícito. | Aplicação |
| Fechamento | Repetir requisição não duplica comanda, comissão, baixa, dívida ou direito de pacote. | Banco + aplicação |
| Totais | R$ 100 com R$ 40 Pix + R$ 30 dinheiro gera R$ 30 de dívida; quitação posterior zera dívida sem duplicar receita. | Aplicação |
| Crédito | Depósito de R$ 100 e consumo de R$ 40 deixa crédito de R$ 60; consumo acima do saldo falha. | Aplicação |
| Comissão | Serviço de R$ 100, comissão 50%, taxa R$ 4: R$ 50 sem desconto de taxa, R$ 48 com desconto; vale de R$ 10 reduz pagamento para R$ 38. | Aplicação |
| Estoque | Entrada 10 e venda 2 deixam 8; estorno repõe 2; consumo concorrente não deixa saldo negativo. | Aplicação |
| Pacote | Comprar 4 sessões, consumir 1 deixa 3; mudar catálogo não altera contrato; quinta sessão ou sessão vencida falha. | Aplicação |
| Despesas | Obrigação de R$ 100 e baixa de R$ 30 deixam pendência R$ 70; sobrepagamento falha. | Aplicação |
| Permissões | Profissional com alcance próprio não lê/altera agenda/comissões alheias nem de outra empresa. | Aplicação |
| Cadastro e login (RF01, RF30, RF31) | Iniciar um cadastro no app e outro na web. Cada confirmação cria uma empresa com um Admin. O login por e-mail normalizado identifica a empresa certa. | Aplicação + banco |
| Equipe (RF05, RF25, RNF01) | Profissional e recepção recebem 403 na gestão de equipe. O Admin só usa convites e cadastros de sua empresa. E-mail já associado é rejeitado em outra empresa. A senha temporária bloqueia a agenda. | Aplicação + banco |
| Clientes (RF03, RF25, RF30–RF31, RNF01–RNF02) | Os três perfis operam o mesmo cadastro no app e no painel, limitado à empresa da sessão. Buscar por nome, telefone e e-mail, editar, desativar e reativar. Validar aniversário e aplicar a preferência de telefone duplicado. O app indica carregamento, lista vazia e falha de conexão. | Aplicação + banco + app |
| Serviços e categorias (RF07, RF25, RF30–RF31, RNF01–RNF02) | Admin e Recepção criam, editam e buscam serviços e categorias. Profissional apenas consulta. Buscar serviços por nome ou categoria, filtrar status, desativar e reativar. Validar duração, preço e categoria da própria empresa, excluir categorias de produtos da seleção e rejeitar nome de categoria repetido. As mudanças aparecem nos dois canais e os valores históricos ficam preservados. | Aplicação + banco + app |
| Convites (RF25, RF31) | Entrega automática por fila, falha visível com reenvio e aceite web pelo link do WhatsApp. Reemissão invalida o link anterior. Vencido, revogado ou usado é rejeitado. | Aplicação + fila |
| Solicitação individual (RNF04) | App e página web registram a solicitação na conta autenticada, separada do pedido de encerramento da barbearia. | Aplicação + banco |
| Duplicidade de telefone | Opção ligada permite duplicados; desligada rejeita novos duplicados; a regra de unicidade não pode ser habilitada sobre dados incompatíveis. | Aplicação |
| Relatórios | Dois itens e dois pagamentos não quadruplicam totais; estornos e uso de saldo não duplicam recebimentos. | Aplicação |

**Validação realizada:** o DDL foi executado em PostgreSQL 16.3 descartável e criou 46 tabelas e 3 visões. Os testes no banco aceitaram horários adjacentes e horários simultâneos de profissionais diferentes, rejeitaram referência a outra empresa e confirmaram que o cancelamento libera a vaga. Duas sessões concorrentes disputaram a mesma vaga e apenas uma inclusão foi confirmada. O levantamento inicial também mapeou as 70 capturas. Os fluxos da aplicação e os critérios de publicação serão testados após a implementação.

## 6. Inventário dos prints

IDs M01–M63 seguem ordem alfabética dos nomes (equivalente ao horário da captura). W01–W07 correspondem a `web/1.png` a `web/7.png`. Arquivos `:Zone.Identifier` são metadados de download, não imagens.

| ID | Arquivo | Requisitos |
|---|---|---|
| M01 | [Screenshot_20261127_202649_Salon Soft.jpg](<mobile/Screenshot_20261127_202649_Salon Soft.jpg>) | RF01 |
| M02 | [Screenshot_20261127_202728_Salon Soft.jpg](<mobile/Screenshot_20261127_202728_Salon Soft.jpg>) | RF01,RF02,RF29 |
| M03 | [Screenshot_20261127_202836_Salon Soft.jpg](<mobile/Screenshot_20261127_202836_Salon Soft.jpg>) | RF06,RF17 |
| M04 | [Screenshot_20261127_202852_Salon Soft.jpg](<mobile/Screenshot_20261127_202852_Salon Soft.jpg>) | RF06,RF17 |
| M05 | [Screenshot_20261127_203012_Salon Soft.jpg](<mobile/Screenshot_20261127_203012_Salon Soft.jpg>) | RF06,RF17 |
| M06 | [Screenshot_20261127_203023_Salon Soft.jpg](<mobile/Screenshot_20261127_203023_Salon Soft.jpg>) | RF06,RF17 |
| M07 | [Screenshot_20261127_203112_Salon Soft.jpg](<mobile/Screenshot_20261127_203112_Salon Soft.jpg>) | RF20 |
| M08 | [Screenshot_20261127_203142_Salon Soft.jpg](<mobile/Screenshot_20261127_203142_Salon Soft.jpg>) | RF21 |
| M09 | [Screenshot_20261127_203215_Salon Soft.jpg](<mobile/Screenshot_20261127_203215_Salon Soft.jpg>) | RF22 |
| M10 | [Screenshot_20261127_203220_Salon Soft.jpg](<mobile/Screenshot_20261127_203220_Salon Soft.jpg>) | RF22 |
| M11 | [Screenshot_20261127_203255_Salon Soft.jpg](<mobile/Screenshot_20261127_203255_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M12 | [Screenshot_20261127_203300_Salon Soft.jpg](<mobile/Screenshot_20261127_203300_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M13 | [Screenshot_20261127_203312_Salon Soft.jpg](<mobile/Screenshot_20261127_203312_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M14 | [Screenshot_20261127_203315_Salon Soft.jpg](<mobile/Screenshot_20261127_203315_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M15 | [Screenshot_20261127_203320_Salon Soft.jpg](<mobile/Screenshot_20261127_203320_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M16 | [Screenshot_20261127_203324_Salon Soft.jpg](<mobile/Screenshot_20261127_203324_Salon Soft.jpg>) | RF03,RF04,RF20 |
| M17 | [Screenshot_20261127_203338_Salon Soft.jpg](<mobile/Screenshot_20261127_203338_Salon Soft.jpg>) | RF05 |
| M18 | [Screenshot_20261127_203355_Salon Soft.jpg](<mobile/Screenshot_20261127_203355_Salon Soft.jpg>) | RF05 |
| M19 | [Screenshot_20261127_203406_Salon Soft.jpg](<mobile/Screenshot_20261127_203406_Salon Soft.jpg>) | RF05 |
| M20 | [Screenshot_20261127_203427_Salon Soft.jpg](<mobile/Screenshot_20261127_203427_Salon Soft.jpg>) | RF06 |
| M21 | [Screenshot_20261127_203551_Salon Soft.jpg](<mobile/Screenshot_20261127_203551_Salon Soft.jpg>) | RF23 |
| M22 | [Screenshot_20261127_203555_Salon Soft.jpg](<mobile/Screenshot_20261127_203555_Salon Soft.jpg>) | RF23 |
| M23 | [Screenshot_20261127_203603_Salon Soft.jpg](<mobile/Screenshot_20261127_203603_Salon Soft.jpg>) | RF23 |
| M24 | [Screenshot_20261127_203609_Salon Soft.jpg](<mobile/Screenshot_20261127_203609_Salon Soft.jpg>) | RF23 |
| M25 | [Screenshot_20261127_203630_Salon Soft.jpg](<mobile/Screenshot_20261127_203630_Salon Soft.jpg>) | RF06,RF07 |
| M26 | [Screenshot_20261127_203657_Salon Soft.jpg](<mobile/Screenshot_20261127_203657_Salon Soft.jpg>) | RF06,RF07 |
| M27 | [Screenshot_20261127_203702_Salon Soft.jpg](<mobile/Screenshot_20261127_203702_Salon Soft.jpg>) | RF06,RF07 |
| M28 | [Screenshot_20261127_203712_Salon Soft.jpg](<mobile/Screenshot_20261127_203712_Salon Soft.jpg>) | RF06,RF07 |
| M29 | [Screenshot_20261127_203729_Salon Soft.jpg](<mobile/Screenshot_20261127_203729_Salon Soft.jpg>) | RF06,RF07 |
| M30 | [Screenshot_20261127_203753_Salon Soft.jpg](<mobile/Screenshot_20261127_203753_Salon Soft.jpg>) | RF06,RF07 |
| M31 | [Screenshot_20261127_203807_Salon Soft.jpg](<mobile/Screenshot_20261127_203807_Salon Soft.jpg>) | RF08,RF09 |
| M32 | [Screenshot_20261127_203815_Salon Soft.jpg](<mobile/Screenshot_20261127_203815_Salon Soft.jpg>) | RF08,RF09 |
| M33 | [Screenshot_20261127_203825_Salon Soft.jpg](<mobile/Screenshot_20261127_203825_Salon Soft.jpg>) | RF08,RF09 |
| M34 | [Screenshot_20261127_203850_Salon Soft.jpg](<mobile/Screenshot_20261127_203850_Salon Soft.jpg>) | RF10 |
| M35 | [Screenshot_20261127_203901_Salon Soft.jpg](<mobile/Screenshot_20261127_203901_Salon Soft.jpg>) | RF11 |
| M36 | [Screenshot_20261127_203910_Salon Soft.jpg](<mobile/Screenshot_20261127_203910_Salon Soft.jpg>) | RF27 |
| M37 | [Screenshot_20261127_203919_Salon Soft.jpg](<mobile/Screenshot_20261127_203919_Salon Soft.jpg>) | RF01,RF27,RF29 |
| M38 | [Screenshot_20261127_203925_Salon Soft.jpg](<mobile/Screenshot_20261127_203925_Salon Soft.jpg>) | RF01,RF27,RF29 |
| M39 | [Screenshot_20261127_203941_Salon Soft.jpg](<mobile/Screenshot_20261127_203941_Salon Soft.jpg>) | RF01,RF27,RF29 |
| M40 | [Screenshot_20261127_203946_Salon Soft.jpg](<mobile/Screenshot_20261127_203946_Salon Soft.jpg>) | RF24 |
| M41 | [Screenshot_20261127_204003_Salon Soft.jpg](<mobile/Screenshot_20261127_204003_Salon Soft.jpg>) | RF25 |
| M42 | [Screenshot_20261127_204016_Salon Soft.jpg](<mobile/Screenshot_20261127_204016_Salon Soft.jpg>) | RF25 |
| M43 | [Screenshot_20261127_204048_Salon Soft.jpg](<mobile/Screenshot_20261127_204048_Salon Soft.jpg>) | RF26 |
| M44 | [Screenshot_20261127_204102_Salon Soft.jpg](<mobile/Screenshot_20261127_204102_Salon Soft.jpg>) | RF26 |
| M45 | [Screenshot_20261127_204110_Salon Soft.jpg](<mobile/Screenshot_20261127_204110_Salon Soft.jpg>) | RF28 |
| M46 | [Screenshot_20261127_204117_Salon Soft.jpg](<mobile/Screenshot_20261127_204117_Salon Soft.jpg>) | RF27,RF29 |
| M47 | [Screenshot_20261127_204121_Salon Soft.jpg](<mobile/Screenshot_20261127_204121_Salon Soft.jpg>) | RF27,RF29 |
| M48 | [Screenshot_20261127_204207_Salon Soft.jpg](<mobile/Screenshot_20261127_204207_Salon Soft.jpg>) | RF02 |
| M49 | [Screenshot_20261127_204213_Salon Soft.jpg](<mobile/Screenshot_20261127_204213_Salon Soft.jpg>) | RF02 |
| M50 | [Screenshot_20261127_204230_Salon Soft.jpg](<mobile/Screenshot_20261127_204230_Salon Soft.jpg>) | RF12 |
| M51 | [Screenshot_20261127_204234_Salon Soft.jpg](<mobile/Screenshot_20261127_204234_Salon Soft.jpg>) | RF12 |
| M52 | [Screenshot_20261127_204249_Salon Soft.jpg](<mobile/Screenshot_20261127_204249_Salon Soft.jpg>) | RF27 |
| M53 | [Screenshot_20261127_204300_Salon Soft.jpg](<mobile/Screenshot_20261127_204300_Salon Soft.jpg>) | RF16 |
| M54 | [Screenshot_20261127_204306_Salon Soft.jpg](<mobile/Screenshot_20261127_204306_Salon Soft.jpg>) | RF12 |
| M55 | [Screenshot_20261127_204324_Salon Soft.jpg](<mobile/Screenshot_20261127_204324_Salon Soft.jpg>) | RF12 |
| M56 | [Screenshot_20261127_204507_Salon Soft.jpg](<mobile/Screenshot_20261127_204507_Salon Soft.jpg>) | RF12 |
| M57 | [Screenshot_20261127_204510_Salon Soft.jpg](<mobile/Screenshot_20261127_204510_Salon Soft.jpg>) | RF13,RF16 |
| M58 | [Screenshot_20261127_204514_Salon Soft.jpg](<mobile/Screenshot_20261127_204514_Salon Soft.jpg>) | RF03,RF13,RF20 |
| M59 | [Screenshot_20261127_204518_Salon Soft.jpg](<mobile/Screenshot_20261127_204518_Salon Soft.jpg>) | RF03,RF13,RF20 |
| M60 | [Screenshot_20261127_204524_Salon Soft.jpg](<mobile/Screenshot_20261127_204524_Salon Soft.jpg>) | RF03,RF13,RF20 |
| M61 | [Screenshot_20261127_204530_Salon Soft.jpg](<mobile/Screenshot_20261127_204530_Salon Soft.jpg>) | RF13,RF14 |
| M62 | [Screenshot_20261127_204555_Salon Soft.jpg](<mobile/Screenshot_20261127_204555_Salon Soft.jpg>) | RF13,RF14 |
| M63 | [Screenshot_20261127_204609_Salon Soft.jpg](<mobile/Screenshot_20261127_204609_Salon Soft.jpg>) | RF15,RF20 |
| W01 | [web/1.png](web/1.png) | RF17,RF18 |
| W02 | [web/2.png](web/2.png) | RF17,RF18 |
| W03 | [web/3.png](web/3.png) | RF17,RF18 |
| W04 | [web/4.png](web/4.png) | RF17,RF18 |
| W05 | [web/5.png](web/5.png) | RF17,RF18 |
| W06 | [web/6.png](web/6.png) | RF19 |
| W07 | [web/7.png](web/7.png) | RF19 |

## 7. Dicionário de dados

Todas as tabelas e campos abaixo são modelagem proposta. NULL é permitido quando não há NOT NULL nem PK. Restrições de tabela e índices completos constam em `schema.sql`; não são repetidos em cada campo.

### empresas

Estabelecimentos independentes.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `nome` | `text NOT NULL` | Nome comercial |
| `slug` | `text NOT NULL UNIQUE` | Identificador do link público |
| `telefone` | `text` | Telefone normalizado |
| `foto_url` | `text` | Referência da imagem |
| `fuso` | `text NOT NULL DEFAULT 'America/Sao_Paulo'` | Fuso IANA |
| `idioma` | `text NOT NULL DEFAULT 'pt-BR'` | Idioma |
| `moeda` | `char(3) NOT NULL DEFAULT 'BRL'` | Moeda ISO |
| `pais` | `char(2) NOT NULL DEFAULT 'BR'` | País ISO |
| `ativo` | `boolean NOT NULL DEFAULT true` | Estabelecimento ativo |
| `exclusao_solicitada_em` | `timestamptz` | Solicitação de exclusão |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### planos

Catálogo comercial proposto.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `nome` | `text NOT NULL` | Nome |
| `preco_mensal` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço vigente |
| `recursos` | `jsonb NOT NULL DEFAULT '{}'::jsonb` | Mapa de recursos habilitados |
| `ativo` | `boolean NOT NULL DEFAULT true` | Disponível |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### assinaturas

Períodos de contratação.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `plano_id` | `bigint NOT NULL REFERENCES planos(id)` | Plano |
| `status` | `text NOT NULL` | teste, ativa, suspensa, cancelada ou expirada |
| `inicio` | `timestamptz NOT NULL` | Início |
| `fim` | `timestamptz` | Fim |
| `preco_contratado` | `numeric(14,2) NOT NULL DEFAULT 0` | Valor histórico |
| `referencia_externa` | `text` | Referência de cobrança, sem dados de cartão |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### configuracoes

Preferências operacionais por empresa.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `celular_repetido` | `boolean NOT NULL DEFAULT false` | Permitir telefone duplicado |
| `gaveta_caixa` | `boolean NOT NULL DEFAULT false` | Controlar dinheiro na gaveta |
| `comandas_anteriores` | `boolean NOT NULL DEFAULT true` | Exibir pendências antigas |
| `pacotes` | `boolean NOT NULL DEFAULT true` | Habilitar pacotes |
| `custo_produtos` | `boolean NOT NULL DEFAULT false` | Controlar custo de produtos |
| `auxiliares` | `boolean NOT NULL DEFAULT false` | Habilitar auxiliares |
| `estoque` | `boolean NOT NULL DEFAULT true` | Habilitar estoque |
| `fornecedores` | `boolean NOT NULL DEFAULT true` | Habilitar fornecedores |
| `descontar_taxa_comissao` | `boolean NOT NULL DEFAULT false` | Descontar taxa antes de calcular comissão |
| `taxa_debito` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual débito |
| `taxa_credito` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual crédito à vista |
| `taxa_credito_parcelado` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual crédito parcelado |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### perfis

Perfis gestor, profissional e recepcionista.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Nome do perfil |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### permissoes_perfil

Permissões configuráveis por ação.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `perfil_id` | `bigint NOT NULL` | Perfil |
| `recurso` | `text NOT NULL` | agenda, clientes, caixa etc. |
| `acao` | `text NOT NULL` | ver, criar, alterar, excluir, reabrir etc. |
| `alcance` | `text NOT NULL` | nenhum, proprio ou todos |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### usuarios

Acessos da empresa.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `perfil_id` | `bigint NOT NULL` | Perfil de acesso |
| `nome` | `text NOT NULL` | Nome |
| `telefone` | `text` | Contato opcional |
| `email` | `text UNIQUE` | Login normalizado, obrigatório em novos acessos. Contas legadas podem exigir atribuição de e-mail antes do login. |
| `email_verificado_em` | `timestamptz` | Confirmação por link recebido por e-mail |
| `troca_senha_obrigatoria` | `boolean NOT NULL DEFAULT false` | Bloqueia operações até trocar a senha temporária |
| `exclusao_solicitada_em` | `timestamptz` | Solicitação de exclusão individual |
| `senha_hash` | `text NOT NULL` | Hash seguro; nunca senha original |
| `ativo` | `boolean NOT NULL DEFAULT true` | Acesso ativo |
| `telefone_verificado_em` | `timestamptz` | Confirmação do telefone |
| `versao_termos` | `text` | Versão aceita |
| `termos_aceitos_em` | `timestamptz` | Aceite |
| `treinamento_whatsapp` | `boolean NOT NULL DEFAULT false` | Preferência de treinamento |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### cadastros_empresa e convites_equipe

`cadastros_empresa` mantém o e-mail e os nomes informados até a confirmação. `convites_equipe` mantém a empresa, o e-mail, o perfil, o canal e o vínculo opcional de profissional. Ambos guardam o hash do token com expiração de 48 horas. O convite registra aceite, revogação e estado do envio por e-mail. A reemissão troca o hash imediatamente.

### clientes

Cadastro de clientes.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Nome |
| `telefone` | `text` | Telefone normalizado; opcional no cadastro interno |
| `email` | `text` | E-mail |
| `aniversario_dia` | `smallint` | Dia sem exigir ano |
| `aniversario_mes` | `smallint` | Mês |
| `foto_url` | `text` | Referência da foto |
| `observacoes` | `text` | Observações |
| `ativo` | `boolean NOT NULL DEFAULT true` | Cadastro ativo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### profissionais

Profissionais com ou sem acesso.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `usuario_id` | `bigint` | Acesso opcional |
| `nome` | `text NOT NULL` | Nome |
| `especialidade` | `text` | Especialidade |
| `telefone` | `text` | Celular |
| `foto_url` | `text` | Foto |
| `realiza_servicos` | `boolean NOT NULL DEFAULT true` | Atende clientes |
| `recebe_comissao` | `boolean NOT NULL DEFAULT true` | Recebe comissão |
| `ordem_agenda` | `integer NOT NULL DEFAULT 0` | Ordem de exibição |
| `aniversario_dia` | `smallint` | Dia |
| `aniversario_mes` | `smallint` | Mês |
| `observacoes` | `text` | Observações |
| `ativo` | `boolean NOT NULL DEFAULT true` | Cadastro ativo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### horarios_profissional

Jornada e almoço semanais.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `dia_semana` | `smallint NOT NULL` | 0 domingo a 6 sábado |
| `habilitado` | `boolean NOT NULL DEFAULT true` | Atende neste dia |
| `inicio` | `time NOT NULL` | Início da jornada |
| `fim` | `time NOT NULL` | Fim da jornada |
| `almoco_inicio` | `time` | Início da pausa |
| `almoco_fim` | `time` | Fim da pausa |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### categorias

Categorias por tipo de catálogo.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Nome |
| `tipo` | `text NOT NULL` | servico ou produto |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### servicos

Serviços e comissão padrão.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `categoria_id` | `bigint NOT NULL` | Categoria de serviço |
| `nome` | `text NOT NULL` | Nome |
| `duracao_minutos` | `integer NOT NULL` | Duração |
| `preco_base` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço a partir de |
| `observacoes` | `text` | Observações |
| `comissao_individual` | `boolean NOT NULL DEFAULT false` | Usar regra por profissional |
| `comissao_padrao` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual padrão |
| `ativo` | `boolean NOT NULL DEFAULT true` | Disponível |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### profissional_servicos

Serviços habilitados e comissão individual.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `servico_id` | `bigint NOT NULL` | Serviço |
| `comissao_percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual individual |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### fornecedores

Cadastro mínimo proposto; formulário ausente.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Nome |
| `telefone` | `text` | Telefone |
| `email` | `text` | E-mail |
| `documento` | `text` | CPF/CNPJ opcional |
| `observacoes` | `text` | Observações |
| `ativo` | `boolean NOT NULL DEFAULT true` | Ativo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### produtos

Produtos para venda ou consumo interno.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `categoria_id` | `bigint NOT NULL` | Categoria de produto |
| `nome` | `text NOT NULL` | Nome |
| `foto_url` | `text` | Foto |
| `marca` | `text` | Marca opcional |
| `codigo` | `text` | Código opcional |
| `vendavel` | `boolean NOT NULL DEFAULT true` | Pode vender |
| `preco` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço |
| `comissao_percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Comissão de venda |
| `controla_estoque` | `boolean NOT NULL DEFAULT true` | Controlar saldo |
| `estoque_minimo` | `numeric(14,3) NOT NULL DEFAULT 0` | Quantidade mínima |
| `custo_referencia` | `numeric(14,2) NOT NULL DEFAULT 0` | Custo unitário proposto |
| `ativo` | `boolean NOT NULL DEFAULT true` | Ativo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### produto_fornecedores

Associação proposta entre produtos e fornecedores.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `produto_id` | `bigint NOT NULL` | Produto |
| `fornecedor_id` | `bigint NOT NULL` | Fornecedor |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### pacotes

Definição mínima proposta para pacotes.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Nome |
| `preco` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço |
| `validade_dias` | `integer` | Validade a contar da aquisição; nulo sem prazo |
| `comissao_percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Comissão na venda |
| `ativo` | `boolean NOT NULL DEFAULT true` | Ativo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### pacote_servicos

Composição proposta dos pacotes.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `pacote_id` | `bigint NOT NULL` | Pacote |
| `servico_id` | `bigint NOT NULL` | Serviço |
| `quantidade` | `integer NOT NULL` | Sessões incluídas |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### config_agendamento

Configuração de reservas públicas.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `ativo` | `boolean NOT NULL DEFAULT true` | Link público ativo |
| `intervalo_minutos` | `integer NOT NULL DEFAULT 30` | Passo dos horários |
| `mostrar_precos` | `boolean NOT NULL DEFAULT true` | Exibir preço |
| `agrupar_categoria` | `boolean NOT NULL DEFAULT false` | Agrupar serviços |
| `inicio_grade` | `time NOT NULL DEFAULT '08:00'` | Início visual da agenda |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### profissionais_online

Visibilidade pública do profissional.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `visivel` | `boolean NOT NULL DEFAULT true` | Mostrar no link |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### preferencias_usuario

Modo de exibição por usuário.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `usuario_id` | `bigint NOT NULL` | Usuário |
| `modo_agenda` | `text NOT NULL DEFAULT 'calendario'` | calendario ou lista |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### feriados

Dias sem atendimento.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `data` | `date NOT NULL` | Data local |
| `descricao` | `text NOT NULL` | Descrição |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### ausencias

Bloqueios pontuais de um profissional.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `inicio` | `timestamptz NOT NULL` | Início |
| `fim` | `timestamptz NOT NULL` | Fim |
| `motivo` | `text` | Motivo |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### recorrencias

Regra de repetição; ocorrências materializadas.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `frequencia` | `text NOT NULL` | semanal, quinzenal ou mensal |
| `inicio` | `date NOT NULL` | Primeira data |
| `fim` | `date` | Limite da série; nulo sem fim |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### agendamentos

Reserva interna ou pública.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_id` | `bigint NOT NULL` | Cliente |
| `profissional_id` | `bigint NOT NULL` | Responsável |
| `recorrencia_id` | `bigint` | Série opcional |
| `inicio` | `timestamptz NOT NULL` | Início |
| `fim` | `timestamptz NOT NULL` | Fim |
| `status` | `text NOT NULL DEFAULT 'agendado'` | Estado observado |
| `origem` | `text NOT NULL DEFAULT 'interno'` | interno ou web |
| `encaixe` | `boolean NOT NULL DEFAULT false` | Exceção explícita de conflito proposta |
| `incluir_comanda` | `boolean NOT NULL DEFAULT true` | Gerar comanda no dia |
| `observacoes` | `text` | Observações |
| `excluido_em` | `timestamptz` | Exclusão lógica |
| `chave_operacao` | `text` | Chave de idempotência proposta |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### agendamento_servicos

Serviços e valores registrados na reserva.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `agendamento_id` | `bigint NOT NULL` | Reserva |
| `servico_id` | `bigint NOT NULL` | Serviço |
| `preco_estimado` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço histórico estimado |
| `duracao_minutos` | `integer NOT NULL` | Duração histórica |
| `ordem` | `integer NOT NULL DEFAULT 0` | Ordem |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### caixas

Sessões opcionais de controle da gaveta.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `usuario_abertura_id` | `bigint NOT NULL` | Quem abriu |
| `aberto_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Abertura |
| `fechado_em` | `timestamptz` | Fechamento |
| `saldo_inicial` | `numeric(14,2) NOT NULL DEFAULT 0` | Dinheiro inicial |
| `saldo_contado` | `numeric(14,2)` | Contagem no fechamento |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### comandas

Atendimentos e vendas.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_id` | `bigint NOT NULL` | Cliente |
| `agendamento_id` | `bigint` | Reserva que originou a comanda |
| `caixa_id` | `bigint` | Sessão opcional |
| `status` | `text NOT NULL DEFAULT 'aberta'` | aberta, fechada ou cancelada |
| `data_operacao` | `date NOT NULL` | Dia comercial |
| `fechada_em` | `timestamptz` | Fechamento |
| `observacoes` | `text` | Observações |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### comanda_itens

Itens com preço e comissão históricos.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `comanda_id` | `bigint NOT NULL` | Comanda |
| `servico_id` | `bigint` | Serviço opcional |
| `produto_id` | `bigint` | Produto opcional |
| `pacote_id` | `bigint` | Pacote opcional |
| `profissional_id` | `bigint` | Responsável opcional |
| `descricao` | `text NOT NULL` | Descrição histórica |
| `quantidade` | `numeric(14,3) NOT NULL DEFAULT 1` | Quantidade |
| `preco_unitario` | `numeric(14,2) NOT NULL DEFAULT 0` | Preço unitário histórico |
| `desconto` | `numeric(14,2) NOT NULL DEFAULT 0` | Desconto total do item |
| `comissao_percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual aplicado |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### pagamentos

Recebimentos; múltiplos por comanda.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `comanda_id` | `bigint NOT NULL` | Comanda |
| `meio` | `text NOT NULL` | pix, debito, credito, dinheiro ou saldo |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Valor recebido |
| `taxa_percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Taxa histórica |
| `taxa_valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Taxa monetária histórica |
| `parcelas` | `integer NOT NULL DEFAULT 1` | Parcelas |
| `recebido_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Data de recebimento |
| `estornado_em` | `timestamptz` | Estorno |
| `chave_operacao` | `text` | Idempotência |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### movimentos_cliente

Livro de crédito e dívida; valores assinados.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_id` | `bigint NOT NULL` | Cliente |
| `comanda_id` | `bigint` | Comanda relacionada |
| `pagamento_id` | `bigint` | Recebimento relacionado |
| `natureza` | `text NOT NULL` | credito ou fiado |
| `tipo` | `text NOT NULL` | deposito, consumo, divida, quitacao, ajuste ou estorno |
| `valor` | `numeric(14,2) NOT NULL` | Crédito positivo; débito negativo |
| `observacoes` | `text` | Motivo |
| `chave_operacao` | `text` | Idempotência |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### categorias_despesa

Categorias propostas de despesas.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `nome` | `text NOT NULL` | Descrição |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### despesas

Obrigações a pagar.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `categoria_id` | `bigint` | Categoria opcional |
| `fornecedor_id` | `bigint` | Fornecedor opcional |
| `descricao` | `text NOT NULL` | Descrição |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Total previsto |
| `vencimento` | `date NOT NULL` | Vencimento |
| `cancelada` | `boolean NOT NULL DEFAULT false` | Despesa cancelada |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### despesa_pagamentos

Baixas parciais propostas de despesas.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `despesa_id` | `bigint NOT NULL` | Despesa |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Valor pago |
| `pago_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Pagamento |
| `meio` | `text` | Meio |
| `estornado_em` | `timestamptz` | Estorno |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### movimentos_estoque

Livro de entradas, saídas e ajustes.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `produto_id` | `bigint NOT NULL` | Produto |
| `comanda_item_id` | `bigint` | Venda/consumo relacionado |
| `fornecedor_id` | `bigint` | Origem opcional |
| `quantidade` | `numeric(14,3) NOT NULL` | Entrada positiva; saída negativa |
| `custo_unitario` | `numeric(14,2) NOT NULL DEFAULT 0` | Custo histórico |
| `motivo` | `text NOT NULL` | inicial, compra, venda, consumo, ajuste ou estorno |
| `chave_operacao` | `text` | Idempotência |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### cliente_pacotes

Pacotes adquiridos; direitos congelados nos itens.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_id` | `bigint NOT NULL` | Cliente |
| `pacote_id` | `bigint NOT NULL` | Pacote |
| `comanda_item_id` | `bigint NOT NULL` | Item de aquisição |
| `expira_em` | `date` | Validade histórica |
| `cancelado` | `boolean NOT NULL DEFAULT false` | Aquisição cancelada |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### cliente_pacote_itens

Quantidade contratada por serviço.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_pacote_id` | `bigint NOT NULL` | Aquisição |
| `servico_id` | `bigint NOT NULL` | Serviço |
| `quantidade` | `integer NOT NULL` | Direito contratado |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### consumos_pacote

Consumos vinculados ao atendimento.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `cliente_pacote_item_id` | `bigint NOT NULL` | Direito contratado |
| `comanda_item_id` | `bigint NOT NULL` | Serviço realizado |
| `quantidade` | `integer NOT NULL DEFAULT 1` | Sessões consumidas |
| `estornado_em` | `timestamptz` | Devolução das sessões |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### comissoes

Apuração imutável por item.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `comanda_item_id` | `bigint NOT NULL` | Origem |
| `profissional_id` | `bigint NOT NULL` | Beneficiário |
| `base_calculo` | `numeric(14,2) NOT NULL DEFAULT 0` | Base após descontos configurados |
| `percentual` | `numeric(7,4) NOT NULL DEFAULT 0` | Percentual histórico |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Valor apurado |
| `estornada_em` | `timestamptz` | Reversão |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### vales

Adiantamentos ao profissional.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Adiantamento |
| `observacoes` | `text` | Observações |
| `cancelado_em` | `timestamptz` | Cancelamento |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### pagamentos_comissao

Lotes de liquidação de comissões.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `profissional_id` | `bigint NOT NULL` | Profissional |
| `periodo_inicio` | `date NOT NULL` | Início da apuração |
| `periodo_fim` | `date NOT NULL` | Fim da apuração |
| `valor_pago` | `numeric(14,2) NOT NULL DEFAULT 0` | Líquido pago |
| `pago_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Pagamento |
| `estornado_em` | `timestamptz` | Estorno |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### liquidacoes_comissao

Comissões incluídas num pagamento.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `pagamento_comissao_id` | `bigint NOT NULL` | Lote |
| `comissao_id` | `bigint NOT NULL` | Comissão |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### descontos_vale

Compensação parcial de vales nos pagamentos.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `pagamento_comissao_id` | `bigint NOT NULL` | Lote |
| `vale_id` | `bigint NOT NULL` | Vale |
| `valor` | `numeric(14,2) NOT NULL DEFAULT 0` | Valor descontado |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### movimentos_caixa

Dinheiro físico; evita confundir venda e recebimento.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `caixa_id` | `bigint NOT NULL` | Sessão |
| `pagamento_id` | `bigint` | Recebimento relacionado |
| `despesa_pagamento_id` | `bigint` | Despesa relacionada |
| `tipo` | `text NOT NULL` | recebimento, despesa, suprimento, sangria ou estorno |
| `valor` | `numeric(14,2) NOT NULL` | Entrada positiva; saída negativa |
| `chave_operacao` | `text` | Idempotência |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### modelos_mensagem

Textos de aniversário e confirmação.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `tipo` | `text NOT NULL` | aniversario ou confirmacao |
| `texto` | `text NOT NULL` | Texto com variáveis |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |

### auditoria

Registro técnico mínimo proposto.

| Campo | Tipo / restrição | Finalidade |
|---|---|---|
| `id` | `bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identificador |
| `empresa_id` | `bigint NOT NULL REFERENCES empresas(id)` | Empresa proprietária |
| `usuario_id` | `bigint` | Autor opcional |
| `entidade` | `text NOT NULL` | Tipo de registro |
| `registro_id` | `bigint NOT NULL` | Identificador lógico; sem FK polimórfica |
| `acao` | `text NOT NULL` | Ação |
| `detalhes` | `jsonb NOT NULL DEFAULT '{}'::jsonb` | Metadados sem senhas ou dados sensíveis desnecessários |
| `criado_em` | `timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP` | Criação |


**Decisão aprovada — RF06, RF17–RF18, RF25, RF30 e RNF01–RNF02.** Admin configura e compartilha o link no painel e no app, incluindo visibilidade, serviços e jornada semanal com almoço por profissional. Esses vínculos básicos de RF06 entram nesta entrega; comissões continuam na etapa própria. Cliente reserva no navegador, com carrinho temporário e conclusão atômica. Cadastro único e ativo com o celular informado é reutilizado sem expor nem alterar dados; cadastros ambíguos exigem contato com a barbearia. RF19 foi antecipado conforme a decisão atual de acesso por celular registrada abaixo. A consulta de horários oferece os próximos 90 dias.


**Decisão anterior de RF19, substituída pela decisão de acesso por celular abaixo.** Implementar Meus agendamentos com código de celular válido por 5 minutos, até 5 tentativas por desafio e sessão verificada por empresa/celular por 30 minutos. A consulta retorna até 100 reservas, sem revelar cadastros de outros celulares. Cancelamento público altera estado para cancelado e libera o horário; aceita somente reservas futuras agendadas/confirmadas sem comanda não cancelada. Preservar operações financeiras e orientar contato com a barbearia nos demais casos. Repetir cancelamento é idempotente. A entrega de código depende de provedor SMS/WhatsApp ainda a definir pelo usuário; sem configuração, o servidor informa indisponibilidade e não libera acesso.


**RF19 — acesso por celular, decisão atual autorizada em 02/12/2026 (W06–W07).** O modal “Confirme o seu número” solicita o celular usado para reservar. Confirmar abre Meus agendamentos diretamente, sem envio ou validação de código. A sessão de consulta dura 30 minutos e fica limitada à empresa e ao telefone normalizado; não representa verificação de posse. Informar um número permite consultar e cancelar as reservas correspondentes. Esta decisão substitui a exigência anterior de OTP e dispensa provedor SMS/WhatsApp. Trocar número ou sair elimina a sessão anterior. Mantêm-se os critérios de cancelamento futuro, idempotência, preservação do histórico e bloqueio de comanda ativa.


**Equipe e acessos — decisão atual de 02/12/2026 (RF05, RF25, RF30–RF31, RNF01–RNF02).** Web e app abrem uma listagem minimalista de contas com login: foto ou iniciais, nome/e-mail, celular, perfil e status. Busca por nome, e-mail e celular, filtros de perfil e ativos/inativos/todos (ativos por padrão). Novo acesso e edição ficam em formulários separados, preservando busca/filtros ao voltar. A edição permite nome, e-mail, celular, foto, status e troca Profissional/Recepção; perfil/status de Admin são protegidos no servidor. Nome/celular/foto são sincronizados com o profissional vinculado. A troca para Recepção preserva serviços/jornada/reservas; a volta a Profissional reutiliza o vínculo. Na ausência de vínculo, pode vincular profissional ativo sem login ou criar um novo. A desativação do acesso não desativa o atendimento. Profissionais existentes sem login são regularizados por Novo acesso, sem gerar credenciais automaticamente. Fotos privadas aceitam JPEG/PNG/WebP de até 5 MB, com verificação do arquivo e leitura autenticada por Admin da empresa.

Criação de convites e acompanhamento ficam ocultos nas interfaces nesta etapa, substituindo a exibição/reenvio prevista na interface do RF31. APIs e aceite dos convites já emitidos permanecem funcionais para compatibilidade. Não se exige operação de convites pela tela para o aceite desta entrega.


**Correção de fotos — RF05, RF12 e RF17 (02/12/2026).** A foto sincronizada da conta/profissional é exibida na agenda autenticada web/mobile e nos próximos atendimentos do app. A leitura reaplica empresa e alcance próprio/todos da agenda; a foto privada de equipe permanece restrita ao Admin. Na seleção de profissional no portal, a foto é disponibilizada somente enquanto empresa/link e profissional estiverem ativos, visíveis, realizando serviços e vinculados a serviço reservável. O arquivo não é publicado em diretório estático: endpoint público revalida essas condições. Payloads retornam URL de mídia com versão, sem caminho de arquivo. No app, a origem é resolvida pela API configurada no aparelho; credenciais são enviadas apenas ao backend. Falha ou ausência de imagem exibe iniciais/avatar. Trocar/remover foto invalida a URL e a apresentação anterior.
