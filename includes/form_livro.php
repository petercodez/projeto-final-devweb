<?php

$capa_atual = $capa_atual ?? null;
?>
<form method="post" action="<?= e($acao) ?>" enctype="multipart/form-data">
    <?= campo_csrf() ?>

    <div class="form-grid">
        <div class="campo">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" required minlength="2" maxlength="200"
                   value="<?= e($dados['titulo']) ?>">
        </div>
        <div class="campo">
            <label for="autor">Autor</label>
            <input type="text" id="autor" name="autor" required minlength="2" maxlength="150"
                   value="<?= e($dados['autor']) ?>">
        </div>
    </div>

    <div class="form-grid">
        <div class="campo">
            <label for="categoria_id">Categoria</label>
            <select id="categoria_id" name="categoria_id" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['id'] ?>"
                        <?= (string) $categoria['id'] === (string) $dados['categoria_id'] ? 'selected' : '' ?>>
                        <?= e($categoria['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="editora">Editora (opcional)</label>
            <input type="text" id="editora" name="editora" maxlength="100"
                   value="<?= e($dados['editora']) ?>">
        </div>
    </div>

    <div class="form-grid">
        <div class="campo">
            <label for="isbn">ISBN (opcional)</label>
            <input type="text" id="isbn" name="isbn" maxlength="17"
                   value="<?= e($dados['isbn']) ?>">
        </div>
        <div class="campo">
            <label for="ano_publicacao">Ano de publicação (opcional)</label>
            <input type="number" id="ano_publicacao" name="ano_publicacao" min="1000" max="<?= (int) date('Y') + 1 ?>"
                   value="<?= e($dados['ano_publicacao']) ?>">
        </div>
    </div>

    <div class="form-grid">
        <div class="campo">
            <label for="preco">Preço (R$)</label>
            <input type="number" id="preco" name="preco" required step="0.01" min="0.01"
                   value="<?= e($dados['preco']) ?>">
        </div>
        <div class="campo">
            <label for="estoque">Estoque</label>
            <input type="number" id="estoque" name="estoque" required step="1" min="0"
                   value="<?= e($dados['estoque']) ?>">
        </div>
    </div>

    <div class="campo">
        <label for="descricao">Descrição (opcional)</label>
        <textarea id="descricao" name="descricao" rows="4" maxlength="2000"><?= e($dados['descricao']) ?></textarea>
    </div>

    <div class="campo">
        <label for="capa">Capa (JPG, PNG ou WEBP, até 2 MB)</label>

        <?php if ($capa_atual): ?>
            <div class="capa-atual">
                <img src="<?= e(url('assets/img/capas/' . $capa_atual)) ?>" alt="Capa atual do livro">
                <label class="checkbox">
                    <input type="checkbox" name="remover_capa" value="1"> Remover a capa atual
                </label>
            </div>
        <?php endif; ?>

        <input type="file" id="capa" name="capa" accept="image/jpeg,image/png,image/webp">
    </div>

    <label class="checkbox">
        <input type="checkbox" name="ativo" value="1" <?= !empty($dados['ativo']) ? 'checked' : '' ?>>
        Livro ativo (visível no catálogo)
    </label>

    <div class="form-acoes">
        <button type="submit" class="btn btn-primario"><?= e($rotulo_botao) ?></button>
        <a class="btn btn-contorno" href="<?= url('admin/livros/listar.php') ?>">Cancelar</a>
    </div>
</form>