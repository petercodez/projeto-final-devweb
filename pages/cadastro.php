<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$titulo_pagina = 'Criar conta';
$pagina_atual  = 'cadastro';

$campos = ['nome', 'email', 'cpf', 'telefone', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];
$dados  = array_fill_keys($campos, '');
$erros  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $campo) {
        $dados[$campo] = trim((string) ($_POST[$campo] ?? ''));
    }
    $senha     = (string) ($_POST['senha'] ?? '');
    $confirmar = (string) ($_POST['confirmar_senha'] ?? '');

    $dados['email'] = strtolower($dados['email']);
    $dados['uf']    = strtoupper($dados['uf']);
    $cpf            = somente_digitos($dados['cpf']);
    $telefone       = somente_digitos($dados['telefone']);
    $cep            = somente_digitos($dados['cep']);

    if (!validar_csrf()) {
        $erros[] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    if (mb_strlen($dados['nome']) < 3 || mb_strlen($dados['nome']) > 120) {
        $erros[] = 'Informe seu nome completo (3 a 120 caracteres).';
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

    if (strlen($senha) < 8 || !preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
        $erros[] = 'A senha deve ter pelo menos 8 caracteres, com letras e números.';
    }
    if ($senha !== $confirmar) {
        $erros[] = 'A confirmação de senha não confere.';
    }

    if (empty($erros)) {
        $pdo = null;
        try {
            $pdo = conectar();

            $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = ?');
            $stmt->execute([$dados['email']]);
            if ($stmt->fetch()) {
                $erros[] = 'Este e-mail já está cadastrado.';
            }

            $stmt = $pdo->prepare('SELECT 1 FROM clientes WHERE cpf = ?');
            $stmt->execute([$cpf]);
            if ($stmt->fetch()) {
                $erros[] = 'Este CPF já está cadastrado.';
            }

            if (empty($erros)) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'cliente')"
                );
                $stmt->execute([$dados['nome'], $dados['email'], password_hash($senha, PASSWORD_DEFAULT)]);
                $usuarioId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    'INSERT INTO clientes (usuario_id, cpf, telefone, cep, logradouro, numero, complemento, bairro, cidade, uf)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $usuarioId, $cpf, $telefone, $cep,
                    $dados['logradouro'], $dados['numero'],
                    $dados['complemento'] !== '' ? $dados['complemento'] : null,
                    $dados['bairro'], $dados['cidade'], $dados['uf'],
                ]);

                $pdo->commit();

                definir_flash('sucesso', 'Cadastro realizado com sucesso! Faça login para continuar.');
                redirecionar('pages/login.php');
            }
        } catch (PDOException $e) {
            if ($pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro no cadastro: ' . $e->getMessage());
            $erros[] = ($e->getCode() === '23000')
                ? 'E-mail ou CPF já cadastrado.'
                : 'Não foi possível concluir o cadastro. Tente novamente.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth auth--larga">
    <h1>Criar conta</h1>

    <div class="card">
        <?php if (!empty($erros)): ?>
            <div class="alerta alerta-erro">
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <?= campo_csrf() ?>

            <h2 class="form-secao">Dados pessoais</h2>
            <div class="campo">
                <label for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" required minlength="3" maxlength="120"
                       autocomplete="name" value="<?= e($dados['nome']) ?>">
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
                           autocomplete="tel" placeholder="(61) 99999-9999" value="<?= e($dados['telefone']) ?>">
                </div>
            </div>

            <h2 class="form-secao">Endereço de entrega</h2>
            <div class="form-grid">
                <div class="campo">
                    <label for="cep">CEP</label>
                    <input type="text" id="cep" name="cep" required inputmode="numeric" maxlength="9"
                           autocomplete="postal-code" placeholder="00000-000" value="<?= e($dados['cep']) ?>">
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
                       autocomplete="address-line1" value="<?= e($dados['logradouro']) ?>">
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

            <h2 class="form-secao">Dados de acesso</h2>
            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required maxlength="150"
                       autocomplete="email" value="<?= e($dados['email']) ?>">
            </div>
            <div class="form-grid">
                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" required minlength="8"
                           autocomplete="new-password">
                    <small class="dica">Mínimo de 8 caracteres, com letras e números.</small>
                </div>
                <div class="campo">
                    <label for="confirmar_senha">Confirmar senha</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" required minlength="8"
                           autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn btn-primario btn-bloco">Criar conta</button>
        </form>

        <p class="auth__rodape">Já tem conta? <a href="<?= url('pages/login.php') ?>">Entrar</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>