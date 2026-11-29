<?php

require_once __DIR__ . '/funcoes.php';

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('livraria_sessao');
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

iniciar_sessao();

function usuario_logado(): bool
{
    return !empty($_SESSION['usuario_id']);
}

function usuario_eh_admin(): bool
{
    return usuario_logado() && ($_SESSION['perfil'] ?? '') === 'admin';
}

function fazer_login(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id']   = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['perfil']       = $usuario['perfil'];
}

function fazer_logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

function redirecionar(string $caminho): void
{
    header('Location: ' . url($caminho));
    exit;
}

function exigir_login(): void
{
    if (!usuario_logado()) {
        $_SESSION['url_destino'] = $_SERVER['REQUEST_URI'] ?? '';
        definir_flash('aviso', 'Faça login para continuar.');
        redirecionar('pages/login.php');
    }
}

function exigir_admin(): void
{
    exigir_login();

    if (!usuario_eh_admin()) {
        http_response_code(403);
        exit('Acesso negado.');
    }
}

function definir_flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function exibir_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    echo '<div class="alerta alerta-' . e($flash['tipo']) . '">' . e($flash['mensagem']) . '</div>';
}

function token_csrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(token_csrf()) . '">';
}

function validar_csrf(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';

    return !empty($_SESSION['csrf_token'])
        && is_string($enviado)
        && hash_equals($_SESSION['csrf_token'], $enviado);
}