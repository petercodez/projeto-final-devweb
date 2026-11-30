<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

$titulo_pagina = 'Catálogo';
$pagina_atual  = 'catalogo';

$pdo = conectar();

$filtro_categoria = (int) filter_var($_GET['categoria'] ?? 0, FILTER_VALIDATE_INT);
$pagina           = max(1, (int) filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT));

$busca            = trim((string) ($_GET['q'] ?? ''));

// Opções de ordenação. O valor vindo da URL só escolhe uma chave desta lista:
// o texto digitado nunca é colocado no SQL.
$ordens = [
    'titulo'     => ['Título (A–Z)',  'l.titulo ASC'],
    'preco_asc'  => ['Menor preço',   'l.preco ASC, l.titulo ASC'],
    'preco_desc' => ['Maior preço',   'l.preco DESC, l.titulo ASC'],
    'recentes'   => ['Mais recentes', 'l.id DESC'],
];
$ordem = (string) ($_GET['ordem'] ?? 'titulo');
if (!isset($ordens[$ordem])) {
    $ordem = 'titulo';
}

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

if ($busca !== '') {
    $like     = '%' . addcslashes($busca, '%_\\') . '%';
    $onde[]   = '(l.titulo LIKE ? OR l.autor LIKE ?)';
    $params[] = $like;
    $params[] = $like;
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
      ORDER BY {$ordens[$ordem][1]}
      LIMIT $por_pagina OFFSET $offset"
);
$stmt->execute($params);
$livros = $stmt->fetchAll();

$link = function (array $extra = []) use ($filtro_categoria, $busca, $ordem): string {
    $query = array_filter(array_merge([
        'categoria' => $filtro_categoria,
        'q'         => $busca,
        'ordem'     => $ordem !== 'titulo' ? $ordem : '',
    ], $extra));
    return url('pages/catalogo.php' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Catálogo</h1>

    <form method="get" action="" class="catalogo-busca">
        <?php if ($filtro_categoria > 0): ?>
            <input type="hidden" name="categoria" value="<?= $filtro_categoria ?>">
        <?php endif; ?>
        <input type="search" name="q" placeholder="Buscar por título ou autor..." value="<?= e($busca) ?>">
        <select name="ordem" aria-label="Ordenar por">
            <?php foreach ($ordens as $chave => [$rotulo]): ?>
                <option value="<?= e($chave) ?>" <?= $ordem === $chave ? 'selected' : '' ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primario">Buscar</button>
    </form>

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

    <p class="nota">
        <?= $total ?> livro(s) encontrado(s)<?= $busca !== '' ? ' para "' . e($busca) . '"' : '' ?>.
        <?php if ($busca !== ''): ?>
            <a href="<?= e($link(['q' => ''])) ?>">Limpar busca</a>
        <?php endif; ?>
    </p>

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