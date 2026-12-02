-- =====================================================
-- Dados de exemplo
-- Executar DEPOIS do schema.sql.
-- Preços, estoques e dados de clientes são fictícios
-- =====================================================

USE livraria_db;
SET NAMES utf8mb4;

-- Hash da senha de demonstração (Livraria@123)
SET @hash = '$2y$12$fJZIpWSIlkbqYCui4viYVue/xrHYprnVJOrFjyYJdSgIyew..u0CW';

-- Usuários de teste
INSERT INTO usuarios (id, nome, email, senha_hash, perfil) VALUES
(1, 'Administrador', 'admin@livraria.com', @hash, 'admin'),
(2, 'Cliente Teste', 'cliente@teste.com', @hash, 'cliente'),
(3, 'Maria Souza', 'maria@teste.com', @hash, 'cliente'),
(4, 'João Pereira', 'joao@teste.com', @hash, 'cliente');

INSERT INTO clientes (id, usuario_id, cpf, telefone, cep, logradouro, numero, bairro, cidade, uf) VALUES
(1, 2, '12345678909', '61999999999', '70000000', 'Rua de Exemplo', '100', 'Centro', 'Brasília', 'DF'),
(2, 3, '52998224725', '61988887777', '70040010', 'SQS 308 Bloco A', '10', 'Asa Sul', 'Brasília', 'DF'),
(3, 4, '11144477735', '6133334444', '71000000', 'Quadra 5', '22', 'Taguatinga Norte', 'Brasília', 'DF');

-- Categorias
INSERT INTO categorias (id, nome, descricao) VALUES
(1, 'Romance', 'Clássicos e contemporâneos da literatura em prosa'),
(2, 'Ficção Científica', 'Futuros possíveis, tecnologia e sociedade'),
(3, 'Fantasia', 'Mundos mágicos e grandes aventuras'),
(4, 'Tecnologia', 'Programação, engenharia de software e computação'),
(5, 'Negócios', 'Finanças, empreendedorismo e carreira'),
(6, 'Infantil', 'Leituras para crianças e para o coração criança');

-- Livros
INSERT INTO livros (id, categoria_id, titulo, autor, ano_publicacao, descricao, preco, estoque) VALUES
(1, 1, 'Dom Casmurro', 'Machado de Assis', 1899, 'Clássico narrado por Bentinho, que revisita a dúvida sobre Capitu.', 24.90, 15),
(2, 1, 'Memórias Póstumas de Brás Cubas', 'Machado de Assis', 1881, 'Romance narrado por um defunto-autor, marco do Realismo brasileiro.', 26.90, 12),
(3, 1, 'Capitães da Areia', 'Jorge Amado', 1937, 'A vida de meninos abandonados nas ruas de Salvador.', 34.90, 10),
(4, 1, 'O Cortiço', 'Aluísio Azevedo', 1890, 'Romance naturalista sobre a vida em um cortiço do Rio de Janeiro.', 22.90, 8),
(5, 2, '1984', 'George Orwell', 1949, 'Distopia sobre vigilância, controle e manipulação da verdade.', 39.90, 20),
(6, 2, 'Duna', 'Frank Herbert', 1965, 'Épico de ficção científica ambientado no planeta desértico Arrakis.', 69.90, 7),
(7, 2, 'Fundação', 'Isaac Asimov', 1951, 'A queda de um império galáctico e a ciência da psico-história.', 49.90, 9),
(8, 3, 'O Hobbit', 'J.R.R. Tolkien', 1937, 'A jornada de Bilbo Bolseiro com um grupo de anões e um dragão.', 54.90, 14),
(9, 3, 'Harry Potter e a Pedra Filosofal', 'J.K. Rowling', 1997, 'O primeiro ano de Harry Potter na escola de magia de Hogwarts.', 44.90, 18),
(10, 4, 'Código Limpo', 'Robert C. Martin', 2008, 'Boas práticas para escrever código legível e de fácil manutenção.', 89.90, 6),
(11, 5, 'Pai Rico, Pai Pobre', 'Robert Kiyosaki', 1997, 'Lições sobre educação financeira e investimentos.', 49.90, 11),
(12, 6, 'O Pequeno Príncipe', 'Antoine de Saint-Exupéry', 1943, 'Fábula poética sobre amizade, amor e o que é essencial.', 29.90, 25);

-- Pedido de exemplo (1984 x1 + Dom Casmurro x2)
INSERT INTO pedidos (id, cliente_id, status, subtotal, desconto, frete, total, forma_pagamento) VALUES
(1, 1, 'pago', 89.70, 0.00, 15.00, 104.70, 'pix');

INSERT INTO itens_pedido (id, pedido_id, livro_id, quantidade, preco_unitario) VALUES
(1, 1, 5, 1, 39.90),
(2, 1, 1, 2, 24.90);