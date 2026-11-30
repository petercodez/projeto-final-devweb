<?php

$admin_atual = $admin_atual ?? '';

$itens_admin = [
    'painel'     => ['Painel',     'admin/index.php'],
    'livros'     => ['Livros',     'admin/livros/listar.php'],
    'categorias' => ['Categorias', 'admin/categorias/listar.php'],
    'clientes'   => ['Clientes',   'admin/clientes/listar.php'],
    'pedidos'    => ['Pedidos',    'admin/pedidos/listar.php'],
];
?>
<nav class="admin-menu" aria-label="Menu administrativo">
    <?php foreach ($itens_admin as $chave => [$rotulo, $caminho]): ?>
        <a href="<?= url($caminho) ?>" class="<?= classe_ativa($chave, $admin_atual) ?>"><?= e($rotulo) ?></a>
    <?php endforeach; ?>
</nav>