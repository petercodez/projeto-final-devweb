<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexao.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$titulo_pagina = 'Entrar';
$pagina_atual  = 'login';

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');

    if (!validar_csrf()) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } elseif ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        try {
            $stmt = conectar()->prepare('SELECT id, nome, senha_hash, perfil FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
                fazer_login($usuario);

                $destino = $_SESSION['url_destino'] ?? '';
                unset($_SESSION['url_destino']);
                if ($destino !== ''
                    && str_starts_with($destino, BASE_URL . '/')
                    && !str_starts_with($destino, '//')) {
                    header('Location: ' . $destino);
                    exit;
                }

                redirecionar($usuario['perfil'] === 'admin' ? 'admin/index.php' : 'index.php');
            }

            $erro = 'E-mail ou senha inválidos.';
        } catch (PDOException $e) {
            error_log('Erro no login: ' . $e->getMessage());
            $erro = 'Não foi possível entrar agora. Tente novamente.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth">
    <h1>Entrar</h1>

    <div class="card">
        <?php exibir_flash(); ?>

        <?php if ($erro !== ''): ?>
            <div class="alerta alerta-erro"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <?= campo_csrf() ?>

            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email"
                       value="<?= e($email) ?>">
            </div>
            <div class="campo">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primario btn-bloco">Entrar</button>
        </form>

        <p class="auth__rodape">Ainda não tem conta? <a href="<?= url('pages/cadastro.php') ?>">Cadastre-se</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>