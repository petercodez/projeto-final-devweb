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

function somente_digitos(string $valor): string
{
    return preg_replace('/\D/', '', $valor);
}

function validar_cpf(string $cpf): bool
{
    $cpf = somente_digitos($cpf);

    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }

    return true;
}

function formatar_cpf(string $cpf): string
{
    $d = somente_digitos($cpf);

    return strlen($d) === 11
        ? substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9, 2)
        : $cpf;
}

function formatar_telefone(?string $telefone): string
{
    $d = somente_digitos((string) $telefone);

    if (strlen($d) === 11) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 5) . '-' . substr($d, 7);
    }
    if (strlen($d) === 10) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 4) . '-' . substr($d, 6);
    }
    return (string) $telefone;
}