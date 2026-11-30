<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/pedidos.php';

exigir_admin();

$titulo_pagina = 'Pedidos';
$pagina_atual  = 'admin';
$admin_atual   = 'pedidos';
$css_extra     = ['assets/css/admin.css'];

$pdo = conectar();

$busca  = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$status = isset(STATUS_PEDIDO[$status]) ? $status : '';
$pagina = max(1, (int) filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT));

$onde   = [];
$params = [];

if ($busca !== '') {
    $onde[]   = '(u.nome LIKE ? OR CAST(p.id AS CHAR) = ?)';
    $params[] = '%' . addcslashes($busca, '%_\\') . '%';
    $params[] = $busca;
}
if ($status !== '') {
    $onde[]   = 'p.status = ?';
    $params[] = $status;
}
$clausula = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';

$junta = 'FROM pedidos p
          JOIN clientes c ON c.id = p.cliente_id
          JOIN usuarios u ON u.id = c.usuario_id';

$por_pagina = 10;

$stmt = $pdo->prepare("SELECT COUNT(*) $junta $clausula");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$total_paginas = max(1, (int) ceil($total / $por_pagina));
$pagina        = min($pagina, $total_paginas);
$offset        = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare(
    "SELECT p.id, p.status, p.total, p.forma_pagamento, p.criado_em, u.nome AS cliente,
            (SELECT COALESCE(SUM(i.quantidade), 0) FROM itens_pedido i WHERE i.pedido_id = p.id) AS qtd_itens
       $junta
       $clausula
      ORDER BY p.id DESC
      LIMIT $por_pagina OFFSET $offset"
);
$stmt->execute($params);
$pedidos = $stmt->fetchAll();

$link_pagina = function (int $n) use ($busca, $status): string {
    $query = array_filter([
        'q'      => $busca,
        'status' => $status,
        'pagina' => $n > 1 ? $n : 0,
    ]);
    return url('admin/pedidos/listar.php' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Pedidos</h1>
    </div>

    <?php exibir_flash(); ?>

    <form method="get" action="" class="admin-busca">
        <input type="search" name="q" placeholder="Buscar por nº do pedido ou cliente..." value="<?= e($busca) ?>">
        <select name="status" aria-label="Filtrar por status">
            <option value="">Todos os status</option>
            <?php foreach (STATUS_PEDIDO as $valor => $rotulo): ?>
                <option value="<?= e($valor) ?>" <?= $status === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-contorno btn-pequeno">Filtrar</button>
        <?php if ($busca !== '' || $status !== ''): ?>
            <a class="btn btn-pequeno" href="<?= url('admin/pedidos/listar.php') ?>">Limpar</a>
        <?php endif; ?>
    </form>

    <p class="nota"><?= $total ?> pedido(s) encontrado(s).</p>

    <?php if (empty($pedidos)): ?>
        <div class="card vazio">Nenhum pedido encontrado.</div>
    <?php else: ?>
        <div class="tabela-wrapper card">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nº</th>
                        <th>Data</th>
                        <th>Cliente</th>
                        <th class="num">Itens</th>
                        <th>Total</th>
                        <th>Pagamento</th>
                        <th>Status</th>
                        <th>Alterar status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td>#<?= (int) $pedido['id'] ?></td>
                            <td><?= e(formatar_data($pedido['criado_em'])) ?></td>
                            <td><?= e($pedido['cliente']) ?></td>
                            <td class="num"><?= (int) $pedido['qtd_itens'] ?></td>
                            <td><?= formatar_preco((float) $pedido['total']) ?></td>
                            <td><?= e(FORMAS_PAGAMENTO[$pedido['forma_pagamento']] ?? $pedido['forma_pagamento']) ?></td>
                            <td><span class="selo selo-status-<?= e($pedido['status']) ?>"><?= e(rotulo_status($pedido['status'])) ?></span></td>
                            <td>
                                <?php if ($pedido['status'] === 'cancelado'): ?>
                                    <small class="dica">Encerrado</small>
                                <?php else: ?>
                                    <form method="post" action="<?= url('admin/pedidos/atualizar-status.php') ?>"
                                          class="form-status"
                                          data-confirmar="<?= e('Atualizar o status do pedido #' . $pedido['id'] . '?') ?>">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $pedido['id'] ?>">
                                        <select name="status" aria-label="Novo status do pedido <?= (int) $pedido['id'] ?>">
                                            <?php foreach (STATUS_PEDIDO as $valor => $rotulo): ?>
                                                <option value="<?= e($valor) ?>" <?= $pedido['status'] === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-contorno btn-pequeno">Atualizar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_paginas > 1): ?>
            <nav class="paginacao" aria-label="Paginação">
                <?php for ($n = 1; $n <= $total_paginas; $n++): ?>
                    <a href="<?= e($link_pagina($n)) ?>" class="<?= $n === $pagina ? 'ativo' : '' ?>"><?= $n ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>