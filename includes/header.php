<?php
require_once __DIR__ . '/funcoes.php';

$titulo_pagina = $titulo_pagina ?? '';
$pagina_atual  = $pagina_atual ?? '';

$titulo_completo = $titulo_pagina !== ''
    ? $titulo_pagina . ' | Livraria Online'
    : 'Livraria Online';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo_completo) ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/reset.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/responsivo.css') ?>">
</head>
<body>

<header class="cabecalho">
    <div class="container cabecalho__conteudo">
        <a href="<?= url('index.php') ?>" class="logo">📚 Livraria<span>Online</span></a>

        <button class="menu-toggle" type="button"
                aria-label="Abrir menu" aria-expanded="false" aria-controls="menu-principal">☰</button>

        <nav id="menu-principal" class="menu" aria-label="Menu principal">
            <ul>
                <li><a href="<?= url('index.php') ?>" class="<?= classe_ativa('inicio', $pagina_atual) ?>">Início</a></li>
                <li><a href="<?= url('pages/catalogo.php') ?>" class="<?= classe_ativa('catalogo', $pagina_atual) ?>">Catálogo</a></li>
                <li><a href="<?= url('pages/sobre.php') ?>" class="<?= classe_ativa('sobre', $pagina_atual) ?>">Sobre</a></li>
                <li><a href="<?= url('pages/contato.php') ?>" class="<?= classe_ativa('contato', $pagina_atual) ?>">Contato</a></li>
                <li><a href="<?= url('pages/carrinho.php') ?>" class="<?= classe_ativa('carrinho', $pagina_atual) ?>">Carrinho</a></li>
                <li><a href="<?= url('pages/login.php') ?>" class="menu__destaque">Entrar</a></li>
            </ul>
        </nav>
    </div>
</header>

<main class="conteudo">