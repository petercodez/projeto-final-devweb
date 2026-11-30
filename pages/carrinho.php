<?php
require_once __DIR__ . '/../includes/auth.php';

$pagina_atual  = 'carrinho';
$titulo_pagina = 'Carrinho';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1>Meu carrinho</h1>
    <noscript><p>Ative o JavaScript para usar o carrinho.</p></noscript>
    <p id="carrinho-aviso" class="aviso-carrinho" role="status" aria-live="polite"></p>

    <div id="carrinho" data-url-livro="<?= e(url('pages/livro.php')) ?>">

        <div id="carrinho-vazio" class="carrinho__vazio" hidden>
            <p>Seu carrinho está vazio.</p>
            <a class="btn btn-primario" href="<?= url('pages/catalogo.php') ?>">Ver catálogo</a>
        </div>

        <form id="form-carrinho" method="post" action="<?= url('pages/checkout.php') ?>" hidden>
            <?= campo_csrf() ?>
            <input type="hidden" name="itens" id="itens-json">

            <div class="carrinho__layout">
                <div class="tabela-carrinho-wrap">
                    <table class="tabela-carrinho">
                        <thead>
                            <tr>
                                <th scope="col">Livro</th>
                                <th scope="col">Preço</th>
                                <th scope="col">Quantidade</th>
                                <th scope="col">Subtotal</th>
                                <th scope="col">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="carrinho-corpo"></tbody>
                    </table>
                </div>

                <aside class="resumo">
                    <h2>Resumo do pedido</h2>

                    <div class="resumo__linha">
                        <label for="resumo-subtotal">Subtotal</label>
                        <output id="resumo-subtotal">R$ 0,00</output>
                    </div>
                    <div class="resumo__linha">
                        <label for="resumo-desconto">Desconto</label>
                        <output id="resumo-desconto">R$ 0,00</output>
                    </div>
                    <div class="resumo__linha">
                        <label for="resumo-frete">Frete</label>
                        <output id="resumo-frete">R$ 0,00</output>
                    </div>
                    <div class="resumo__linha resumo__linha--total">
                        <label for="resumo-total">Total</label>
                        <output id="resumo-total">R$ 0,00</output>
                    </div>

                    <div class="resumo__parcelas">
                        <label for="parcelas">Parcelamento</label>
                        <select id="parcelas"></select>
                    </div>
                    <div class="resumo__linha">
                        <label for="valor-parcela">Valor da parcela</label>
                        <output id="valor-parcela">—</output>
                    </div>

                    <button type="submit" class="btn btn-destaque btn-bloco">Finalizar compra</button>
                    <button type="button" id="btn-limpar" class="btn btn-primario btn-bloco">Esvaziar carrinho</button>

                    <p class="resumo__regras">
                        10% de desconto a partir de R$ 150,00. Frete de R$ 15,00, grátis a partir de R$ 100,00.
                        Até 6x sem juros (parcela mínima de R$ 20,00).
                    </p>
                </aside>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>