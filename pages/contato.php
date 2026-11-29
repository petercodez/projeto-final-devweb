<?php
require_once __DIR__ . '/../includes/funcoes.php';

$titulo_pagina = 'Contato';
$pagina_atual  = 'contato';

$assuntos = ['Dúvida', 'Sugestão', 'Pedido', 'Outro'];
$vazio    = ['nome' => '', 'email' => '', 'assunto' => '', 'mensagem' => ''];
$dados    = $vazio;
$erros    = [];
$enviado  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados['nome']     = trim($_POST['nome'] ?? '');
    $dados['email']    = trim($_POST['email'] ?? '');
    $dados['assunto']  = $_POST['assunto'] ?? '';
    $dados['mensagem'] = trim($_POST['mensagem'] ?? '');

    if (mb_strlen($dados['nome']) < 3) {
        $erros[] = 'Informe seu nome (mínimo de 3 caracteres).';
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }
    if (!in_array($dados['assunto'], $assuntos, true)) {
        $erros[] = 'Selecione um assunto.';
    }
    if (mb_strlen($dados['mensagem']) < 10) {
        $erros[] = 'A mensagem deve ter pelo menos 10 caracteres.';
    }

    if (empty($erros)) {
        $enviado = true;
        $dados   = $vazio;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Fale conosco</h1>
    <p>Tem alguma dúvida ou sugestão? Preencha o formulário e entraremos em contato.</p>

    <div class="contato">
        <div class="card">
            <?php if ($enviado): ?>
                <div class="alerta alerta-sucesso">Mensagem enviada com sucesso! Obrigado pelo contato.</div>
            <?php endif; ?>

            <?php if (!empty($erros)): ?>
                <div class="alerta alerta-erro">
                    <ul>
                        <?php foreach ($erros as $erro): ?>
                            <li><?= e($erro) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="campo">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" required minlength="3"
                           value="<?= e($dados['nome']) ?>">
                </div>

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required
                           value="<?= e($dados['email']) ?>">
                </div>

                <div class="campo">
                    <label for="assunto">Assunto</label>
                    <select id="assunto" name="assunto" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($assuntos as $assunto): ?>
                            <option value="<?= e($assunto) ?>"
                                <?= $dados['assunto'] === $assunto ? 'selected' : '' ?>>
                                <?= e($assunto) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="mensagem">Mensagem</label>
                    <textarea id="mensagem" name="mensagem" rows="6" required minlength="10"><?= e($dados['mensagem']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primario">Enviar mensagem</button>
            </form>
        </div>

        <aside class="card contato__info">
            <h2>Outros canais</h2>
            <ul>
                <li><strong>E-mail:</strong> contato@livraria.example</li>
                <li><strong>Telefone:</strong> (61) 0000-0000</li>
                <li><strong>Atendimento:</strong> segunda a sexta, das 9h às 18h</li>
            </ul>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>