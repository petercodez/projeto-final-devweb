-- =====================================================
-- Livraria Online - Estrutura do banco de dados
-- Execute ESTE arquivo primeiro e depois o seed.sql.
-- Recria as tabelas (apaga os dados existentes).
-- =====================================================

CREATE DATABASE IF NOT EXISTS livraria_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE livraria_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS itens_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS livros;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- usuarios: credenciais de acesso (admin e clientes)
-- -----------------------------------------------------
CREATE TABLE usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(120) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  senha_hash  VARCHAR(255) NOT NULL,
  perfil      ENUM('admin','cliente') NOT NULL DEFAULT 'cliente',
  criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- clientes: dados cadastrais (1 usuário = 1 cliente)
-- -----------------------------------------------------
CREATE TABLE clientes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id   INT UNSIGNED NOT NULL,
  cpf          CHAR(11) NOT NULL,
  telefone     VARCHAR(20) DEFAULT NULL,
  cep          CHAR(8) DEFAULT NULL,
  logradouro   VARCHAR(150) DEFAULT NULL,
  numero       VARCHAR(10) DEFAULT NULL,
  complemento  VARCHAR(80) DEFAULT NULL,
  bairro       VARCHAR(80) DEFAULT NULL,
  cidade       VARCHAR(80) DEFAULT NULL,
  uf           CHAR(2) DEFAULT NULL,
  criado_em    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_clientes_usuario (usuario_id),
  UNIQUE KEY uq_clientes_cpf (cpf),
  CONSTRAINT fk_clientes_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- categorias
-- -----------------------------------------------------
CREATE TABLE categorias (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome       VARCHAR(80) NOT NULL,
  descricao  VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- livros
-- -----------------------------------------------------
CREATE TABLE livros (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  categoria_id     INT UNSIGNED NOT NULL,
  titulo           VARCHAR(200) NOT NULL,
  autor            VARCHAR(150) NOT NULL,
  editora          VARCHAR(100) DEFAULT NULL,
  isbn             VARCHAR(13) DEFAULT NULL,
  ano_publicacao   SMALLINT UNSIGNED DEFAULT NULL,
  descricao        TEXT DEFAULT NULL,
  preco            DECIMAL(10,2) NOT NULL,
  estoque          INT UNSIGNED NOT NULL DEFAULT 0,
  capa             VARCHAR(255) DEFAULT NULL,
  ativo            TINYINT(1) NOT NULL DEFAULT 1,
  criado_em        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_livros_isbn (isbn),
  KEY idx_livros_titulo (titulo),
  KEY idx_livros_autor (autor),
  CONSTRAINT fk_livros_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_livros_preco CHECK (preco >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- pedidos
-- -----------------------------------------------------
CREATE TABLE pedidos (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id        INT UNSIGNED NOT NULL,
  status            ENUM('pendente','pago','enviado','entregue','cancelado')
                    NOT NULL DEFAULT 'pendente',
  subtotal          DECIMAL(10,2) NOT NULL,
  desconto          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  frete             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total             DECIMAL(10,2) NOT NULL,
  forma_pagamento   ENUM('pix','cartao','boleto') NOT NULL,
  criado_em         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pedidos_cliente (cliente_id),
  CONSTRAINT fk_pedidos_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes (id)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- itens_pedido
-- -----------------------------------------------------
CREATE TABLE itens_pedido (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pedido_id        INT UNSIGNED NOT NULL,
  livro_id         INT UNSIGNED NOT NULL,
  quantidade       INT UNSIGNED NOT NULL,
  preco_unitario   DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_item_pedido_livro (pedido_id, livro_id),
  CONSTRAINT fk_itens_pedido
    FOREIGN KEY (pedido_id) REFERENCES pedidos (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_itens_livro
    FOREIGN KEY (livro_id) REFERENCES livros (id)
    ON DELETE RESTRICT,
  CONSTRAINT chk_itens_quantidade CHECK (quantidade > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;