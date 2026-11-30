<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

$titulo_pagina = 'Catálogo';
$pagina_atual  = 'catalogo';

$pdo = conectar();

$filtro_categoria = (int) filter_var($_GET['categoria'] ?? 0, FILTER_VALIDATE_INT);
$pagina           = max(1, (int) filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT));

$categorias = $pdo->query(
    'SELECT c.id, c.nome, COUNT(l.id) AS total
       FROM categorias c
       LEFT JOIN livros l ON l.categoria_id = c.id AND l.ativo = 1
      GROUP BY c.id, c.nome
      ORDER BY c.nome'
)->fetchAll();

$onde   = ['l.ativo = 1'];
$params = [];

if ($filtro_categoria > 0) {
    $onde[]   = 'l.categoria_id = ?';
    $params[] = $filtro_categoria;
}
$clausula = 'WHERE ' . implode(' AND ', $onde);

$por_pagina = 12;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM livros l $clausula");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$total_paginas = max(1, (int) ceil($total / $por_pagina));
$pagina        = min($pagina, $total_paginas);
$offset        = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare(
    "SELECT l.id, l.titulo, l.autor, l.preco, l.capa, l.estoque
       FROM livros l
       $clausula
      ORDER BY l.titulo
      LIMIT $por_pagina OFFSET $offset"
);
$stmt->execute($params);
$livros = $stmt->fetchAll();

$link = function (array $extra = []) use ($filtro_categoria): string {
    $query = array_filter(array_merge(['categoria' => $filtro_categoria], $extra));
    return url('pages/catalogo.php' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Catálogo</h1>

    <ul class="categorias">
        <li>
            <a class="categoria-chip <?= $filtro_categoria === 0 ? 'ativo' : '' ?>"
               href="<?= e($link(['categoria' => 0])) ?>">Todas</a>
        </li>
        <?php foreach ($categorias as $categoria): ?>
            <li>
                <a class="categoria-chip <?= $filtro_categoria === (int) $categoria['id'] ? 'ativo' : '' ?>"
                   href="<?= e($link(['categoria' => (int) $categoria['id']])) ?>">
                    <?= e($categoria['nome']) ?> <small>(<?= (int) $categoria['total'] ?>)</small>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="nota"><?= $total ?> livro(s) encontrado(s).</p>

    <?php if (empty($livros)): ?>
        <div class="card vazio">Nenhum livro encontrado.</div>
    <?php else: ?>
        <div class="grade">
            <?php foreach ($livros as $livro): ?>
                <?php require __DIR__ . '/../includes/card_livro.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav class="paginacao" aria-label="Paginação">
                <?php for ($n = 1; $n <= $total_paginas; $n++): ?>
                    <a href="<?= e($link(['pagina' => $n > 1 ? $n : 0])) ?>"
                       class="<?= $n === $pagina ? 'ativo' : '' ?>"><?= $n ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>