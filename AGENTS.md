# Orientações do projeto Barbearia

## PHP no Windows

Execute o projeto com PHP 8.5. Use `C:\tools\php85\php.exe` para comandos diretos, como `php artisan`. Antes de executar Composer, scripts ou testes que chamem `php` pelo nome, coloque essa pasta no início do `Path` apenas no processo PowerShell que executará o comando. Em uma nova chamada de ferramenta, repita a configuração e execute o comando do projeto na mesma chamada.

```powershell
$env:Path = "C:\tools\php85;$env:Path"
php --version
```

Confirme que a versão exibida é 8.5.x antes de continuar. A configuração é local ao processo.

## Revisão de aderência

Faça uma revisão antes de implementar e outra antes de concluir qualquer mudança de produto, API, banco, interface ou publicação. A revisão vale também para alterações apenas na documentação de escopo.

1. Leia as seções relevantes de [requisitos.md](requisitos.md) e [tecnologia-e-primeiros-passos.md](tecnologia-e-primeiros-passos.md). Consulte [schema.sql](schema.sql) quando a mudança envolver dados ou transações. Use os IDs `RF` e `RNF` para vincular a tarefa aos critérios de aceite.
2. Verifique se a mudança pertence à etapa atual, se afeta critérios já acordados e se distingue evidência observada de decisão do produto. Preserve os IDs e os vínculos com as capturas. Quando o usuário autorizar uma alteração de escopo, registre a decisão nos documentos pertinentes.
3. Confira, conforme a mudança, contexto e permissões por empresa, regras compartilhadas entre app e web, concorrência de agenda, integridade financeira e requisitos das lojas. Compare o resultado com o critério de aceite e execute a verificação disponível.
4. Corrija desvios dentro do escopo autorizado. Se uma decisão de produto exigir esclarecimento, aponte o requisito correspondente e continue o trabalho independente. Na entrega, cite os IDs relevantes, o que foi verificado e eventuais desvios ou pendências.

Quando houver um subagente de revisão disponível, delegue a ele uma revisão independente de mudanças com impacto em escopo, API, banco ou publicação. Use o perfil [revisor_aderencia](agentes/revisor-aderencia.toml) como instrução da tarefa. Se a delegação estiver indisponível, faça a mesma revisão diretamente antes de concluir.
