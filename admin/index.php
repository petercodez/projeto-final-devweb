<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

exigir_admin();

$titulo_pagina = 'Painel administrativo';
$pagina_atual  = 'admin';
$admin_atual   = 'painel';
$css_extra     = ['assets/css/admin.css'];

$totais = conectar()->query(
    'SELECT (SELECT COUNT(*) FROM livros)     AS livros,
            (SELECT COUNT(*) FROM categorias) AS categorias,
            (SELECT COUNT(*) FROM clientes)   AS clientes,
            (SELECT COUNT(*) FROM pedidos)    AS pedidos'
)->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../includes/admin_menu.php'; ?>
    <h1>Painel administrativo</h1>
    <p>Bem-vindo(a), <?= e($_SESSION['usuario_nome']) ?>.</p>

    <div class="beneficios">
        <a class="card painel-card" href="<?= url('admin/livros/listar.php') ?>">
            <strong><?= (int) $totais['livros'] ?></strong> Livros
        </a>
        <a class="card painel-card" href="<?= url('admin/categorias/listar.php') ?>">
            <strong><?= (int) $totais['categorias'] ?></strong> Categorias
        </a>
        <a class="card painel-card" href="<?= url('admin/clientes/listar.php') ?>">
            <strong><?= (int) $totais['clientes'] ?></strong> Clientes
        </a>
        <a class="card painel-card" href="<?= url('admin/pedidos/listar.php') ?>">
            <strong><?= (int) $totais['pedidos'] ?></strong> Pedidos
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>