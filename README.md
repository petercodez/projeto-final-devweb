# Livraria Online: Projeto Final de Desenvolvimento Web

Site de livraria (**Mentat Bookstore**) desenvolvido com **HTML, CSS, JavaScript, PHP (CRUD) e MySQL**, executado em ambiente local com **XAMPP**.

## Funcionalidades

**Área pública**

- Home, Sobre e Contato (com validação de formulário)
- Cadastro, login e logout de clientes (senhas com `password_hash` e proteção CSRF)
- Catálogo com busca por título/autor, filtro por categoria, ordenação e paginação
- Detalhe do livro e carrinho dinâmico em JavaScript (persistido em `localStorage`)
- Cálculos no carrinho: subtotal, desconto, frete e parcelamento
- Checkout com validação de login e de estoque; página "Meus pedidos"
- Máscaras (CPF, telefone, CEP, UF), validação de CPF e preenchimento de endereço pelo CEP (ViaCEP)

**Painel administrativo** (`/admin`, apenas perfil administrador)

- CRUD de livros (com upload de capa), categorias e clientes
- Gestão de pedidos com atualização de status (cancelar devolve o estoque)

## Tecnologias

- HTML5 e CSS3 (layout responsivo)
- JavaScript puro
- PHP (CRUD com PDO)
- MySQL (phpMyAdmin)
- XAMPP (Apache + PHP + MySQL)

## Estrutura de pastas

```
projeto-final-devweb/
├── config/      # configuração de conexão com o banco
├── database/    # scripts SQL (schema e seed)
├── includes/    # arquivos PHP reutilizáveis (autenticação, funções, layout, regras)
├── pages/       # páginas públicas do site
├── admin/       # painel administrativo (livros, categorias, clientes, pedidos)
└── assets/      # css, js e imagens (capas enviadas)
```

## Configuração do ambiente (XAMPP)

1. Instalar o **XAMPP** e iniciar **Apache** e **MySQL** no painel de controle.
2. Clonar este repositório dentro de `C:\xampp\htdocs\`:
   ```
   git clone https://github.com/petercodez/projeto-final-devweb.git
   ```
3. Acessar `http://localhost/phpmyadmin` e, na aba **Importar**, importar nesta ordem os scripts da pasta `database/`:
   1. `schema.sql`: cria o banco `livraria_db` (colação `utf8mb4_unicode_ci`) e as tabelas;
   2. `seed.sql`: insere os dados de exemplo.

   > Não é necessário criar o banco manualmente: o `schema.sql` já faz isso.
4. Copiar `config/database.example.php` para `config/database.php` e conferir as credenciais (padrão do XAMPP: usuário `root`, senha vazia).
5. Acessar `http://localhost/projeto-final-devweb/`.

> O arquivo `config/database.php` contém credenciais locais e **não é versionado**.
>
> O projeto funciona em qualquer pasta dentro do `htdocs`: o endereço base do site é detectado automaticamente.

## Banco de dados

O banco `livraria_db` é versionado por scripts SQL na pasta `database/`:

| Arquivo | Função |
|---|---|
| `schema.sql` | cria o banco e as tabelas (recria do zero se já existirem) |
| `seed.sql` | insere categorias, livros, usuários, clientes e um pedido de exemplo |

### Restaurar o banco em outro computador

**Pelo phpMyAdmin:** em `http://localhost/phpmyadmin`, aba **Importar**, importe `schema.sql` e depois `seed.sql`.

**Pelo Prompt de Comando (opcional):** na raiz do projeto,

```
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
```

> Atenção: o `schema.sql` apaga e recria as tabelas, portanto os dados existentes são perdidos.

### Usuários de teste (senha de demonstração: `Livraria@123`)

| Perfil | E-mail | Observação |
|---|---|---|
| Administrador | admin@livraria.com | acesso ao painel `/admin` |
| Cliente | cliente@teste.com | possui um pedido de exemplo (não pode ser excluído) |
| Cliente | maria@teste.com | sem pedidos |
| Cliente | joao@teste.com | sem pedidos |

## Regras de negócio

- **Desconto:** 10% quando o subtotal é de R$ 150,00 ou mais.
- **Frete:** R$ 15,00; grátis a partir de R$ 100,00.
- **Parcelamento:** até 6x sem juros, com parcela mínima de R$ 20,00.
- **Pedido:** só pode ser finalizado por cliente logado e com estoque suficiente; nasce como "pendente" e o estoque é baixado na hora. Cancelar um pedido devolve o estoque (uma única vez) e pedidos cancelados não podem ser reabertos.
- **Exclusões:** categoria com livros, livro com pedidos e cliente com pedidos não podem ser excluídos.

## Observações

- O formulário de contato apenas valida e confirma o envio (não envia e-mail).
- O pagamento é simulado (Pix, cartão ou boleto): o administrador altera o status do pedido.
- O preenchimento de endereço pelo CEP usa a API pública ViaCEP e exige internet; sem conexão, o endereço pode ser digitado manualmente.
- Os dados de exemplo (preços, estoques, clientes) são fictícios.

## Fluxo de trabalho

- **GitHub Flow**: a `main` é sempre estável; todo trabalho é feito em branches e integrado por Pull Request.
- **Commits** seguem o padrão **Conventional Commits** (`tipo(escopo): descrição`).
- A versão final do projeto está marcada com a tag `v1.0.0`.