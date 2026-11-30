<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

$titulo_pagina = 'Editar categoria';
$pagina_atual  = 'admin';
$admin_atual   = 'categorias';
$css_extra     = ['assets/css/admin.css'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Categoria inválida.');
    redirecionar('admin/categorias/listar.php');
}

$pdo  = conectar();
$stmt = $pdo->prepare('SELECT id, nome, descricao FROM categorias WHERE id = ?');
$stmt->execute([$id]);
$categoria = $stmt->fetch();

if (!$categoria) {
    definir_flash('erro', 'Categoria não encontrada.');
    redirecionar('admin/categorias/listar.php');
}

$dados = [
    'nome'      => $categoria['nome'],
    'descricao' => (string) $categoria['descricao'],
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados['nome']      = trim((string) ($_POST['nome'] ?? ''));
    $dados['descricao'] = trim((string) ($_POST['descricao'] ?? ''));

    if (!validar_csrf()) {
        $erros[] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    if (mb_strlen($dados['nome']) < 2 || mb_strlen($dados['nome']) > 80) {
        $erros[] = 'O nome deve ter entre 2 e 80 caracteres.';
    }
    if (mb_strlen($dados['descricao']) > 255) {
        $erros[] = 'A descrição pode ter no máximo 255 caracteres.';
    }

    if (empty($erros)) {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM categorias WHERE nome = ? AND id <> ?');
            $stmt->execute([$dados['nome'], $id]);

            if ($stmt->fetch()) {
                $erros[] = 'Já existe outra categoria com esse nome.';
            } else {
                $stmt = $pdo->prepare('UPDATE categorias SET nome = ?, descricao = ? WHERE id = ?');
                $stmt->execute([
                    $dados['nome'],
                    $dados['descricao'] !== '' ? $dados['descricao'] : null,
                    $id,
                ]);

                definir_flash('sucesso', 'Categoria atualizada com sucesso.');
                redirecionar('admin/categorias/listar.php');
            }
        } catch (PDOException $e) {
            error_log('Erro ao editar categoria: ' . $e->getMessage());
            $erros[] = ($e->getCode() === '23000')
                ? 'Já existe outra categoria com esse nome.'
                : 'Não foi possível atualizar a categoria. Tente novamente.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Editar categoria</h1>
    </div>

    <div class="card form-admin">
        <?php if (!empty($erros)): ?>
            <div class="alerta alerta-erro">
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/categorias/editar.php?id=' . (int) $id)) ?>">
            <?= campo_csrf() ?>

            <div class="campo">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" required minlength="2" maxlength="80"
                       value="<?= e($dados['nome']) ?>">
            </div>

            <div class="campo">
                <label for="descricao">Descrição (opcional)</label>
                <input type="text" id="descricao" name="descricao" maxlength="255"
                       value="<?= e($dados['descricao']) ?>">
            </div>

            <div class="form-acoes">
                <button type="submit" class="btn btn-primario">Salvar alterações</button>
                <a class="btn btn-contorno" href="<?= url('admin/categorias/listar.php') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>