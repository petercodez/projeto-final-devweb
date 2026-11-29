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

## Como executar

1. Instalar o XAMPP e iniciar **Apache** e **MySQL**.
2. Clonar este repositório dentro de `C:\xampp\htdocs\`.
3. Importar `database/schema.sql` e `database/seed.sql` no phpMyAdmin.
4. Copiar `config/database.example.php` para `config/database.php`.
5. Acessar `http://localhost/projeto-final-devweb/`.

## Fluxo de trabalho

- **GitHub Flow**: a `main` é sempre estável; todo trabalho é feito em branches e integrado por Pull Request.
- **Commits** seguem o padrão **Conventional Commits** (`tipo(escopo): descrição`).