<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/upload.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('admin/livros/listar.php');
}

if (!validar_csrf()) {
    definir_flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar('admin/livros/listar.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Livro inválido.');
    redirecionar('admin/livros/listar.php');
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare('SELECT capa FROM livros WHERE id = ?');
    $stmt->execute([$id]);
    $livro = $stmt->fetch();

    if (!$livro) {
        definir_flash('erro', 'Livro não encontrado.');
        redirecionar('admin/livros/listar.php');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM itens_pedido WHERE livro_id = ?');
    $stmt->execute([$id]);

    if ((int) $stmt->fetchColumn() > 0) {
        definir_flash('erro', 'Este livro possui pedidos e não pode ser excluído. Edite-o e desmarque "Livro ativo".');
    } else {
        $stmt = $pdo->prepare('DELETE FROM livros WHERE id = ?');
        $stmt->execute([$id]);

        remover_capa($livro['capa']);
        definir_flash('sucesso', 'Livro excluído com sucesso.');
    }
} catch (PDOException $e) {
    error_log('Erro ao excluir livro: ' . $e->getMessage());
    definir_flash('erro', 'Não foi possível excluir o livro.');
}

redirecionar('admin/livros/listar.php');