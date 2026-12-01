# PetCare · API REST em PHP

Trabalho 1 de Desenvolvimento Web. API para cadastrar tutores e pets de uma clínica veterinária. As consultas são públicas. Cadastro, alteração e exclusão exigem a autenticação de um funcionário.

## Integrante

| Nome |
|------|
| Eduardo Borges de Carvalho |

## Instalação no XAMPP

1. Use o XAMPP com PHP 8.0 ou superior, Apache com `mod_rewrite`, MariaDB ou MySQL e as extensões PHP `pdo_mysql` e `mbstring`. Inicie Apache e MySQL no painel do XAMPP (no macOS, **manager-osx**). Confira se `http://localhost/` abre no navegador.
2. Copie a pasta **petcare** deste repositório para **htdocs**, incluindo o arquivo oculto **.htaccess**. O caminho final deve ser `htdocs/petcare/index.php`. Se clonou o repositório dentro de `htdocs`, confira se o nome do repositório criou uma pasta intermediária. No Windows, o caminho usual é `C:\xampp\htdocs\petcare`. No macOS, a partir da raiz deste projeto, use:

   ```sh
   ditto ./petcare /Applications/XAMPP/xamppfiles/htdocs/petcare
   ```

3. **A importação apaga e recria o banco `petcare` inteiro.** No phpMyAdmin, abra **Importar** na página inicial e selecione `petcare/banco.sql`. No macOS, também pode executar este comando a partir da raiz do projeto:

   ```sh
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 < ./petcare/banco.sql
   ```

   A API usa TCP em `127.0.0.1:3306`, com usuário `root` e senha vazia. Se configurou outra porta ou credenciais, ajuste `conexao.php` na cópia em `htdocs`. Para informar uma senha no cliente de terminal, acrescente `-p`.
4. Confira as duas listas pelo Terminal. Após a importação, o primeiro comando deve mostrar status 200 e 5 tutores. O segundo deve mostrar status 200 e 3 gatos.

   ```sh
   curl -i http://localhost/petcare/tutores
   curl -i 'http://localhost/petcare/pets?especie=gato'
   ```

   A raiz `http://localhost/petcare/` devolve 404 em JSON porque o enunciado define rotas como `/tutores` e `/pets` a partir dessa base.

Validação em macOS ARM64 com XAMPP nativo, PHP 8.5.13, Apache 2.4.71 e MariaDB 10.11.19. Os 58 exemplos de `requisicoes.http` foram executados contra essa instalação.

Se as URLs limpas retornarem um 404 do Apache, confirme o local da pasta `petcare` e a presença de `.htaccess`. No arquivo `httpd.conf` do Apache, confira se `mod_rewrite` está ativo e se o bloco `<Directory>` de `htdocs` permite `AllowOverride FileInfo` ou `AllowOverride All`. Reinicie o Apache pelo painel do XAMPP caso tenha ajustado a configuração do XAMPP. A API usa as extensões `pdo_mysql` e `mbstring` do PHP.

## Credenciais de teste

| Campo | Valor |
| --- | --- |
| E-mail | `recepcao@petcare.example` |
| Senha | `PetCare123!` |

A senha acima permite testar o login. O SQL contém apenas o hash produzido por `password_hash`. A senha e o hash ficam fora das respostas HTTP.

```sh
curl -i http://localhost/petcare/login \
  -H 'Content-Type: application/json' \
  --data '{"email":"recepcao@petcare.example","senha":"PetCare123!"}'
```

Nas rotas protegidas, envie `Authorization: Bearer SEU_TOKEN` usando o valor do campo `token` da resposta de login. O campo `expira_em` indica a data e a hora em UTC no formato ISO 8601.

## Rotas

As rotas abaixo usam a base `http://localhost/petcare`. A tabela mostra os resultados da aplicação. Um corpo JSON malformado ou vazio recebe 400 nas rotas que leem JSON, após a verificação de token quando exigida.

| Método | Caminho | Token | Sucesso | Demais erros esperados |
| --- | --- | --- | --- | --- |
| POST | `/login` | Público | 200, token e validade | 401, 422 |
| POST | `/logout` | Obrigatório | 204 | 401 |
| GET | `/tutores` | Público | 200, `total` e `tutores` | — |
| GET | `/tutores/{id}` | Público | 200, tutor | 404 |
| GET | `/tutores/{id}/pets` | Público | 200, `total` e `pets` | 404 |
| POST | `/tutores` | Obrigatório | 201, `id` | 401, 409, 422 |
| PUT | `/tutores/{id}` | Obrigatório | 200, tutor atualizado | 401, 404, 409, 422 |
| DELETE | `/tutores/{id}` | Obrigatório | 204 | 401, 404, 409 |
| GET | `/pets?especie=gato` | Público | 200, `total` e `pets`, com filtro opcional | — |
| GET | `/pets/{id}` | Público | 200, pet com `tutor_nome` | 404 |
| POST | `/pets` | Obrigatório | 201, `id` | 401, 422 |
| PUT | `/pets/{id}` | Obrigatório | 200, pet atualizado | 401, 404, 422 |
| DELETE | `/pets/{id}` | Obrigatório | 204 | 401, 404 |
| Qualquer | Outra combinação de método e caminho | — | — | 404 |

Envie um objeto JSON com os campos do recurso em `POST` e `PUT`. A atualização substitui todos os campos editáveis. Para tutores, envie `nome`, `telefone` como texto e `email`. Para pets, envie `nome`, `especie`, `data_nascimento` em `AAAA-MM-DD`, `peso_kg` como número e `tutor_id` como inteiro. O campo `raca` aceita texto ou `null` e pode ser omitido. A data de nascimento é comparada com o dia atual no fuso de Brasília.

Erros trazem `detail` com a mensagem. O 422 também inclui `erros`, uma lista das falhas de validação. As respostas 204 têm corpo vazio.

## Executar os exemplos HTTP

Abra `requisicoes.http` no VS Code com a extensão **REST Client**, de Huachao Mao. Execute os blocos de cima para baixo com **Send Request** e compare o código HTTP ao indicado no título. As requisições nomeadas de login e criação fornecem os tokens e IDs dos exemplos seguintes. A sequência cria e remove um tutor e um pet de teste. [Documentação do REST Client](https://marketplace.visualstudio.com/items?itemName=Humao.rest-client)

Para o último caso, execute **Login para testar expiração**. No phpMyAdmin, abra a aba SQL do banco `petcare` e execute o comando abaixo, substituindo `TOKEN_DE_EXPIRACAO` somente pelo token retornado por esse login. Em seguida, envie **Rejeitar token expirado**. O resultado esperado é 401 com `Token inválido ou expirado`.

```sql
UPDATE tokens
SET expira_em = UTC_TIMESTAMP() - INTERVAL 1 SECOND
WHERE token = 'TOKEN_DE_EXPIRACAO';
```

## Regra de exclusão de tutores

A chave estrangeira `pets.tutor_id` usa `ON DELETE RESTRICT`. Se ainda houver pets cadastrados para o tutor, o banco recusa a exclusão e a API devolve **409**. Isso evita remover animais atendidos pela clínica por consequência da exclusão de um cadastro. Para excluir o tutor, primeiro transfira os pets para outro tutor ou exclua cada cadastro de pet de forma explícita.

## Como o código funciona

- **`.htaccess` e `index.php`** — o Apache repassa `Authorization` e encaminha as URLs ao roteador. O PHP remove a base `/petcare`, distingue o método HTTP e usa `preg_match` para extrair o ID da rota.
- **`http.php`** — centraliza a leitura do JSON, a lista de erros e a escrita da resposta. Cada função de rota termina chamando `responder()`.
- **`conexao.php`** — abre a conexão PDO sob demanda. `consultar()` prepara o SQL e fornece os parâmetros separadamente. IDs, filtros, e-mails, campos e tokens passam pelo mesmo mecanismo.
- **`tutores.php` e `pets.php`** — contêm as consultas e validações de cada recurso. O detalhe do pet usa `INNER JOIN` para buscar o nome do tutor no mesmo comando. O banco garante a unicidade do e-mail e o vínculo entre pet e tutor, inclusive se duas requisições chegarem próximas.
- **`autenticacao.php`** — o login confere o hash com `password_verify()`, gera um token aleatório e registra duas horas de validade. Cada operação protegida começa em `exigirToken()`. O logout apaga o token apresentado, revogando aquele acesso.
- **`banco.sql`** — cria quatro tabelas InnoDB com chaves primárias, restrições de unicidade e chaves estrangeiras. O esquema pode ser importado e usado também pela API em FastAPI.
