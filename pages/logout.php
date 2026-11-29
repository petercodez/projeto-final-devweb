<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validar_csrf()) {
    fazer_logout();
    iniciar_sessao();
    definir_flash('sucesso', 'Você saiu da sua conta.');
}

redirecionar('pages/login.php');