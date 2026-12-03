<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/pedidos.php';

exigir_admin();

$titulo_pagina = 'Clientes';
$pagina_atual  = 'admin';
$admin_atual   = 'clientes';
$css_extra     = ['assets/css/admin.css'];

$pdo = conectar();

$busca  = trim((string) ($_GET['q'] ?? ''));
$pagina = max(1, (int) filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT));

$params = [];
$onde   = '';

if ($busca !== '') {
    $like     = '%' . addcslashes($busca, '%_\\') . '%';
    $cond     = 'u.nome LIKE ? OR u.email LIKE ?';
    $params[] = $like;
    $params[] = $like;

    $digitos = somente_digitos($busca);
    if ($digitos !== '') {
        $cond    .= ' OR c.cpf LIKE ?';
        $params[] = '%' . $digitos . '%';
    }
    $onde = "WHERE ($cond)";
}

$junta = 'FROM clientes c JOIN usuarios u ON u.id = c.usuario_id';

$por_pagina = 10;

$stmt = $pdo->prepare("SELECT COUNT(*) $junta $onde");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$total_paginas = max(1, (int) ceil($total / $por_pagina));
$pagina        = min($pagina, $total_paginas);
$offset        = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare(
    "SELECT c.id, u.nome, u.email, c.cpf, c.telefone, c.cidade, c.uf, u.criado_em,
            (SELECT COUNT(*) FROM pedidos p WHERE p.cliente_id = c.id) AS total_pedidos
       $junta
       $onde
      ORDER BY u.nome
      LIMIT $por_pagina OFFSET $offset"
);
$stmt->execute($params);
$clientes = $stmt->fetchAll();

$link_pagina = function (int $n) use ($busca): string {
    $query = array_filter([
        'q'      => $busca,
        'pagina' => $n > 1 ? $n : 0,
    ]);
    return url('admin/clientes/listar.php' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Clientes</h1>
    </div>

    <?php exibir_flash(); ?>

    <form method="get" action="" class="admin-busca">
        <input type="search" name="q" placeholder="Buscar por nome, e-mail ou CPF..." value="<?= e($busca) ?>">
        <button type="submit" class="btn btn-contorno btn-pequeno">Buscar</button>
        <?php if ($busca !== ''): ?>
            <a class="btn btn-pequeno" href="<?= url('admin/clientes/listar.php') ?>">Limpar</a>
        <?php endif; ?>
    </form>

    <p class="nota"><?= $total ?> cliente(s) encontrado(s).</p>

    <?php if (empty($clientes)): ?>
        <div class="card vazio">Nenhum cliente encontrado.</div>
    <?php else: ?>
        <div class="tabela-wrapper card">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>CPF</th>
                        <th>Telefone</th>
                        <th>Cidade/UF</th>
                        <th class="num">Pedidos</th>
                        <th>Cadastro</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $cliente): ?>
                        <tr>
                            <td><?= (int) $cliente['id'] ?></td>
                            <td>
                                <strong><?= e($cliente['nome']) ?></strong><br>
                                <small class="dica"><?= e($cliente['email']) ?></small>
                            </td>
                            <td><?= e(formatar_cpf($cliente['cpf'])) ?></td>
                            <td><?= e(formatar_telefone($cliente['telefone'])) ?></td>
                            <td><?= e(trim($cliente['cidade'] . '/' . $cliente['uf'], '/')) ?></td>
                            <td class="num"><?= (int) $cliente['total_pedidos'] ?></td>
                            <td><?= e(formatar_data($cliente['criado_em'])) ?></td>
                            <td>
                                <div class="acoes">
                                    <a class="btn btn-contorno btn-pequeno"
                                       href="<?= url('admin/clientes/editar.php?id=' . (int) $cliente['id']) ?>">Editar</a>

                                    <form method="post" action="<?= url('admin/clientes/excluir.php') ?>"
                                          data-confirmar="<?= e('Excluir o cliente "' . $cliente['nome'] . '"?') ?>">
                                        <?= campo_csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $cliente['id'] ?>">
                                        <button type="submit" class="btn btn-perigo btn-pequeno"
                                            <?= (int) $cliente['total_pedidos'] > 0
                                                ? 'disabled title="Cliente com pedidos não pode ser excluído"'
                                                : '' ?>>Excluir</button>
                                    </form>
                                </div>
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