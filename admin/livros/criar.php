<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/livros.php';
require_once __DIR__ . '/../../includes/upload.php';

exigir_admin();

$titulo_pagina = 'Novo livro';
$pagina_atual  = 'admin';
$admin_atual   = 'livros';
$css_extra     = ['assets/css/admin.css'];

$pdo        = conectar();
$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();

$dados = [
    'categoria_id' => '', 'titulo' => '', 'autor' => '', 'editora' => '', 'isbn' => '',
    'ano_publicacao' => '', 'descricao' => '', 'preco' => '', 'estoque' => '0', 'ativo' => 1,
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = ler_dados_livro($_POST);

    if (!validar_csrf()) {
        $erros[] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    $erros = array_merge($erros, validar_dados_livro($dados, $pdo));

    if (empty($erros)) {
        $capa = null;
        try {
            $capa = salvar_capa($_FILES['capa'] ?? []);

            $stmt = $pdo->prepare(
                'INSERT INTO livros (categoria_id, titulo, autor, editora, isbn, ano_publicacao,
                                     descricao, preco, estoque, capa, ativo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(parametros_livro($dados, $capa));

            definir_flash('sucesso', 'Livro cadastrado com sucesso.');
            redirecionar('admin/livros/listar.php');
        } catch (PDOException $e) {
            remover_capa($capa);
            error_log('Erro ao criar livro: ' . $e->getMessage());
            $erros[] = ($e->getCode() === '23000')
                ? 'Já existe um livro com esse ISBN.'
                : 'Não foi possível salvar o livro. Tente novamente.';
        } catch (RuntimeException $e) {
            $erros[] = $e->getMessage();
        }
    }
}

$acao         = url('admin/livros/criar.php');
$rotulo_botao = 'Salvar livro';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <?php require __DIR__ . '/../../includes/admin_menu.php'; ?>

    <div class="admin-topo">
        <h1>Novo livro</h1>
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