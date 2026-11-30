<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

$titulo_pagina = 'Categorias';
$pagina_atual  = 'admin';
$admin_atual   = 'categorias';
$css_extra     = ['assets/css/admin.css'];

$busca  = trim((string) ($_GET['q'] ?? ''));
$params = [];
$sql    = 'SELECT c.id, c.nome, c.descricao, COUNT(l.id) AS total_livros
             FROM categorias c
             LEFT JOIN livros l ON l.categoria_id = c.id';

if ($busca !== '') {
    $sql     .= ' WHERE c.nome LIKE ?';
    $params[] = '%' . addcslashes($busca, '%_\\') . '%';
}

$sql .= ' GROUP BY c.id, c.nome, c.descricao ORDER BY c.nome';

$stmt = conectar()->prepare($sql);
$stmt->execute($params);
$categorias = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Categorias</h1>
        <a class="btn btn-primario" href="<?= url('admin/categorias/criar.php') ?>">+ Nova categoria</a>
    </div>

    <?php exibir_flash(); ?>

    <form method="get" action="" class="admin-busca">
        <input type="search" name="q" placeholder="Buscar por nome..." value="<?= e($busca) ?>">
        <button type="submit" class="btn btn-contorno btn-pequeno">Buscar</button>
        <?php if ($busca !== ''): ?>
            <a class="btn btn-pequeno" href="<?= url('admin/categorias/listar.php') ?>">Limpar</a>
        <?php endif; ?>
    </form>

    <?php if (empty($categorias)): ?>
        <div class="card vazio">Nenhuma categoria encontrada.</div>
    <?php else: ?>
        <div class="tabela-wrapper card">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>Descrição</th>
                        <th class="num">Livros</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $categoria): ?>
                        <tr>
                            <td><?= (int) $categoria['id'] ?></td>
                            <td><?= e($categoria['nome']) ?></td>
                            <td><?= e($categoria['descricao']) ?></td>
                            <td class="num"><?= (int) $categoria['total_livros'] ?></td>
                            <td>
                                <div class="acoes">
                                    <a class="btn btn-contorno btn-pequeno"
                                       href="<?= url('admin/categorias/editar.php?id=' . (int) $categoria['id']) ?>">Editar</a>

                                    <form method="post" action="<?= url('admin/categorias/excluir.php') ?>"
                                          data-confirmar="<?= e('Excluir a categoria "' . $categoria['nome'] . '"?') ?>">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
                                        <button type="submit" class="btn btn-perigo btn-pequeno"
                                            <?= (int) $categoria['total_livros'] > 0
                                                ? 'disabled title="Categoria com livros não pode ser excluída"'
                                                : '' ?>>Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>