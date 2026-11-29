<?php
require_once __DIR__ . '/../includes/funcoes.php';

$titulo_pagina = 'Sobre';
$pagina_atual  = 'sobre';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container pagina-texto">
    <h1>Sobre a Livraria Online</h1>

    <p>
        A Livraria Online nasceu para aproximar leitores de bons livros de forma simples:
        você escolhe, monta o seu carrinho e acompanha o pedido sem complicação.
    </p>

    <h2>Nossa missão</h2>
    <p>
        Incentivar a leitura oferecendo um catálogo organizado por categorias,
        preços claros e uma experiência de compra tranquila.
    </p>

    <h2>Nossos valores</h2>
    <div class="beneficios">
        <div class="card">
            <h3>Transparência</h3>
            <p>Preço, frete e total do pedido sempre visíveis antes da finalização.</p>
        </div>
        <div class="card">
            <h3>Acessibilidade</h3>
            <p>Um site leve, que funciona bem no computador e no celular.</p>
        </div>
        <div class="card">
            <h3>Cuidado com os dados</h3>
            <p>Senhas protegidas e informações do cliente tratadas com segurança.</p>
        </div>
    </div>

    <h2>Como funciona</h2>
    <ol class="passos">
        <li>Crie sua conta e faça login.</li>
        <li>Navegue pelo catálogo e filtre por categoria ou busque por título e autor.</li>
        <li>Adicione os livros ao carrinho e confira o valor total.</li>
        <li>Finalize o pedido escolhendo a forma de pagamento.</li>
        <li>Acompanhe o andamento em "Meus pedidos".</li>
    </ol>

    <p class="nota">Projeto acadêmico desenvolvido para a disciplina de Desenvolvimento Web.</p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>