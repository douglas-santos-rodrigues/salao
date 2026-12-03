-- Modelo proposto a partir de prints do Salon Soft, com decisões aprovadas para o Barbearia.
-- PostgreSQL 16+. Executar em banco vazio, com permissão para btree_gist.
-- Sem dados pessoais, preços comerciais fixos ou conexão com produção.
BEGIN;
CREATE EXTENSION IF NOT EXISTS btree_gist;
-- Estabelecimentos independentes
CREATE TABLE empresas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL,
    slug text NOT NULL UNIQUE,
    telefone text,
    foto_url text,
    fuso text NOT NULL DEFAULT 'America/Sao_Paulo',
    idioma text NOT NULL DEFAULT 'pt-BR',
    moeda char(3) NOT NULL DEFAULT 'BRL',
    pais char(2) NOT NULL DEFAULT 'BR',
    ativo boolean NOT NULL DEFAULT true,
    exclusao_solicitada_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Catálogo comercial proposto
CREATE TABLE planos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL,
    preco_mensal numeric(14,2) NOT NULL DEFAULT 0,
    recursos jsonb NOT NULL DEFAULT '{}'::jsonb,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (preco_mensal >= 0),
    UNIQUE (nome)
);

-- Períodos de contratação
CREATE TABLE assinaturas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    plano_id bigint NOT NULL REFERENCES planos(id),
    status text NOT NULL,
    inicio timestamptz NOT NULL,
    fim timestamptz,
    preco_contratado numeric(14,2) NOT NULL DEFAULT 0,
    referencia_externa text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (status IN ('teste','ativa','suspensa','cancelada','expirada')),
    CHECK (fim IS NULL OR fim > inicio),
    CHECK (preco_contratado >= 0)
);

-- Preferências operacionais por empresa
CREATE TABLE configuracoes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    celular_repetido boolean NOT NULL DEFAULT false,
    gaveta_caixa boolean NOT NULL DEFAULT false,
    comandas_anteriores boolean NOT NULL DEFAULT true,
    pacotes boolean NOT NULL DEFAULT true,
    custo_produtos boolean NOT NULL DEFAULT false,
    auxiliares boolean NOT NULL DEFAULT false,
    estoque boolean NOT NULL DEFAULT true,
    fornecedores boolean NOT NULL DEFAULT true,
    descontar_taxa_comissao boolean NOT NULL DEFAULT false,
    taxa_debito numeric(7,4) NOT NULL DEFAULT 0,
    taxa_credito numeric(7,4) NOT NULL DEFAULT 0,
    taxa_credito_parcelado numeric(7,4) NOT NULL DEFAULT 0,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (taxa_debito BETWEEN 0 AND 100),
    CHECK (taxa_credito BETWEEN 0 AND 100),
    CHECK (taxa_credito_parcelado BETWEEN 0 AND 100),
    UNIQUE (empresa_id)
);

-- Perfis gestor, profissional e recepcionista
CREATE TABLE perfis (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    UNIQUE (empresa_id, nome)
);

-- Permissões configuráveis por ação
CREATE TABLE permissoes_perfil (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    perfil_id bigint NOT NULL,
    recurso text NOT NULL,
    acao text NOT NULL,
    alcance text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, perfil_id) REFERENCES perfis(empresa_id, id),
    CHECK (alcance IN ('nenhum','proprio','todos')),
    UNIQUE (empresa_id, perfil_id, recurso, acao)
);
CREATE INDEX ix_permissoes_perfil_perfil_id ON permissoes_perfil(empresa_id, perfil_id);

-- Acessos da empresa
CREATE TABLE usuarios (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    perfil_id bigint NOT NULL,
    nome text NOT NULL,
    telefone text,
    foto_url text,
    email text,
    email_verificado_em timestamptz,
    troca_senha_obrigatoria boolean NOT NULL DEFAULT false,
    exclusao_solicitada_em timestamptz,
    senha_hash text NOT NULL,
    ativo boolean NOT NULL DEFAULT true,
    telefone_verificado_em timestamptz,
    versao_termos text,
    termos_aceitos_em timestamptz,
    treinamento_whatsapp boolean NOT NULL DEFAULT false,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, perfil_id) REFERENCES perfis(empresa_id, id),
    UNIQUE (empresa_id, telefone),
    CONSTRAINT usuarios_email_canonico CHECK (email = lower(btrim(email)) AND email !~ '[[:space:]]'),
    CONSTRAINT usuarios_email_unico UNIQUE (email)
);
CREATE INDEX ix_usuarios_perfil_id ON usuarios(empresa_id, perfil_id);

CREATE TABLE cadastros_empresa (
    email text PRIMARY KEY,
    nome text NOT NULL,
    empresa_nome text NOT NULL,
    token_hash char(64) NOT NULL UNIQUE,
    expira_em timestamptz NOT NULL
);

-- Cadastro de clientes
CREATE TABLE clientes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    telefone text,
    email text,
    aniversario_dia smallint,
    aniversario_mes smallint,
    foto_url text,
    observacoes text,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK ((aniversario_dia IS NULL) = (aniversario_mes IS NULL)),
    CHECK (aniversario_mes BETWEEN 1 AND 12),
    CHECK (aniversario_dia BETWEEN 1 AND CASE aniversario_mes WHEN 2 THEN 29 WHEN 4 THEN 30 WHEN 6 THEN 30 WHEN 9 THEN 30 WHEN 11 THEN 30 ELSE 31 END)
);

-- Profissionais com ou sem acesso
CREATE TABLE profissionais (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    usuario_id bigint,
    nome text NOT NULL,
    especialidade text,
    telefone text,
    foto_url text,
    realiza_servicos boolean NOT NULL DEFAULT true,
    recebe_comissao boolean NOT NULL DEFAULT true,
    ordem_agenda integer NOT NULL DEFAULT 0,
    aniversario_dia smallint,
    aniversario_mes smallint,
    observacoes text,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios(empresa_id, id),
    CHECK (ordem_agenda >= 0),
    CHECK ((aniversario_dia IS NULL) = (aniversario_mes IS NULL)),
    CHECK (aniversario_mes BETWEEN 1 AND 12),
    CHECK (aniversario_dia BETWEEN 1 AND CASE aniversario_mes WHEN 2 THEN 29 WHEN 4 THEN 30 WHEN 6 THEN 30 WHEN 9 THEN 30 WHEN 11 THEN 30 ELSE 31 END),
    UNIQUE (empresa_id, usuario_id)
);
CREATE INDEX ix_profissionais_usuario_id ON profissionais(empresa_id, usuario_id);

CREATE TABLE convites_equipe (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint,
    email text NOT NULL,
    nome text NOT NULL,
    perfil text NOT NULL CHECK (perfil IN ('profissional', 'recepcionista')),
    canal text NOT NULL CHECK (canal IN ('email', 'whatsapp')),
    token_hash char(64) NOT NULL UNIQUE,
    expira_em timestamptz NOT NULL,
    usado_em timestamptz,
    revogado_em timestamptz,
    envio text CHECK (envio IN ('pendente', 'enviado', 'falhou')),
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (profissional_id IS NULL OR perfil = 'profissional')
);
CREATE INDEX ix_convites_equipe_empresa ON convites_equipe(empresa_id, email);

-- Jornada e almoço semanais
CREATE TABLE horarios_profissional (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    dia_semana smallint NOT NULL,
    habilitado boolean NOT NULL DEFAULT true,
    inicio time NOT NULL,
    fim time NOT NULL,
    almoco_inicio time,
    almoco_fim time,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (dia_semana BETWEEN 0 AND 6),
    CHECK (fim > inicio),
    CHECK ((almoco_inicio IS NULL) = (almoco_fim IS NULL)),
    CHECK (almoco_inicio IS NULL OR (almoco_inicio >= inicio AND almoco_fim <= fim AND almoco_fim > almoco_inicio)),
    UNIQUE (empresa_id, profissional_id, dia_semana)
);
CREATE INDEX ix_horarios_profissional_profissional_id ON horarios_profissional(empresa_id, profissional_id);

-- Categorias por tipo de catálogo
CREATE TABLE categorias (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    tipo text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (tipo IN ('servico','produto')),
    UNIQUE (empresa_id, tipo, nome)
);

-- Serviços e comissão padrão
CREATE TABLE servicos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    categoria_id bigint NOT NULL,
    nome text NOT NULL,
    duracao_minutos integer NOT NULL,
    preco_base numeric(14,2) NOT NULL DEFAULT 0,
    observacoes text,
    comissao_individual boolean NOT NULL DEFAULT false,
    comissao_padrao numeric(7,4) NOT NULL DEFAULT 0,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias(empresa_id, id),
    CHECK (duracao_minutos > 0),
    CHECK (preco_base >= 0),
    CHECK (comissao_padrao BETWEEN 0 AND 100)
);
CREATE INDEX ix_servicos_categoria_id ON servicos(empresa_id, categoria_id);

-- Serviços habilitados e comissão individual
CREATE TABLE profissional_servicos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    servico_id bigint NOT NULL,
    comissao_percentual numeric(7,4) NOT NULL DEFAULT 0,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    FOREIGN KEY (empresa_id, servico_id) REFERENCES servicos(empresa_id, id),
    CHECK (comissao_percentual BETWEEN 0 AND 100),
    UNIQUE (empresa_id, profissional_id, servico_id)
);
CREATE INDEX ix_profissional_servicos_profissional_id ON profissional_servicos(empresa_id, profissional_id);
CREATE INDEX ix_profissional_servicos_servico_id ON profissional_servicos(empresa_id, servico_id);

-- Cadastro mínimo proposto; formulário ausente
CREATE TABLE fornecedores (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    telefone text,
    email text,
    documento text,
    observacoes text,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id)
);

-- Produtos para venda ou consumo interno
CREATE TABLE produtos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    categoria_id bigint NOT NULL,
    nome text NOT NULL,
    foto_url text,
    marca text,
    codigo text,
    vendavel boolean NOT NULL DEFAULT true,
    preco numeric(14,2) NOT NULL DEFAULT 0,
    comissao_percentual numeric(7,4) NOT NULL DEFAULT 0,
    controla_estoque boolean NOT NULL DEFAULT true,
    estoque_minimo numeric(14,3) NOT NULL DEFAULT 0,
    custo_referencia numeric(14,2) NOT NULL DEFAULT 0,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias(empresa_id, id),
    CHECK (preco >= 0),
    CHECK (estoque_minimo >= 0),
    CHECK (custo_referencia >= 0),
    CHECK (comissao_percentual BETWEEN 0 AND 100),
    UNIQUE (empresa_id, codigo)
);
CREATE INDEX ix_produtos_categoria_id ON produtos(empresa_id, categoria_id);

-- Associação proposta entre produtos e fornecedores
CREATE TABLE produto_fornecedores (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    produto_id bigint NOT NULL,
    fornecedor_id bigint NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos(empresa_id, id),
    FOREIGN KEY (empresa_id, fornecedor_id) REFERENCES fornecedores(empresa_id, id),
    UNIQUE (empresa_id, produto_id, fornecedor_id)
);
CREATE INDEX ix_produto_fornecedores_produto_id ON produto_fornecedores(empresa_id, produto_id);
CREATE INDEX ix_produto_fornecedores_fornecedor_id ON produto_fornecedores(empresa_id, fornecedor_id);

-- Definição mínima proposta para pacotes
CREATE TABLE pacotes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    preco numeric(14,2) NOT NULL DEFAULT 0,
    validade_dias integer,
    comissao_percentual numeric(7,4) NOT NULL DEFAULT 0,
    ativo boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (preco >= 0),
    CHECK (validade_dias IS NULL OR validade_dias > 0),
    CHECK (comissao_percentual BETWEEN 0 AND 100)
);

-- Composição proposta dos pacotes
CREATE TABLE pacote_servicos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    pacote_id bigint NOT NULL,
    servico_id bigint NOT NULL,
    quantidade integer NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, pacote_id) REFERENCES pacotes(empresa_id, id),
    FOREIGN KEY (empresa_id, servico_id) REFERENCES servicos(empresa_id, id),
    CHECK (quantidade > 0),
    UNIQUE (empresa_id, pacote_id, servico_id)
);
CREATE INDEX ix_pacote_servicos_pacote_id ON pacote_servicos(empresa_id, pacote_id);
CREATE INDEX ix_pacote_servicos_servico_id ON pacote_servicos(empresa_id, servico_id);

-- Configuração de reservas públicas
CREATE TABLE config_agendamento (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    ativo boolean NOT NULL DEFAULT true,
    intervalo_minutos integer NOT NULL DEFAULT 30,
    mostrar_precos boolean NOT NULL DEFAULT true,
    agrupar_categoria boolean NOT NULL DEFAULT false,
    inicio_grade time NOT NULL DEFAULT '08:00',
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (intervalo_minutos IN (10,15,20,30,40,45,50,60,90,120,150,180,210,240)),
    UNIQUE (empresa_id)
);

-- Visibilidade pública do profissional
CREATE TABLE profissionais_online (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    visivel boolean NOT NULL DEFAULT true,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    UNIQUE (empresa_id, profissional_id)
);
CREATE INDEX ix_profissionais_online_profissional_id ON profissionais_online(empresa_id, profissional_id);

-- Modo de exibição por usuário
CREATE TABLE preferencias_usuario (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    usuario_id bigint NOT NULL,
    modo_agenda text NOT NULL DEFAULT 'calendario',
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios(empresa_id, id),
    CHECK (modo_agenda IN ('calendario','lista')),
    UNIQUE (empresa_id, usuario_id)
);
CREATE INDEX ix_preferencias_usuario_usuario_id ON preferencias_usuario(empresa_id, usuario_id);

-- Dias sem atendimento
CREATE TABLE feriados (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    data date NOT NULL,
    descricao text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    UNIQUE (empresa_id, data)
);

-- Bloqueios pontuais de um profissional
CREATE TABLE ausencias (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    inicio timestamptz NOT NULL,
    fim timestamptz NOT NULL,
    motivo text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (fim > inicio)
);
CREATE INDEX ix_ausencias_profissional_id ON ausencias(empresa_id, profissional_id);

-- Regra de repetição; ocorrências materializadas
CREATE TABLE recorrencias (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    frequencia text NOT NULL,
    inicio date NOT NULL,
    fim date,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (frequencia IN ('semanal','quinzenal','mensal')),
    CHECK (fim IS NULL OR fim >= inicio)
);

-- Reserva interna ou pública
CREATE TABLE agendamentos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_id bigint NOT NULL,
    profissional_id bigint NOT NULL,
    recorrencia_id bigint,
    inicio timestamptz NOT NULL,
    fim timestamptz NOT NULL,
    status text NOT NULL DEFAULT 'agendado',
    origem text NOT NULL DEFAULT 'interno',
    encaixe boolean NOT NULL DEFAULT false,
    incluir_comanda boolean NOT NULL DEFAULT true,
    observacoes text,
    excluido_em timestamptz,
    chave_operacao text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_id) REFERENCES clientes(empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    FOREIGN KEY (empresa_id, recorrencia_id) REFERENCES recorrencias(empresa_id, id),
    CHECK (fim > inicio),
    CHECK (status IN ('agendado','confirmado','cancelado','finalizado')),
    CHECK (origem IN ('interno','web')),
    UNIQUE (empresa_id, chave_operacao),
    UNIQUE (empresa_id, recorrencia_id, inicio)
);
CREATE INDEX ix_agendamentos_cliente_id ON agendamentos(empresa_id, cliente_id);
CREATE INDEX ix_agendamentos_profissional_id ON agendamentos(empresa_id, profissional_id);
CREATE INDEX ix_agendamentos_recorrencia_id ON agendamentos(empresa_id, recorrencia_id);

-- Serviços e valores registrados na reserva
CREATE TABLE agendamento_servicos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    agendamento_id bigint NOT NULL,
    servico_id bigint NOT NULL,
    preco_estimado numeric(14,2) NOT NULL DEFAULT 0,
    duracao_minutos integer NOT NULL,
    ordem integer NOT NULL DEFAULT 0,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, agendamento_id) REFERENCES agendamentos(empresa_id, id),
    FOREIGN KEY (empresa_id, servico_id) REFERENCES servicos(empresa_id, id),
    CHECK (preco_estimado >= 0),
    CHECK (duracao_minutos > 0),
    CHECK (ordem >= 0)
);
CREATE INDEX ix_agendamento_servicos_agendamento_id ON agendamento_servicos(empresa_id, agendamento_id);
CREATE INDEX ix_agendamento_servicos_servico_id ON agendamento_servicos(empresa_id, servico_id);

-- Sessões opcionais de controle da gaveta
CREATE TABLE caixas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    usuario_abertura_id bigint NOT NULL,
    aberto_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fechado_em timestamptz,
    saldo_inicial numeric(14,2) NOT NULL DEFAULT 0,
    saldo_contado numeric(14,2),
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, usuario_abertura_id) REFERENCES usuarios(empresa_id, id),
    CHECK (saldo_inicial >= 0),
    CHECK (saldo_contado IS NULL OR saldo_contado >= 0),
    CHECK (fechado_em IS NULL OR fechado_em >= aberto_em)
);
CREATE INDEX ix_caixas_usuario_abertura_id ON caixas(empresa_id, usuario_abertura_id);

-- Atendimentos e vendas
CREATE TABLE comandas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_id bigint NOT NULL,
    agendamento_id bigint,
    caixa_id bigint,
    status text NOT NULL DEFAULT 'aberta',
    data_operacao date NOT NULL,
    fechada_em timestamptz,
    observacoes text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_id) REFERENCES clientes(empresa_id, id),
    FOREIGN KEY (empresa_id, agendamento_id) REFERENCES agendamentos(empresa_id, id),
    FOREIGN KEY (empresa_id, caixa_id) REFERENCES caixas(empresa_id, id),
    CHECK (status IN ('aberta','fechada','cancelada')),
    CHECK ((status = 'fechada') = (fechada_em IS NOT NULL)),
    UNIQUE (empresa_id, agendamento_id)
);
CREATE INDEX ix_comandas_cliente_id ON comandas(empresa_id, cliente_id);
CREATE INDEX ix_comandas_agendamento_id ON comandas(empresa_id, agendamento_id);
CREATE INDEX ix_comandas_caixa_id ON comandas(empresa_id, caixa_id);

-- Itens com preço e comissão históricos
CREATE TABLE comanda_itens (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    comanda_id bigint NOT NULL,
    servico_id bigint,
    produto_id bigint,
    pacote_id bigint,
    profissional_id bigint,
    descricao text NOT NULL,
    quantidade numeric(14,3) NOT NULL DEFAULT 1,
    preco_unitario numeric(14,2) NOT NULL DEFAULT 0,
    desconto numeric(14,2) NOT NULL DEFAULT 0,
    comissao_percentual numeric(7,4) NOT NULL DEFAULT 0,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_id) REFERENCES comandas(empresa_id, id),
    FOREIGN KEY (empresa_id, servico_id) REFERENCES servicos(empresa_id, id),
    FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos(empresa_id, id),
    FOREIGN KEY (empresa_id, pacote_id) REFERENCES pacotes(empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (num_nonnulls(servico_id, produto_id, pacote_id) = 1),
    CHECK (quantidade > 0),
    CHECK (preco_unitario >= 0),
    CHECK (desconto BETWEEN 0 AND quantidade * preco_unitario),
    CHECK (comissao_percentual BETWEEN 0 AND 100)
);
CREATE INDEX ix_comanda_itens_comanda_id ON comanda_itens(empresa_id, comanda_id);
CREATE INDEX ix_comanda_itens_servico_id ON comanda_itens(empresa_id, servico_id);
CREATE INDEX ix_comanda_itens_produto_id ON comanda_itens(empresa_id, produto_id);
CREATE INDEX ix_comanda_itens_pacote_id ON comanda_itens(empresa_id, pacote_id);
CREATE INDEX ix_comanda_itens_profissional_id ON comanda_itens(empresa_id, profissional_id);

-- Recebimentos; múltiplos por comanda
CREATE TABLE pagamentos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    comanda_id bigint NOT NULL,
    meio text NOT NULL,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    taxa_percentual numeric(7,4) NOT NULL DEFAULT 0,
    taxa_valor numeric(14,2) NOT NULL DEFAULT 0,
    parcelas integer NOT NULL DEFAULT 1,
    recebido_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estornado_em timestamptz,
    chave_operacao text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_id) REFERENCES comandas(empresa_id, id),
    CHECK (meio IN ('pix','debito','credito','dinheiro','saldo')),
    CHECK (valor > 0),
    CHECK (taxa_percentual BETWEEN 0 AND 100),
    CHECK (taxa_valor BETWEEN 0 AND valor),
    CHECK (parcelas >= 1),
    UNIQUE (empresa_id, chave_operacao)
);
CREATE INDEX ix_pagamentos_comanda_id ON pagamentos(empresa_id, comanda_id);

-- Livro de crédito e dívida; valores assinados
CREATE TABLE movimentos_cliente (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_id bigint NOT NULL,
    comanda_id bigint,
    pagamento_id bigint,
    natureza text NOT NULL,
    tipo text NOT NULL,
    valor numeric(14,2) NOT NULL,
    observacoes text,
    chave_operacao text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_id) REFERENCES clientes(empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_id) REFERENCES comandas(empresa_id, id),
    FOREIGN KEY (empresa_id, pagamento_id) REFERENCES pagamentos(empresa_id, id),
    CHECK (natureza IN ('credito','fiado')),
    CHECK (tipo IN ('deposito','consumo','divida','quitacao','ajuste','estorno')),
    CHECK (valor <> 0),
    UNIQUE (empresa_id, chave_operacao)
);
CREATE INDEX ix_movimentos_cliente_cliente_id ON movimentos_cliente(empresa_id, cliente_id);
CREATE INDEX ix_movimentos_cliente_comanda_id ON movimentos_cliente(empresa_id, comanda_id);
CREATE INDEX ix_movimentos_cliente_pagamento_id ON movimentos_cliente(empresa_id, pagamento_id);

-- Categorias propostas de despesas
CREATE TABLE categorias_despesa (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    nome text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    UNIQUE (empresa_id, nome)
);

-- Obrigações a pagar
CREATE TABLE despesas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    categoria_id bigint,
    fornecedor_id bigint,
    descricao text NOT NULL,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    vencimento date NOT NULL,
    cancelada boolean NOT NULL DEFAULT false,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias_despesa(empresa_id, id),
    FOREIGN KEY (empresa_id, fornecedor_id) REFERENCES fornecedores(empresa_id, id),
    CHECK (valor > 0)
);
CREATE INDEX ix_despesas_categoria_id ON despesas(empresa_id, categoria_id);
CREATE INDEX ix_despesas_fornecedor_id ON despesas(empresa_id, fornecedor_id);

-- Baixas parciais propostas de despesas
CREATE TABLE despesa_pagamentos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    despesa_id bigint NOT NULL,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    pago_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    meio text,
    estornado_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, despesa_id) REFERENCES despesas(empresa_id, id),
    CHECK (valor > 0)
);
CREATE INDEX ix_despesa_pagamentos_despesa_id ON despesa_pagamentos(empresa_id, despesa_id);

-- Livro de entradas, saídas e ajustes
CREATE TABLE movimentos_estoque (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    produto_id bigint NOT NULL,
    comanda_item_id bigint,
    fornecedor_id bigint,
    quantidade numeric(14,3) NOT NULL,
    custo_unitario numeric(14,2) NOT NULL DEFAULT 0,
    motivo text NOT NULL,
    chave_operacao text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, produto_id) REFERENCES produtos(empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_item_id) REFERENCES comanda_itens(empresa_id, id),
    FOREIGN KEY (empresa_id, fornecedor_id) REFERENCES fornecedores(empresa_id, id),
    CHECK (quantidade <> 0),
    CHECK (custo_unitario >= 0),
    UNIQUE (empresa_id, chave_operacao)
);
CREATE INDEX ix_movimentos_estoque_produto_id ON movimentos_estoque(empresa_id, produto_id);
CREATE INDEX ix_movimentos_estoque_comanda_item_id ON movimentos_estoque(empresa_id, comanda_item_id);
CREATE INDEX ix_movimentos_estoque_fornecedor_id ON movimentos_estoque(empresa_id, fornecedor_id);

-- Pacotes adquiridos; direitos congelados nos itens
CREATE TABLE cliente_pacotes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_id bigint NOT NULL,
    pacote_id bigint NOT NULL,
    comanda_item_id bigint NOT NULL,
    expira_em date,
    cancelado boolean NOT NULL DEFAULT false,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_id) REFERENCES clientes(empresa_id, id),
    FOREIGN KEY (empresa_id, pacote_id) REFERENCES pacotes(empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_item_id) REFERENCES comanda_itens(empresa_id, id),
    UNIQUE (empresa_id, comanda_item_id)
);
CREATE INDEX ix_cliente_pacotes_cliente_id ON cliente_pacotes(empresa_id, cliente_id);
CREATE INDEX ix_cliente_pacotes_pacote_id ON cliente_pacotes(empresa_id, pacote_id);
CREATE INDEX ix_cliente_pacotes_comanda_item_id ON cliente_pacotes(empresa_id, comanda_item_id);

-- Quantidade contratada por serviço
CREATE TABLE cliente_pacote_itens (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_pacote_id bigint NOT NULL,
    servico_id bigint NOT NULL,
    quantidade integer NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_pacote_id) REFERENCES cliente_pacotes(empresa_id, id),
    FOREIGN KEY (empresa_id, servico_id) REFERENCES servicos(empresa_id, id),
    CHECK (quantidade > 0),
    UNIQUE (empresa_id, cliente_pacote_id, servico_id)
);
CREATE INDEX ix_cliente_pacote_itens_cliente_pacote_id ON cliente_pacote_itens(empresa_id, cliente_pacote_id);
CREATE INDEX ix_cliente_pacote_itens_servico_id ON cliente_pacote_itens(empresa_id, servico_id);

-- Consumos vinculados ao atendimento
CREATE TABLE consumos_pacote (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    cliente_pacote_item_id bigint NOT NULL,
    comanda_item_id bigint NOT NULL,
    quantidade integer NOT NULL DEFAULT 1,
    estornado_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, cliente_pacote_item_id) REFERENCES cliente_pacote_itens(empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_item_id) REFERENCES comanda_itens(empresa_id, id),
    CHECK (quantidade > 0),
    UNIQUE (empresa_id, comanda_item_id)
);
CREATE INDEX ix_consumos_pacote_cliente_pacote_item_id ON consumos_pacote(empresa_id, cliente_pacote_item_id);
CREATE INDEX ix_consumos_pacote_comanda_item_id ON consumos_pacote(empresa_id, comanda_item_id);

-- Apuração imutável por item
CREATE TABLE comissoes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    comanda_item_id bigint NOT NULL,
    profissional_id bigint NOT NULL,
    base_calculo numeric(14,2) NOT NULL DEFAULT 0,
    percentual numeric(7,4) NOT NULL DEFAULT 0,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    estornada_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, comanda_item_id) REFERENCES comanda_itens(empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (base_calculo >= 0),
    CHECK (percentual BETWEEN 0 AND 100),
    CHECK (valor >= 0),
    UNIQUE (empresa_id, comanda_item_id, profissional_id)
);
CREATE INDEX ix_comissoes_comanda_item_id ON comissoes(empresa_id, comanda_item_id);
CREATE INDEX ix_comissoes_profissional_id ON comissoes(empresa_id, profissional_id);

-- Adiantamentos ao profissional
CREATE TABLE vales (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    observacoes text,
    cancelado_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (valor > 0)
);
CREATE INDEX ix_vales_profissional_id ON vales(empresa_id, profissional_id);

-- Lotes de liquidação de comissões
CREATE TABLE pagamentos_comissao (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    profissional_id bigint NOT NULL,
    periodo_inicio date NOT NULL,
    periodo_fim date NOT NULL,
    valor_pago numeric(14,2) NOT NULL DEFAULT 0,
    pago_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estornado_em timestamptz,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, profissional_id) REFERENCES profissionais(empresa_id, id),
    CHECK (periodo_fim >= periodo_inicio),
    CHECK (valor_pago >= 0)
);
CREATE INDEX ix_pagamentos_comissao_profissional_id ON pagamentos_comissao(empresa_id, profissional_id);

-- Comissões incluídas num pagamento
CREATE TABLE liquidacoes_comissao (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    pagamento_comissao_id bigint NOT NULL,
    comissao_id bigint NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, pagamento_comissao_id) REFERENCES pagamentos_comissao(empresa_id, id),
    FOREIGN KEY (empresa_id, comissao_id) REFERENCES comissoes(empresa_id, id),
    UNIQUE (empresa_id, comissao_id)
);
CREATE INDEX ix_liquidacoes_comissao_pagamento_comissao_id ON liquidacoes_comissao(empresa_id, pagamento_comissao_id);
CREATE INDEX ix_liquidacoes_comissao_comissao_id ON liquidacoes_comissao(empresa_id, comissao_id);

-- Compensação parcial de vales nos pagamentos
CREATE TABLE descontos_vale (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    pagamento_comissao_id bigint NOT NULL,
    vale_id bigint NOT NULL,
    valor numeric(14,2) NOT NULL DEFAULT 0,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, pagamento_comissao_id) REFERENCES pagamentos_comissao(empresa_id, id),
    FOREIGN KEY (empresa_id, vale_id) REFERENCES vales(empresa_id, id),
    CHECK (valor > 0),
    UNIQUE (empresa_id, pagamento_comissao_id, vale_id)
);
CREATE INDEX ix_descontos_vale_pagamento_comissao_id ON descontos_vale(empresa_id, pagamento_comissao_id);
CREATE INDEX ix_descontos_vale_vale_id ON descontos_vale(empresa_id, vale_id);

-- Dinheiro físico; evita confundir venda e recebimento
CREATE TABLE movimentos_caixa (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    caixa_id bigint NOT NULL,
    pagamento_id bigint,
    despesa_pagamento_id bigint,
    tipo text NOT NULL,
    valor numeric(14,2) NOT NULL,
    chave_operacao text,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, caixa_id) REFERENCES caixas(empresa_id, id),
    FOREIGN KEY (empresa_id, pagamento_id) REFERENCES pagamentos(empresa_id, id),
    FOREIGN KEY (empresa_id, despesa_pagamento_id) REFERENCES despesa_pagamentos(empresa_id, id),
    CHECK (valor <> 0),
    CHECK (num_nonnulls(pagamento_id, despesa_pagamento_id) <= 1),
    UNIQUE (empresa_id, chave_operacao)
);
CREATE INDEX ix_movimentos_caixa_caixa_id ON movimentos_caixa(empresa_id, caixa_id);
CREATE INDEX ix_movimentos_caixa_pagamento_id ON movimentos_caixa(empresa_id, pagamento_id);
CREATE INDEX ix_movimentos_caixa_despesa_pagamento_id ON movimentos_caixa(empresa_id, despesa_pagamento_id);

-- Textos de aniversário e confirmação
CREATE TABLE modelos_mensagem (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    tipo text NOT NULL,
    texto text NOT NULL,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    CHECK (tipo IN ('aniversario','confirmacao')),
    UNIQUE (empresa_id, tipo)
);

-- Registro técnico mínimo proposto
CREATE TABLE auditoria (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    usuario_id bigint,
    entidade text NOT NULL,
    registro_id bigint NOT NULL,
    acao text NOT NULL,
    detalhes jsonb NOT NULL DEFAULT '{}'::jsonb,
    criado_em timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (empresa_id, id),
    FOREIGN KEY (empresa_id, usuario_id) REFERENCES usuarios(empresa_id, id)
);
CREATE INDEX ix_auditoria_usuario_id ON auditoria(empresa_id, usuario_id);

-- Horários adjacentes são permitidos; encaixe é exceção explícita proposta.
ALTER TABLE agendamentos ADD CONSTRAINT agenda_sem_sobreposicao
EXCLUDE USING gist (empresa_id WITH =, profissional_id WITH =,
  tstzrange(inicio, fim, '[)') WITH &&)
WHERE (status <> 'cancelado' AND excluido_em IS NULL AND NOT encaixe);
CREATE INDEX ix_agenda_cliente_data ON agendamentos(empresa_id, cliente_id, inicio);
CREATE INDEX ix_clientes_busca ON clientes(empresa_id, lower(nome));
CREATE INDEX ix_clientes_telefone ON clientes(empresa_id, telefone);
CREATE INDEX ix_aniversarios ON clientes(empresa_id, aniversario_mes, aniversario_dia);
CREATE INDEX ix_comandas_data ON comandas(empresa_id, data_operacao, status);
CREATE UNIQUE INDEX ix_caixa_aberto ON caixas(empresa_id) WHERE fechado_em IS NULL;
CREATE UNIQUE INDEX ix_assinatura_vigente ON assinaturas(empresa_id)
  WHERE status IN ('teste','ativa');
CREATE VIEW vw_estoque AS
SELECT p.empresa_id, p.id AS produto_id, p.estoque_minimo,
 COALESCE(sum(m.quantidade),0) AS saldo
FROM produtos p LEFT JOIN movimentos_estoque m
 ON m.empresa_id=p.empresa_id AND m.produto_id=p.id
GROUP BY p.empresa_id,p.id,p.estoque_minimo;
CREATE VIEW vw_saldos_cliente AS
SELECT c.empresa_id,c.id AS cliente_id,
 COALESCE(sum(m.valor) FILTER (WHERE m.natureza='credito'),0) AS credito,
 COALESCE(sum(m.valor) FILTER (WHERE m.natureza='fiado'),0) AS fiado
FROM clientes c LEFT JOIN movimentos_cliente m
 ON m.empresa_id=c.empresa_id AND m.cliente_id=c.id
GROUP BY c.empresa_id,c.id;
CREATE VIEW vw_totais_comanda AS
SELECT empresa_id,comanda_id,
 round(sum(quantidade*preco_unitario-desconto),2) AS total
FROM comanda_itens GROUP BY empresa_id,comanda_id;
-- Confirmação de posse do celular para consulta e cancelamento públicos (RF19).
CREATE TABLE portal_desafios (
    id bigserial PRIMARY KEY,
    empresa_id bigint NOT NULL REFERENCES empresas(id),
    telefone varchar(16) NOT NULL,
    segredo_hash varchar(64) NOT NULL UNIQUE,
    codigo_hash varchar(255) NOT NULL,
    tentativas smallint NOT NULL DEFAULT 0,
    expira_em timestamptz NOT NULL,
    consumido_em timestamptz
);
CREATE INDEX portal_desafios_empresa_id_telefone_index ON portal_desafios(empresa_id, telefone);

COMMIT;
