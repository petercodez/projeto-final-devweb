<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';

exigir_admin();

$titulo_pagina = 'Editar cliente';
$pagina_atual  = 'admin';
$admin_atual   = 'clientes';
$css_extra     = ['assets/css/admin.css'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Cliente inválido.');
    redirecionar('admin/clientes/listar.php');
}

$pdo  = conectar();
$stmt = $pdo->prepare(
    'SELECT c.id, c.usuario_id, u.nome, u.email, c.cpf, c.telefone, c.cep, c.logradouro,
            c.numero, c.complemento, c.bairro, c.cidade, c.uf
       FROM clientes c
       JOIN usuarios u ON u.id = c.usuario_id
      WHERE c.id = ?'
);
$stmt->execute([$id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    definir_flash('erro', 'Cliente não encontrado.');
    redirecionar('admin/clientes/listar.php');
}

$campos = ['nome', 'email', 'cpf', 'telefone', 'cep', 'uf', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade'];
$dados  = [];
foreach ($campos as $campo) {
    $dados[$campo] = (string) $cliente[$campo];
}
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $campo) {
        $dados[$campo] = trim((string) ($_POST[$campo] ?? ''));
    }
    $dados['email'] = strtolower($dados['email']);
    $dados['uf']    = strtoupper($dados['uf']);
    $cpf            = somente_digitos($dados['cpf']);
    $telefone       = somente_digitos($dados['telefone']);
    $cep            = somente_digitos($dados['cep']);

    if (!validar_csrf()) {
        $erros[] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    if (mb_strlen($dados['nome']) < 3 || mb_strlen($dados['nome']) > 120) {
        $erros[] = 'Informe o nome completo (3 a 120 caracteres).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($dados['email']) > 150) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (!validar_cpf($cpf)) {
        $erros[] = 'Informe um CPF válido.';
    }
    if (!in_array(strlen($telefone), [10, 11], true)) {
        $erros[] = 'Informe o telefone com DDD.';
    }
    if (strlen($cep) !== 8) {
        $erros[] = 'Informe um CEP com 8 dígitos.';
    }

    $limites = ['logradouro' => 150, 'numero' => 10, 'bairro' => 80, 'cidade' => 80];
    $rotulos = ['logradouro' => 'o logradouro', 'numero' => 'o número', 'bairro' => 'o bairro', 'cidade' => 'a cidade'];
    foreach ($limites as $campo => $max) {
        if ($dados[$campo] === '' || mb_strlen($dados[$campo]) > $max) {
            $erros[] = 'Informe ' . $rotulos[$campo] . ' (máximo de ' . $max . ' caracteres).';
        }
    }
    if (mb_strlen($dados['complemento']) > 80) {
        $erros[] = 'O complemento pode ter no máximo 80 caracteres.';
    }
    if (!preg_match('/^[A-Z]{2}$/', $dados['uf'])) {
        $erros[] = 'Informe a UF com 2 letras (ex.: DF).';
    }

    if (empty($erros)) {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = ? AND id <> ?');
            $stmt->execute([$dados['email'], (int) $cliente['usuario_id']]);
            if ($stmt->fetch()) {
                $erros[] = 'Este e-mail já está cadastrado para outro usuário.';
            }

            $stmt = $pdo->prepare('SELECT 1 FROM clientes WHERE cpf = ? AND id <> ?');
            $stmt->execute([$cpf, $id]);
            if ($stmt->fetch()) {
                $erros[] = 'Este CPF já está cadastrado para outro cliente.';
            }

            if (empty($erros)) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('UPDATE usuarios SET nome = ?, email = ? WHERE id = ?');
                $stmt->execute([$dados['nome'], $dados['email'], (int) $cliente['usuario_id']]);

                $stmt = $pdo->prepare(
                    'UPDATE clientes
                        SET cpf = ?, telefone = ?, cep = ?, logradouro = ?, numero = ?,
                            complemento = ?, bairro = ?, cidade = ?, uf = ?
                      WHERE id = ?'
                );
                $stmt->execute([
                    $cpf, $telefone, $cep, $dados['logradouro'], $dados['numero'],
                    $dados['complemento'] !== '' ? $dados['complemento'] : null,
                    $dados['bairro'], $dados['cidade'], $dados['uf'],
                    $id,
                ]);

                $pdo->commit();

                definir_flash('sucesso', 'Cliente atualizado com sucesso.');
                redirecionar('admin/clientes/listar.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao editar cliente: ' . $e->getMessage());
            $erros[] = ($e->getCode() === '23000')
                ? 'E-mail ou CPF já cadastrado.'
                : 'Não foi possível atualizar o cliente. Tente novamente.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Editar cliente</h1>
    </div>

    <div class="card form-admin form-admin--larga">
        <?php if (!empty($erros)): ?>
            <div class="alerta alerta-erro">
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/clientes/editar.php?id=' . (int) $id)) ?>">
            <?= campo_csrf() ?>

            <h2 class="form-secao">Dados pessoais</h2>
            <div class="form-grid">
                <div class="campo">
                    <label for="nome">Nome completo</label>
                    <input type="text" id="nome" name="nome" required minlength="3" maxlength="120"
                           value="<?= e($dados['nome']) ?>">
                </div>
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required maxlength="150"
                           value="<?= e($dados['email']) ?>">
                </div>
            </div>
            <div class="form-grid">
                <div class="campo">
                    <label for="cpf">CPF</label>
                    <input type="text" id="cpf" name="cpf" required inputmode="numeric" maxlength="14"
                           placeholder="000.000.000-00" value="<?= e($dados['cpf']) ?>">
                </div>
                <div class="campo">
                    <label for="telefone">Telefone (com DDD)</label>
                    <input type="tel" id="telefone" name="telefone" required maxlength="15"
                           placeholder="(61) 99999-9999" value="<?= e($dados['telefone']) ?>">
                </div>
            </div>

            <h2 class="form-secao">Endereço de entrega</h2>
            <div class="form-grid">
                <div class="campo">
                    <label for="cep">CEP</label>
                    <input type="text" id="cep" name="cep" required inputmode="numeric" maxlength="9"
                           placeholder="00000-000" value="<?= e($dados['cep']) ?>">
                </div>
                <div class="campo">
                    <label for="uf">UF</label>
                    <input type="text" id="uf" name="uf" required maxlength="2"
                           placeholder="DF" value="<?= e($dados['uf']) ?>">
                </div>
            </div>
            <div class="campo">
                <label for="logradouro">Logradouro</label>
                <input type="text" id="logradouro" name="logradouro" required maxlength="150"
                       value="<?= e($dados['logradouro']) ?>">
            </div>
            <div class="form-grid">
                <div class="campo">
                    <label for="numero">Número</label>
                    <input type="text" id="numero" name="numero" required maxlength="10"
                           value="<?= e($dados['numero']) ?>">
                </div>
                <div class="campo">
                    <label for="complemento">Complemento (opcional)</label>
                    <input type="text" id="complemento" name="complemento" maxlength="80"
                           value="<?= e($dados['complemento']) ?>">
                </div>
            </div>
            <div class="form-grid">
                <div class="campo">
                    <label for="bairro">Bairro</label>
                    <input type="text" id="bairro" name="bairro" required maxlength="80"
                           value="<?= e($dados['bairro']) ?>">
                </div>
                <div class="campo">
                    <label for="cidade">Cidade</label>
                    <input type="text" id="cidade" name="cidade" required maxlength="80"
                           value="<?= e($dados['cidade']) ?>">
                </div>
            </div>

            <div class="form-acoes">
                <button type="submit" class="btn btn-primario">Salvar alterações</button>
                <a class="btn btn-contorno" href="<?= url('admin/clientes/listar.php') ?>">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>