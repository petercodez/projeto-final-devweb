<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

$pagina_atual = 'catalogo';

$id    = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$livro = false;
$pdo   = conectar();

if ($id && $id > 0) {
    $stmt = $pdo->prepare(
        'SELECT l.*, c.nome AS categoria
           FROM livros l
           JOIN categorias c ON c.id = l.categoria_id
          WHERE l.id = ? AND l.ativo = 1'
    );
    $stmt->execute([$id]);
    $livro = $stmt->fetch();
}

if (!$livro) {
    http_response_code(404);
    $titulo_pagina = 'Livro não encontrado';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="container">
        <h1>Livro não encontrado</h1>
        <p>O livro que você procura não existe ou não está mais disponível.</p>
        <a class="btn btn-primario" href="<?= url('pages/catalogo.php') ?>">Voltar ao catálogo</a>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$titulo_pagina = $livro['titulo'];

$estoque = (int) $livro['estoque'];
if ($estoque === 0) {
    $estoque_texto  = 'Esgotado';
    $estoque_classe = 'estoque--esgotado';
} elseif ($estoque <= 5) {
    $estoque_texto  = 'Últimas ' . $estoque . ' unidade(s)';
    $estoque_classe = 'estoque--baixo';
} else {
    $estoque_texto  = 'Em estoque';
    $estoque_classe = '';
}

$stmt = $pdo->prepare(
    'SELECT id, titulo, autor, preco, capa, estoque
       FROM livros
      WHERE categoria_id = ? AND ativo = 1 AND id <> ?
      ORDER BY titulo
      LIMIT 4'
);
$stmt->execute([(int) $livro['categoria_id'], (int) $livro['id']]);
$relacionados = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <p><a class="voltar" href="<?= url('pages/catalogo.php') ?>">← Voltar ao catálogo</a></p>

    <div class="detalhe">
        <div class="detalhe__capa">
            <?php if (!empty($livro['capa'])): ?>
                <img src="<?= e(url('assets/img/capas/' . $livro['capa'])) ?>"
                     alt="Capa do livro <?= e($livro['titulo']) ?>">
            <?php else: ?>
                <span aria-hidden="true">📖</span>
            <?php endif; ?>
        </div>

        <div class="detalhe__info">
            <a class="categoria-chip"
               href="<?= e(url('pages/catalogo.php?categoria=' . (int) $livro['categoria_id'])) ?>">
                <?= e($livro['categoria']) ?>
            </a>

            <h1><?= e($livro['titulo']) ?></h1>
            <p class="detalhe__autor">de <?= e($livro['autor']) ?></p>

            <p class="detalhe__preco"><?= formatar_preco((float) $livro['preco']) ?></p>
            <p class="estoque <?= $estoque_classe ?>"><?= e($estoque_texto) ?></p>

            <div class="comprar"
                 data-livro-id="<?= (int) $livro['id'] ?>"
                 data-livro-titulo="<?= e($livro['titulo']) ?>"
                 data-livro-preco="<?= e($livro['preco']) ?>"
                 data-livro-estoque="<?= $estoque ?>">
                <div class="campo">
                    <label for="quantidade">Quantidade</label>
                    <input type="number" id="quantidade" value="1" min="1" max="<?= max($estoque, 1) ?>"
                           <?= $estoque === 0 ? 'disabled' : '' ?>>
                </div>
                <button type="button" id="btn-adicionar" class="btn btn-destaque"
                        <?= $estoque === 0 ? 'disabled' : '' ?>>Adicionar ao carrinho</button>
            </div>

            <?php if (!empty($livro['descricao'])): ?>
                <h2>Sobre o livro</h2>
                <p><?= nl2br(e($livro['descricao'])) ?></p>
            <?php endif; ?>

            <h2>Ficha técnica</h2>
            <dl class="ficha">
                <dt>Autor</dt>
                <dd><?= e($livro['autor']) ?></dd>

                <?php if (!empty($livro['editora'])): ?>
                    <dt>Editora</dt>
                    <dd><?= e($livro['editora']) ?></dd>
                <?php endif; ?>

                <?php if (!empty($livro['ano_publicacao'])): ?>
                    <dt>Ano</dt>
                    <dd><?= (int) $livro['ano_publicacao'] ?></dd>
                <?php endif; ?>

                <?php if (!empty($livro['isbn'])): ?>
                    <dt>ISBN</dt>
                    <dd><?= e($livro['isbn']) ?></dd>
                <?php endif; ?>

                <dt>Categoria</dt>
                <dd><?= e($livro['categoria']) ?></dd>
            </dl>
        </div>
    </div>

    <?php if (!empty($relacionados)): ?>
        <section class="secao">
            <h2>Outros livros de <?= e($livro['categoria']) ?></h2>
            <div class="grade">
                <?php foreach ($relacionados as $livro): ?>
                    <?php require __DIR__ . '/../includes/card_livro.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>