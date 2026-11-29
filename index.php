<?php
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/funcoes.php';

$titulo_pagina = '';
$pagina_atual  = 'inicio';

$categorias = [];
$destaques  = [];
$erro_banco = false;

try {
    $pdo = conectar();
    $categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
    $destaques  = $pdo->query(
        'SELECT id, titulo, autor, preco, capa
           FROM livros
          WHERE ativo = 1
          ORDER BY id DESC
          LIMIT 4'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Erro na home: ' . $e->getMessage());
    $erro_banco = true;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <section class="hero">
        <h1>Encontre sua próxima leitura</h1>
        <p>Clássicos da literatura, ficção científica, fantasia, tecnologia e muito mais, em um só lugar.</p>
        <div class="hero__acoes">
            <a class="btn btn-destaque" href="<?= url('pages/catalogo.php') ?>">Ver catálogo</a>
            <a class="btn btn-contorno-claro" href="<?= url('pages/cadastro.php') ?>">Criar conta</a>
        </div>
    </section>
</div>

<?php if (!empty($categorias)): ?>
<section class="container secao">
    <h2>Categorias</h2>
    <ul class="categorias">
        <?php foreach ($categorias as $categoria): ?>
            <li>
                <a class="categoria-chip"
                   href="<?= url('pages/catalogo.php?categoria=' . (int) $categoria['id']) ?>">
                    <?= e($categoria['nome']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="container secao">
    <h2>Últimos livros adicionados</h2>

    <?php if ($erro_banco): ?>
        <div class="alerta alerta-erro">
            Não foi possível carregar os livros. Verifique se o banco de dados foi importado.
        </div>
    <?php elseif (empty($destaques)): ?>
        <p>Nenhum livro cadastrado ainda.</p>
    <?php else: ?>
        <div class="grade">
            <?php foreach ($destaques as $livro): ?>
                <?php $link = url('pages/livro.php?id=' . (int) $livro['id']); ?>
                <article class="livro-card">
                    <a class="livro-card__capa" href="<?= e($link) ?>">
                        <?php if (!empty($livro['capa'])): ?>
                            <img src="<?= e(url('assets/img/capas/' . $livro['capa'])) ?>"
                                 alt="Capa do livro <?= e($livro['titulo']) ?>">
                        <?php else: ?>
                            <span class="livro-card__sem-capa" aria-hidden="true">📖</span>
                        <?php endif; ?>
                    </a>
                    <div class="livro-card__info">
                        <h3><a href="<?= e($link) ?>"><?= e($livro['titulo']) ?></a></h3>
                        <p class="livro-card__autor"><?= e($livro['autor']) ?></p>
                        <p class="livro-card__preco"><?= formatar_preco((float) $livro['preco']) ?></p>
                        <a class="btn btn-primario btn-bloco" href="<?= e($link) ?>">Ver detalhes</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="container secao">
    <h2>Por que comprar aqui?</h2>
    <div class="beneficios">
        <div class="card beneficio">
            <div class="beneficio__icone">📚</div>
            <h3>Catálogo variado</h3>
            <p>Livros de diversas categorias, dos clássicos aos lançamentos.</p>
        </div>
        <div class="card beneficio">
            <div class="beneficio__icone">💳</div>
            <h3>Pagamento facilitado</h3>
            <p>Pague com Pix, cartão ou boleto e veja o parcelamento no carrinho.</p>
        </div>
        <div class="card beneficio">
            <div class="beneficio__icone">🚚</div>
            <h3>Frete calculado na hora</h3>
            <p>Acompanhe o valor total do pedido antes de finalizar a compra.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>