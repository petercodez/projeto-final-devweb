<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';
require_once __DIR__ . '/../includes/pedidos.php';

exigir_login();

if (usuario_eh_admin()) {
    definir_flash('aviso', 'Administradores não podem finalizar compras.');
    redirecionar('admin/index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirecionar('pages/carrinho.php');
}

if (!validar_csrf()) {
    definir_flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar('pages/carrinho.php');
}

$pdo        = conectar();
$cliente_id = buscar_cliente_id($pdo, (int) $_SESSION['usuario_id']);

if ($cliente_id === null) {
    definir_flash('erro', 'Cadastro de cliente não encontrado.');
    redirecionar('pages/carrinho.php');
}

$itens = decodificar_itens((string) ($_POST['itens'] ?? ''));
if (!$itens) {
    definir_flash('aviso', 'Seu carrinho está vazio.');
    redirecionar('pages/carrinho.php');
}

$erros = [];
$forma = (string) ($_POST['forma_pagamento'] ?? 'pix');

if (isset($_POST['confirmar'])) {
    if (!isset(FORMAS_PAGAMENTO[$forma])) {
        $erros[] = 'Escolha uma forma de pagamento válida.';
    } else {
        $resultado = criar_pedido($pdo, $cliente_id, $itens, $forma);
        if ($resultado['ok']) {
            $_SESSION['limpar_carrinho'] = true;
            definir_flash('sucesso', 'Pedido #' . $resultado['pedido_id'] . ' realizado com sucesso!');
            redirecionar('pages/meus-pedidos.php');
        }
        $erros = $resultado['erros'];
    }
}

$livros    = carregar_livros($pdo, array_keys($itens));
$problemas = validar_itens($itens, $livros);
$erros     = array_values(array_unique(array_merge($erros, $problemas)));
$resumo    = montar_resumo($itens, $livros);
$t         = $resumo['totais'];

$stmt = $pdo->prepare('SELECT cep, logradouro, numero, complemento, bairro, cidade, uf FROM clientes WHERE id = ?');
$stmt->execute([$cliente_id]);
$endereco = $stmt->fetch();

$itens_json = json_encode(array_map(
    fn ($id, $qtd) => ['id' => $id, 'quantidade' => $qtd],
    array_keys($itens),
    array_values($itens)
));

$titulo_pagina = 'Finalizar compra';
$pagina_atual  = 'carrinho';
$css_extra     = ['assets/css/admin.css'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Finalizar compra</h1>

    <?php foreach ($erros as $erro): ?>
        <div class="alerta alerta-erro"><?= e($erro) ?></div>
    <?php endforeach; ?>

    <div class="tabela-wrapper card">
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
                <?php foreach ($resumo['linhas'] as $linha): ?>
                    <tr>
                        <td><?= e($linha['titulo']) ?></td>
                        <td class="num"><?= (int) $linha['quantidade'] ?></td>
                        <td><?= formatar_preco($linha['preco']) ?></td>
                        <td><?= formatar_preco($linha['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card pedido-totais">
        <p>Subtotal: <strong><?= formatar_preco($t['subtotal']) ?></strong></p>
        <p>Desconto: <strong><?= $t['desconto'] > 0 ? '- ' . formatar_preco($t['desconto']) : formatar_preco(0) ?></strong></p>
        <p>Frete: <strong><?= $t['frete'] == 0 ? 'Grátis' : formatar_preco($t['frete']) ?></strong></p>
        <p class="pedido-total">Total: <strong><?= formatar_preco($t['total']) ?></strong></p>
    </div>

    <?php if (!empty($endereco['logradouro'])): ?>
        <div class="card">
            <h2>Endereço de entrega</h2>
            <p>
                <?= e($endereco['logradouro']) ?>, <?= e($endereco['numero']) ?>
                <?= !empty($endereco['complemento']) ? ' - ' . e($endereco['complemento']) : '' ?><br>
                <?= e($endereco['bairro']) ?> - <?= e($endereco['cidade']) ?>/<?= e($endereco['uf']) ?>
                - CEP <?= e($endereco['cep']) ?>
            </p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('pages/checkout.php') ?>" class="card form-admin">
        <?= campo_csrf() ?>
        <input type="hidden" name="itens" value="<?= e($itens_json) ?>">
        <input type="hidden" name="confirmar" value="1">

        <div class="campo">
            <label for="forma_pagamento">Forma de pagamento</label>
            <select id="forma_pagamento" name="forma_pagamento" required>
                <?php foreach (FORMAS_PAGAMENTO as $valor => $rotulo): ?>
                    <option value="<?= e($valor) ?>" <?= $forma === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-acoes">
            <button type="submit" class="btn btn-destaque" <?= $problemas ? 'disabled' : '' ?>>Confirmar pedido</button>
            <a class="btn btn-contorno" href="<?= url('pages/carrinho.php') ?>">Voltar ao carrinho</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>