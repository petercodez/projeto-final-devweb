<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/pedidos.php';

exigir_login();

if (usuario_eh_admin()) {
    redirecionar('admin/pedidos/listar.php');
}

$titulo_pagina = 'Meus pedidos';
$pagina_atual  = 'pedidos';
$css_extra     = ['assets/css/admin.css'];

$limpar_carrinho = !empty($_SESSION['limpar_carrinho']);
unset($_SESSION['limpar_carrinho']);

$pdo        = conectar();
$cliente_id = buscar_cliente_id($pdo, (int) $_SESSION['usuario_id']);

$pedidos          = [];
$itens_por_pedido = [];

if ($cliente_id !== null) {
    $stmt = $pdo->prepare(
        'SELECT id, status, subtotal, desconto, frete, total, forma_pagamento, criado_em
           FROM pedidos WHERE cliente_id = ? ORDER BY id DESC'
    );
    $stmt->execute([$cliente_id]);
    $pedidos = $stmt->fetchAll();

    if ($pedidos) {
        $ids    = array_column($pedidos, 'id');
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt   = $pdo->prepare(
            "SELECT i.pedido_id, i.quantidade, i.preco_unitario, l.titulo
               FROM itens_pedido i
               JOIN livros l ON l.id = i.livro_id
              WHERE i.pedido_id IN ($marcas)
              ORDER BY l.titulo"
        );
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $item) {
            $itens_por_pedido[(int) $item['pedido_id']][] = $item;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Meus pedidos</h1>

    <?php exibir_flash(); ?>

    <?php if (empty($pedidos)): ?>
        <div class="card vazio">
            <p>Você ainda não fez nenhum pedido.</p>
            <a class="btn btn-primario" href="<?= url('pages/catalogo.php') ?>">Ver catálogo</a>
        </div>
    <?php else: ?>
        <?php foreach ($pedidos as $pedido): ?>
            <section class="card pedido">
                <div class="pedido__topo">
                    <h2>Pedido #<?= (int) $pedido['id'] ?></h2>
                    <span class="selo selo-status-<?= e($pedido['status']) ?>"><?= e(rotulo_status($pedido['status'])) ?></span>
                </div>
                <p class="nota">
                    <?= e(formatar_data($pedido['criado_em'])) ?>
                    · <?= e(FORMAS_PAGAMENTO[$pedido['forma_pagamento']] ?? $pedido['forma_pagamento']) ?>
                </p>

                <div class="tabela-wrapper">
                    <table class="tabela">
                        <thead>
                            <tr>
                                <th>Livro</th>
                                <th class="num">Qtd.</th>
                                <th>Preço</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens_por_pedido[(int) $pedido['id']] ?? [] as $item): ?>
                                <tr>
                                    <td><?= e($item['titulo']) ?></td>
                                    <td class="num"><?= (int) $item['quantidade'] ?></td>
                                    <td><?= formatar_preco((float) $item['preco_unitario']) ?></td>
                                    <td><?= formatar_preco((float) $item['preco_unitario'] * (int) $item['quantidade']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pedido-totais">
                    <p>Subtotal: <?= formatar_preco((float) $pedido['subtotal']) ?></p>
                    <p>Desconto: <?= (float) $pedido['desconto'] > 0 ? '- ' . formatar_preco((float) $pedido['desconto']) : formatar_preco(0) ?></p>
                    <p>Frete: <?= (float) $pedido['frete'] == 0 ? 'Grátis' : formatar_preco((float) $pedido['frete']) ?></p>
                    <p class="pedido-total">Total: <strong><?= formatar_preco((float) $pedido['total']) ?></strong></p>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($limpar_carrinho): ?>
<script>
    try { localStorage.removeItem('livraria_carrinho'); } catch (e) {}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>