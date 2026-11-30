<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('admin/categorias/listar.php');
}

if (!validar_csrf()) {
    definir_flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar('admin/categorias/listar.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Categoria inválida.');
    redirecionar('admin/categorias/listar.php');
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM livros WHERE categoria_id = ?');
    $stmt->execute([$id]);

    if ((int) $stmt->fetchColumn() > 0) {
        definir_flash('erro', 'Não é possível excluir: existem livros nesta categoria.');
    } else {
        $stmt = $pdo->prepare('DELETE FROM categorias WHERE id = ?');
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            definir_flash('sucesso', 'Categoria excluída com sucesso.');
        } else {
            definir_flash('erro', 'Categoria não encontrada.');
        }
    }
} catch (PDOException $e) {
    error_log('Erro ao excluir categoria: ' . $e->getMessage());
    definir_flash('erro', 'Não foi possível excluir a categoria.');
}

redirecionar('admin/categorias/listar.php');