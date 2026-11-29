# Livraria Online: Projeto Final de Desenvolvimento Web

Site de livraria desenvolvido com **HTML, CSS, JavaScript, PHP (CRUD) e MySQL**, executado em ambiente local com **XAMPP**.

## Tecnologias

- HTML5 e CSS3
- JavaScript
- PHP (CRUD com PDO)
- MySQL (phpMyAdmin)
- XAMPP (Apache + PHP + MySQL)

## Estrutura de pastas

```
projeto-final-devweb/
├── config/      # configuração de conexão com o banco
├── database/    # scripts SQL (schema e seed)
├── includes/    # arquivos PHP reutilizáveis
├── pages/       # páginas públicas do site
├── admin/       # painel administrativo (CRUD)
└── assets/      # css, js e imagens
```

## Configuração do ambiente (XAMPP)

1. Instalar o **XAMPP** e iniciar **Apache** e **MySQL** no painel de controle.
2. Clonar este repositório dentro de `C:\xampp\htdocs\`:
   ```
   git clone https://github.com/petercodez/projeto-final-devweb.git
   ```
3. Acessar `http://localhost/phpmyadmin` e criar o banco `livraria_db` com colação `utf8mb4_unicode_ci`.
4. Copiar `config/database.example.php` para `config/database.php` e conferir as credenciais (padrão do XAMPP: usuário `root`, senha vazia).
5. Importar os scripts da pasta `database/` (`schema.sql` e depois `seed.sql`) pelo phpMyAdmin, na aba **Importar**.
6. Acessar `http://localhost/projeto-final-devweb/`.

> O arquivo `config/database.php` contém credenciais locais e **não é versionado**.

## Banco de dados

O banco `livraria_db` é versionado por scripts SQL na pasta `database/`:

| Arquivo | Função |
|---|---|
| `schema.sql` | cria o banco e as tabelas (recria do zero se já existirem) |
| `seed.sql` | insere categorias, livros, usuários e um pedido de exemplo |

### Restaurar o banco em outro computador

**Pelo phpMyAdmin:** em `http://localhost/phpmyadmin`, aba **Importar**, importe `schema.sql` e depois `seed.sql`.

### Usuários de teste (senha de demonstração: `Livraria@123`)

| Perfil | E-mail |
|---|---|
| Administrador | admin@livraria.com |
| Cliente | cliente@teste.com |

## Fluxo de trabalho

- **GitHub Flow**: a `main` é sempre estável; todo trabalho é feito em branches e integrado por Pull Request.
- **Commits** seguem o padrão **Conventional Commits** (`tipo(escopo): descrição`).