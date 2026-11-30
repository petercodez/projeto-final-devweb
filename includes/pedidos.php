<?php

require_once __DIR__ . '/funcoes.php';

const FORMAS_PAGAMENTO = [
    'pix'    => 'Pix',
    'cartao' => 'Cartão de crédito',
    'boleto' => 'Boleto',
];

const STATUS_PEDIDO = [
    'pendente'  => 'Pendente',
    'pago'      => 'Pago',
    'enviado'   => 'Enviado',
    'entregue'  => 'Entregue',
    'cancelado' => 'Cancelado',
];

function rotulo_status(string $status): string
{
    return STATUS_PEDIDO[$status] ?? $status;
}

function formatar_data(string $data): string
{
    $ts = strtotime($data);
    return $ts ? date('d/m/Y H:i', $ts) : '';
}

function centavos($preco): int
{
    return (int) round(((float) $preco) * 100);
}

function decodificar_itens(string $json): array
{
    $dados = json_decode($json, true);
    if (!is_array($dados)) {
        return [];
    }

    $itens = [];
    foreach ($dados as $item) {
        if (!is_array($item)) {
            return [];
        }
        $id  = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $qtd = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $qtd === false || $id < 1 || $qtd < 1) {
            return [];
        }
        $itens[$id] = ($itens[$id] ?? 0) + $qtd;
    }

    ksort($itens);
    return $itens;
}

function calcular_totais(int $subtotal_centavos): array
{
    $desconto = $subtotal_centavos >= 15000 ? (int) round($subtotal_centavos * 0.10) : 0;
    $frete    = ($subtotal_centavos === 0 || $subtotal_centavos >= 10000) ? 0 : 1500;

    return [
        'subtotal' => $subtotal_centavos / 100,
        'desconto' => $desconto / 100,
        'frete'    => $frete / 100,
        'total'    => ($subtotal_centavos - $desconto + $frete) / 100,
    ];
}

function buscar_cliente_id(PDO $pdo, int $usuario_id): ?int
{
    $stmt = $pdo->prepare('SELECT id FROM clientes WHERE usuario_id = ?');
    $stmt->execute([$usuario_id]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

function carregar_livros(PDO $pdo, array $ids, bool $bloquear = false): array
{
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $sql    = "SELECT id, titulo, preco, estoque, ativo FROM livros WHERE id IN ($marcas) ORDER BY id"
            . ($bloquear ? ' FOR UPDATE' : '');

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($ids));

    $livros = [];
    foreach ($stmt->fetchAll() as $livro) {
        $livros[(int) $livro['id']] = $livro;
    }
    return $livros;
}

function validar_itens(array $itens, array $livros): array
{
    $erros = [];
    foreach ($itens as $id => $qtd) {
        $livro = $livros[$id] ?? null;

        if (!$livro || (int) $livro['ativo'] !== 1) {
            $erros[] = 'Um dos livros do carrinho não está mais disponível.';
            continue;
        }
        if ($qtd > (int) $livro['estoque']) {
            $erros[] = '"' . $livro['titulo'] . '": estoque insuficiente (disponível: '
                . (int) $livro['estoque'] . ', no carrinho: ' . $qtd . ').';
        }
    }
    return array_values(array_unique($erros));
}

function montar_resumo(array $itens, array $livros): array
{
    $linhas   = [];
    $subtotal = 0;

    foreach ($itens as $id => $qtd) {
        if (!isset($livros[$id])) {
            continue;
        }
        $preco     = centavos($livros[$id]['preco']);
        $subtotal += $preco * $qtd;
        $linhas[]  = [
            'id'         => $id,
            'titulo'     => $livros[$id]['titulo'],
            'preco'      => $preco / 100,
            'quantidade' => $qtd,
            'subtotal'   => ($preco * $qtd) / 100,
        ];
    }

    return ['linhas' => $linhas, 'totais' => calcular_totais($subtotal)];
}

function criar_pedido(PDO $pdo, int $cliente_id, array $itens, string $forma): array
{
    try {
        $pdo->beginTransaction();

        $livros = carregar_livros($pdo, array_keys($itens), true);
        $erros  = validar_itens($itens, $livros);
        if ($erros) {
            $pdo->rollBack();
            return ['ok' => false, 'erros' => $erros];
        }

        $resumo = montar_resumo($itens, $livros);
        $t      = $resumo['totais'];
        $dec    = fn (float $v): string => number_format($v, 2, '.', '');

        $stmt = $pdo->prepare(
            'INSERT INTO pedidos (cliente_id, status, subtotal, desconto, frete, total, forma_pagamento)
             VALUES (?, \'pendente\', ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$cliente_id, $dec($t['subtotal']), $dec($t['desconto']), $dec($t['frete']), $dec($t['total']), $forma]);
        $pedido_id = (int) $pdo->lastInsertId();

        $inserir = $pdo->prepare(
            'INSERT INTO itens_pedido (pedido_id, livro_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)'
        );
        $baixar = $pdo->prepare(
            'UPDATE livros SET estoque = estoque - ? WHERE id = ? AND estoque >= ?'
        );

        foreach ($resumo['linhas'] as $linha) {
            $inserir->execute([$pedido_id, $linha['id'], $linha['quantidade'], $dec($linha['preco'])]);
            $baixar->execute([$linha['quantidade'], $linha['id'], $linha['quantidade']]);
            if ($baixar->rowCount() !== 1) {
                throw new RuntimeException('Falha ao baixar o estoque do livro ' . $linha['id']);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'pedido_id' => $pedido_id];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erro ao criar pedido: ' . $e->getMessage());
        return ['ok' => false, 'erros' => ['Não foi possível registrar o pedido. Tente novamente.']];
    }
}

function atualizar_status_pedido(PDO $pdo, int $id, string $novo): array
{
    if (!isset(STATUS_PEDIDO[$novo])) {
        return ['ok' => false, 'mensagem' => 'Status inválido.'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT status FROM pedidos WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $atual = $stmt->fetchColumn();

        if ($atual === false) {
            $pdo->rollBack();
            return ['ok' => false, 'mensagem' => 'Pedido não encontrado.'];
        }
        if ($atual === 'cancelado') {
            $pdo->rollBack();
            return ['ok' => false, 'mensagem' => 'Pedidos cancelados não podem ser reabertos.'];
        }
        if ($atual === $novo) {
            $pdo->rollBack();
            return ['ok' => false, 'mensagem' => 'O pedido já está com este status.'];
        }

        if ($novo === 'cancelado') {
            $stmt = $pdo->prepare(
                'UPDATE livros l
                   JOIN itens_pedido i ON i.livro_id = l.id
                    SET l.estoque = l.estoque + i.quantidade
                  WHERE i.pedido_id = ?'
            );
            $stmt->execute([$id]);
        }

        $stmt = $pdo->prepare('UPDATE pedidos SET status = ? WHERE id = ?');
        $stmt->execute([$novo, $id]);

        $pdo->commit();
        return ['ok' => true, 'mensagem' => 'Pedido #' . $id . ' atualizado para ' . rotulo_status($novo) . '.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erro ao atualizar status do pedido: ' . $e->getMessage());
        return ['ok' => false, 'mensagem' => 'Não foi possível atualizar o pedido.'];
    }
}