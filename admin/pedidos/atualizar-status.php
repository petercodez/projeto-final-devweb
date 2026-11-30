<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/pedidos.php';

exigir_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('admin/pedidos/listar.php');
}

if (!validar_csrf()) {
    definir_flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar('admin/pedidos/listar.php');
}

$id     = (int) filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
$status = (string) ($_POST['status'] ?? '');

if ($id < 1) {
    definir_flash('erro', 'Pedido inválido.');
    redirecionar('admin/pedidos/listar.php');
}

$resultado = atualizar_status_pedido(conectar(), $id, $status);
definir_flash($resultado['ok'] ? 'sucesso' : 'erro', $resultado['mensagem']);

redirecionar('admin/pedidos/listar.php');