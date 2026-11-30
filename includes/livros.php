<?php

require_once __DIR__ . '/funcoes.php';

function ou_nulo(string $valor): ?string
{
    return $valor === '' ? null : $valor;
}

function ler_dados_livro(array $origem): array
{
    return [
        'categoria_id'   => trim((string) ($origem['categoria_id'] ?? '')),
        'titulo'         => trim((string) ($origem['titulo'] ?? '')),
        'autor'          => trim((string) ($origem['autor'] ?? '')),
        'editora'        => trim((string) ($origem['editora'] ?? '')),
        'isbn'           => strtoupper(str_replace(['-', ' '], '', trim((string) ($origem['isbn'] ?? '')))),
        'ano_publicacao' => trim((string) ($origem['ano_publicacao'] ?? '')),
        'descricao'      => trim((string) ($origem['descricao'] ?? '')),
        'preco'          => str_replace(',', '.', trim((string) ($origem['preco'] ?? ''))),
        'estoque'        => trim((string) ($origem['estoque'] ?? '')),
        'ativo'          => isset($origem['ativo']) ? 1 : 0,
    ];
}

function validar_dados_livro(array $d, PDO $pdo, ?int $ignorar_id = null): array
{
    $erros = [];

    $stmt = $pdo->prepare('SELECT 1 FROM categorias WHERE id = ?');
    $stmt->execute([(int) $d['categoria_id']]);
    if (!$stmt->fetch()) {
        $erros[] = 'Selecione uma categoria válida.';
    }

    if (mb_strlen($d['titulo']) < 2 || mb_strlen($d['titulo']) > 200) {
        $erros[] = 'O título deve ter entre 2 e 200 caracteres.';
    }
    if (mb_strlen($d['autor']) < 2 || mb_strlen($d['autor']) > 150) {
        $erros[] = 'O autor deve ter entre 2 e 150 caracteres.';
    }
    if (mb_strlen($d['editora']) > 100) {
        $erros[] = 'A editora pode ter no máximo 100 caracteres.';
    }
    if ($d['isbn'] !== '' && !preg_match('/^(\d{13}|\d{9}[\dX])$/', $d['isbn'])) {
        $erros[] = 'ISBN inválido: informe 10 ou 13 caracteres (hífens são ignorados).';
    }
    if ($d['ano_publicacao'] !== '') {
        $ano = filter_var($d['ano_publicacao'], FILTER_VALIDATE_INT);
        if ($ano === false || $ano < 1000 || $ano > (int) date('Y') + 1) {
            $erros[] = 'Informe um ano de publicação válido.';
        }
    }
    if (mb_strlen($d['descricao']) > 2000) {
        $erros[] = 'A descrição pode ter no máximo 2000 caracteres.';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $d['preco']) || (float) $d['preco'] <= 0) {
        $erros[] = 'Informe um preço válido, maior que zero (ex.: 49,90).';
    }
    if (!preg_match('/^\d{1,6}$/', $d['estoque'])) {
        $erros[] = 'O estoque deve ser um número inteiro maior ou igual a zero.';
    }

    if ($d['isbn'] !== '') {
        $sql    = 'SELECT 1 FROM livros WHERE isbn = ?' . ($ignorar_id ? ' AND id <> ?' : '');
        $params = $ignorar_id ? [$d['isbn'], $ignorar_id] : [$d['isbn']];
        $stmt   = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe um livro com esse ISBN.';
        }
    }

    return $erros;
}

function parametros_livro(array $d, ?string $capa): array
{
    return [
        (int) $d['categoria_id'],
        $d['titulo'],
        $d['autor'],
        ou_nulo($d['editora']),
        ou_nulo($d['isbn']),
        $d['ano_publicacao'] !== '' ? (int) $d['ano_publicacao'] : null,
        ou_nulo($d['descricao']),
        $d['preco'],
        (int) $d['estoque'],
        $capa,
        (int) $d['ativo'],
    ];
}