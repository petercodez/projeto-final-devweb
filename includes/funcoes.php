<?php

if (!defined('BASE_URL')) {
    $raiz    = str_replace('\\', '/', dirname(__DIR__));
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $base    = ($docRoot !== '' && stripos($raiz, $docRoot) === 0)
        ? substr($raiz, strlen($docRoot))
        : '';
    define('BASE_URL', $base);
}

function url(string $caminho = ''): string
{
    return BASE_URL . '/' . ltrim($caminho, '/');
}

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function formatar_preco(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function classe_ativa(string $pagina, string $atual): string
{
    return $pagina === $atual ? 'ativo' : '';
}