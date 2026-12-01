<?php
require_once __DIR__ . '/auth.php';

$titulo_pagina = $titulo_pagina ?? '';
$pagina_atual  = $pagina_atual ?? '';

$titulo_completo = $titulo_pagina !== ''
    ? $titulo_pagina . ' | Mentat Bookstore'
    : 'Mentat Bookstore';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo_completo) ?></title>
    <meta name="theme-color" content="#0b0c0e">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="<?= url('assets/css/reset.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <?php foreach (($css_extra ?? []) as $css): ?>
    <link rel="stylesheet" href="<?= e(url($css)) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= url('assets/css/responsivo.css') ?>">
</head>
<body>

<header class="cabecalho">
    <div class="container cabecalho__conteudo">
        <a href="<?= url('index.php') ?>" class="logo">Mentat<span> Bookstore</span></a>

        <button class="menu-toggle" type="button"
                aria-label="Abrir menu" aria-expanded="false" aria-controls="menu-principal">☰</button>

        <nav id="menu-principal" class="menu" aria-label="Menu principal">
            <ul>
                <li><a href="<?= url('index.php') ?>" class="<?= classe_ativa('inicio', $pagina_atual) ?>">Início</a></li>
                <li><a href="<?= url('pages/catalogo.php') ?>" class="<?= classe_ativa('catalogo', $pagina_atual) ?>">Catálogo</a></li>
                <li><a href="<?= url('pages/sobre.php') ?>" class="<?= classe_ativa('sobre', $pagina_atual) ?>">Sobre</a></li>
                <li><a href="<?= url('pages/contato.php') ?>" class="<?= classe_ativa('contato', $pagina_atual) ?>">Contato</a></li>
                <li><a href="<?= url('pages/carrinho.php') ?>" class="<?= classe_ativa('carrinho', $pagina_atual) ?>">Carrinho <span class="carrinho-contador" data-carrinho-contador hidden>0</span></a></li>
                <?php if (usuario_logado()): ?>
                    <?php if (usuario_eh_admin()): ?>
                        <li><a href="<?= url('admin/index.php') ?>" class="<?= classe_ativa('admin', $pagina_atual) ?>">Painel</a></li>
                    <?php else: ?>
                        <li><a href="<?= url('pages/meus-pedidos.php') ?>" class="<?= classe_ativa('pedidos', $pagina_atual) ?>">Meus pedidos</a></li>
                    <?php endif; ?>
                    <li class="menu__usuario">Olá, <?= e(explode(' ', $_SESSION['usuario_nome'])[0]) ?></li>
                    <li>
                        <form method="post" action="<?= url('pages/logout.php') ?>" class="menu__form">
                            <?= campo_csrf() ?>
                            <button type="submit">Sair</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= url('pages/login.php') ?>" class="<?= classe_ativa('login', $pagina_atual) ?>">Entrar</a></li>
                    <li><a href="<?= url('pages/cadastro.php') ?>" class="menu__destaque">Criar conta</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="conteudo">