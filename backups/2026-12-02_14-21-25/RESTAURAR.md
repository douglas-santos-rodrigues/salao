# Restaurar o backup

O pacote inclui código, configurações locais (.env), imagens e documentos. Dependências, caches e logs podem ser recriados. Guarde esta cópia em local privado, pois contém dados e configurações locais.

1. Confira os hashes do ZIP e do dump em manifesto.json com Get-FileHash.
2. Extraia aplicacao.zip para uma pasta separada, sem sobrescrever o projeto atual.
3. Antes de instalar dependências, recrie as pastas vazias backend/bootstrap/cache, backend/storage/framework/cache/data, backend/storage/framework/sessions e backend/storage/framework/views, com permissão de escrita. Use PHP 8.5 e Node compatível com os manifests. Execute composer install na pasta backend e npm ci em app-mobile.
4. Crie um banco PostgreSQL 16 vazio e separado. Restaure banco.dump com pg_restore --exit-on-error --no-owner --no-privileges --host=localhost --username=SEU_USUARIO --dbname=BANCO_SEPARADO banco.dump. Informe a senha pelo prompt, sem colocá-la no comando.
5. Ajuste somente a cópia de backend/.env para o banco restaurado; preserve APP_KEY do backup. Não execute a cópia contra o banco atual.
6. Com C:\tools\php85 no início do Path do processo, rode php artisan optimize:clear na pasta backend. Inicialize a cópia em portas livres, sem preparar novamente dados demo, e confira login, configurações e reservas antes de substituir qualquer instalação.

Verificações automáticas do backup: leitura de todas as entradas ZIP e seus hashes e leitura do catálogo do dump com pg_restore --list. Isso não equivale a testar uma restauração completa.
