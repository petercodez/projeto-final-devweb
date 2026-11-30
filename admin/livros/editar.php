<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/livros.php';
require_once __DIR__ . '/../../includes/upload.php';

exigir_admin();

$titulo_pagina = 'Editar livro';
$pagina_atual  = 'admin';
$admin_atual   = 'livros';
$css_extra     = ['assets/css/admin.css'];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    definir_flash('erro', 'Livro inválido.');
    redirecionar('admin/livros/listar.php');
}

$pdo  = conectar();
$stmt = $pdo->prepare('SELECT * FROM livros WHERE id = ?');
$stmt->execute([$id]);
$livro = $stmt->fetch();

if (!$livro) {
    definir_flash('erro', 'Livro não encontrado.');
    redirecionar('admin/livros/listar.php');
}

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
$capa_atual = $livro['capa'];

$dados = [
    'categoria_id'   => (string) $livro['categoria_id'],
    'titulo'         => $livro['titulo'],
    'autor'          => $livro['autor'],
    'editora'        => (string) $livro['editora'],
    'isbn'           => (string) $livro['isbn'],
    'ano_publicacao' => (string) $livro['ano_publicacao'],
    'descricao'      => (string) $livro['descricao'],
    'preco'          => (string) $livro['preco'],
    'estoque'        => (string) $livro['estoque'],
    'ativo'          => (int) $livro['ativo'],
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = ler_dados_livro($_POST);

    if (!validar_csrf()) {
        $erros[] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    $erros = array_merge($erros, validar_dados_livro($dados, $pdo, $id));

    if (empty($erros)) {
        $nova_capa = null;
        try {
            $nova_capa = salvar_capa($_FILES['capa'] ?? []);

            if ($nova_capa !== null) {
                $capa_final = $nova_capa;
            } elseif (isset($_POST['remover_capa'])) {
                $capa_final = null;
            } else {
                $capa_final = $capa_atual;
            }

            $stmt = $pdo->prepare(
                'UPDATE livros
                    SET categoria_id = ?, titulo = ?, autor = ?, editora = ?, isbn = ?, ano_publicacao = ?,
                        descricao = ?, preco = ?, estoque = ?, capa = ?, ativo = ?
                  WHERE id = ?'
            );
            $stmt->execute([...parametros_livro($dados, $capa_final), $id]);

            if ($capa_final !== $capa_atual) {
                remover_capa($capa_atual);
            }

            definir_flash('sucesso', 'Livro atualizado com sucesso.');
            redirecionar('admin/livros/listar.php');
        } catch (PDOException $e) {
            remover_capa($nova_capa);
            error_log('Erro ao editar livro: ' . $e->getMessage());
            $erros[] = ($e->getCode() === '23000')
                ? 'Já existe outro livro com esse ISBN.'
                : 'Não foi possível atualizar o livro. Tente novamente.';
        } catch (RuntimeException $e) {
            $erros[] = $e->getMessage();
        }
    }
}

$acao         = url('admin/livros/editar.php?id=' . (int) $id);
$rotulo_botao = 'Salvar alterações';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Editar livro</h1>
    </div>

    <div class="card form-admin form-admin--larga">
        <?php if (!empty($erros)): ?>
            <div class="alerta alerta-erro">
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/../../includes/form_livro.php'; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>