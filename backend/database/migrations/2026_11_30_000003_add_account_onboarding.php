<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE usuarios
                ALTER COLUMN telefone DROP NOT NULL,
                ADD COLUMN email text,
                ADD COLUMN email_verificado_em timestamptz,
                ADD COLUMN troca_senha_obrigatoria boolean NOT NULL DEFAULT false,
                ADD COLUMN exclusao_solicitada_em timestamptz,
                ADD CONSTRAINT usuarios_email_canonico CHECK (email = lower(btrim(email)) AND email !~ '[[:space:]]'),
                ADD CONSTRAINT usuarios_email_unico UNIQUE (email);

            UPDATE usuarios u SET email = d.email
            FROM empresas e, (VALUES
                ('barbearia-demo-centro', 'Ana Demo', 'ana.centro@example.com'),
                ('barbearia-demo-bairro', 'Bruno Demo', 'bruno.bairro@example.com')
            ) AS d(slug, nome, email)
            WHERE u.empresa_id = e.id AND e.slug = d.slug AND u.nome = d.nome
                AND u.telefone = '+5511990000101'
                AND EXISTS (SELECT 1 FROM agendamentos a WHERE a.empresa_id = e.id
                    AND a.chave_operacao = 'barbearia:demo:agenda-propria');

            WITH novos_perfis AS (
                INSERT INTO perfis (empresa_id, nome)
                SELECT gestor.empresa_id, padrao.nome
                FROM perfis gestor CROSS JOIN (VALUES ('profissional'), ('recepcionista')) AS padrao(nome)
                WHERE gestor.nome = 'gestor'
                ON CONFLICT (empresa_id, nome) DO NOTHING
                RETURNING id, empresa_id, nome
            )
            INSERT INTO permissoes_perfil (empresa_id, perfil_id, recurso, acao, alcance)
            SELECT empresa_id, id, 'agenda', 'consultar',
                CASE nome WHEN 'profissional' THEN 'proprio' ELSE 'todos' END
            FROM novos_perfis;

            CREATE TABLE cadastros_empresa (
                email text PRIMARY KEY,
                nome text NOT NULL,
                empresa_nome text NOT NULL,
                token_hash char(64) NOT NULL UNIQUE,
                expira_em timestamptz NOT NULL
            );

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
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            -- O rollback só é possível se todas as contas ainda tiverem telefone.
            ALTER TABLE usuarios ALTER COLUMN telefone SET NOT NULL;
            DROP TABLE convites_equipe, cadastros_empresa;
            ALTER TABLE usuarios DROP COLUMN email, DROP COLUMN email_verificado_em,
                DROP COLUMN troca_senha_obrigatoria, DROP COLUMN exclusao_solicitada_em;
            SQL);
    }
};
