<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

$titulo_pagina = 'Livros';
$pagina_atual  = 'admin';
$admin_atual   = 'livros';
$css_extra     = ['assets/css/admin.css'];

$pdo = conectar();

$busca            = trim((string) ($_GET['q'] ?? ''));
$filtro_categoria = (int) filter_var($_GET['categoria'] ?? 0, FILTER_VALIDATE_INT);
$pagina           = max(1, (int) filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT));

$onde   = [];
$params = [];

if ($busca !== '') {
    $like     = '%' . addcslashes($busca, '%_\\') . '%';
    $onde[]   = '(l.titulo LIKE ? OR l.autor LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}
if ($filtro_categoria > 0) {
    $onde[]   = 'l.categoria_id = ?';
    $params[] = $filtro_categoria;
}
$clausula = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';

$por_pagina = 10;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM livros l $clausula");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$total_paginas = max(1, (int) ceil($total / $por_pagina));
$pagina        = min($pagina, $total_paginas);
$offset        = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare(
    "SELECT l.id, l.titulo, l.autor, l.preco, l.estoque, l.ativo, l.capa, c.nome AS categoria
       FROM livros l
       JOIN categorias c ON c.id = l.categoria_id
       $clausula
      ORDER BY l.titulo
      LIMIT $por_pagina OFFSET $offset"
);
$stmt->execute($params);
$livros = $stmt->fetchAll();

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();

$link_pagina = function (int $n) use ($busca, $filtro_categoria): string {
    $query = array_filter([
        'q'         => $busca,
        'categoria' => $filtro_categoria,
        'pagina'    => $n > 1 ? $n : 0,
    ]);
    return url('admin/livros/listar.php' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Livros</h1>
        <a class="btn btn-primario" href="<?= url('admin/livros/criar.php') ?>">+ Novo livro</a>
    </div>

    <?php exibir_flash(); ?>

    <form method="get" action="" class="admin-busca">
        <input type="search" name="q" placeholder="Buscar por título ou autor..." value="<?= e($busca) ?>">
        <select name="categoria" aria-label="Filtrar por categoria">
            <option value="0">Todas as categorias</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria['id'] ?>"
                    <?= $filtro_categoria === (int) $categoria['id'] ? 'selected' : '' ?>>
                    <?= e($categoria['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-contorno btn-pequeno">Filtrar</button>
        <?php if ($busca !== '' || $filtro_categoria > 0): ?>
            <a class="btn btn-pequeno" href="<?= url('admin/livros/listar.php') ?>">Limpar</a>
        <?php endif; ?>
    </form>

    <p class="nota"><?= $total ?> livro(s) encontrado(s).</p>

    <?php if (empty($livros)): ?>
        <div class="card vazio">Nenhum livro encontrado.</div>
    <?php else: ?>
        <div class="tabela-wrapper card">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Capa</th>
                        <th>Título</th>
                        <th>Categoria</th>
                        <th>Preço</th>
                        <th class="num">Estoque</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livros as $livro): ?>
                        <tr>
                            <td>
                                <?php if (!empty($livro['capa'])): ?>
                                    <img class="miniatura" src="<?= e(url('assets/img/capas/' . $livro['capa'])) ?>"
                                         alt="Capa de <?= e($livro['titulo']) ?>">
                                <?php else: ?>
                                    <span class="miniatura" aria-hidden="true">📖</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($livro['titulo']) ?></strong><br>
                                <small class="dica"><?= e($livro['autor']) ?></small>
                            </td>
                            <td><?= e($livro['categoria']) ?></td>
                            <td><?= formatar_preco((float) $livro['preco']) ?></td>
                            <td class="num <?= (int) $livro['estoque'] <= 5 ? 'estoque-baixo' : '' ?>">
                                <?= (int) $livro['estoque'] ?>
                            </td>
                            <td>
                                <?php if ((int) $livro['ativo'] === 1): ?>
                                    <span class="selo selo-ativo">Ativo</span>
                                <?php else: ?>
                                    <span class="selo selo-inativo">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="acoes">
                                    <a class="btn btn-contorno btn-pequeno"
                                       href="<?= url('admin/livros/editar.php?id=' . (int) $livro['id']) ?>">Editar</a>

                                    <form method="post" action="<?= url('admin/livros/excluir.php') ?>"
                                          data-confirmar="<?= e('Excluir o livro "' . $livro['titulo'] . '"?') ?>">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $livro['id'] ?>">
                                        <button type="submit" class="btn btn-perigo btn-pequeno">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav class="paginacao" aria-label="Paginação">
                <?php for ($n = 1; $n <= $total_paginas; $n++): ?>
                    <a href="<?= e($link_pagina($n)) ?>" class="<?= $n === $pagina ? 'ativo' : '' ?>"><?= $n ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>