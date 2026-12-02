<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('admin/clientes/listar.php');
}

if (!validar_csrf()) {
    definir_flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar('admin/clientes/listar.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Cliente inválido.');
    redirecionar('admin/clientes/listar.php');
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare('SELECT usuario_id FROM clientes WHERE id = ?');
    $stmt->execute([$id]);
    $usuario_id = $stmt->fetchColumn();

    if ($usuario_id === false) {
        definir_flash('erro', 'Cliente não encontrado.');
        redirecionar('admin/clientes/listar.php');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pedidos WHERE cliente_id = ?');
    $stmt->execute([$id]);

    if ((int) $stmt->fetchColumn() > 0) {
        definir_flash('erro', 'Não é possível excluir: o cliente possui pedidos.');
    } else {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND perfil = 'cliente'");
        $stmt->execute([(int) $usuario_id]);

        if ($stmt->rowCount() > 0) {
            definir_flash('sucesso', 'Cliente excluído com sucesso.');
        } else {
            definir_flash('erro', 'Não foi possível excluir o cliente.');
        }
    }
} catch (PDOException $e) {
    error_log('Erro ao excluir cliente: ' . $e->getMessage());
    definir_flash('erro', 'Não foi possível excluir o cliente.');
}

redirecionar('admin/clientes/listar.php');