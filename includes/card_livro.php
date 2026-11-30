<?php

$link_livro = url('pages/livro.php?id=' . (int) $livro['id']);
$esgotado   = isset($livro['estoque']) && (int) $livro['estoque'] === 0;
?>
<article class="livro-card">
    <a class="livro-card__capa" href="<?= e($link_livro) ?>">
        <?php if (!empty($livro['capa'])): ?>
            <img src="<?= e(url('assets/img/capas/' . $livro['capa'])) ?>"
                 alt="Capa do livro <?= e($livro['titulo']) ?>">
        <?php else: ?>
            <span class="livro-card__sem-capa" aria-hidden="true">📖</span>
        <?php endif; ?>

        <?php if ($esgotado): ?>
            <span class="livro-card__selo">Esgotado</span>
        <?php endif; ?>
    </a>

    <div class="livro-card__info">
        <h3><a href="<?= e($link_livro) ?>"><?= e($livro['titulo']) ?></a></h3>
        <p class="livro-card__autor"><?= e($livro['autor']) ?></p>
        <p class="livro-card__preco"><?= formatar_preco((float) $livro['preco']) ?></p>
        <a class="btn btn-primario btn-bloco" href="<?= e($link_livro) ?>">Ver detalhes</a>
    </div>
</article>