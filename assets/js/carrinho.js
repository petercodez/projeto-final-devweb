'use strict';

const CHAVE_CARRINHO = 'livraria_carrinho';

function formatarPreco(valor) {
  return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function arredondar(valor) {
  return Math.round(valor * 100) / 100;
}

const Carrinho = {
  itens: [],

  carregar() {
    try {
      const dados = JSON.parse(localStorage.getItem(CHAVE_CARRINHO) || '[]');
      this.itens = Array.isArray(dados) ? dados.filter(this.itemValido) : [];
    } catch (erro) {
      this.itens = [];
    }
  },

  itemValido(item) {
    return Boolean(item)
      && Number.isInteger(item.id) && item.id > 0
      && typeof item.titulo === 'string'
      && Number.isFinite(item.preco) && item.preco >= 0
      && Number.isInteger(item.estoque)
      && Number.isInteger(item.quantidade) && item.quantidade > 0;
  },

  salvar() {
    try {
      localStorage.setItem(CHAVE_CARRINHO, JSON.stringify(this.itens));
    } catch (erro) {
      
    }
    document.dispatchEvent(new CustomEvent('carrinho:alterado'));
  },

  buscar(id) {
    return this.itens.find((item) => item.id === id);
  },

  adicionar(livro, quantidade) {
    const qtd = Number.parseInt(quantidade, 10);

    if (!Number.isInteger(livro.id) || livro.id <= 0 || !Number.isFinite(livro.preco)) {
      return { ok: false, mensagem: 'Livro inválido.' };
    }
    if (!Number.isInteger(qtd) || qtd < 1) {
      return { ok: false, mensagem: 'Informe uma quantidade válida.' };
    }
    if (livro.estoque < 1) {
      return { ok: false, mensagem: 'Livro esgotado.' };
    }

    const existente = this.buscar(livro.id);
    const atual = existente ? existente.quantidade : 0;

    if (atual + qtd > livro.estoque) {
      return {
        ok: false,
        mensagem: 'Estoque insuficiente: restam ' + livro.estoque
          + ' unidade(s) e você já tem ' + atual + ' no carrinho.',
      };
    }

    if (existente) {
      existente.quantidade = atual + qtd;
      existente.estoque = livro.estoque;
      existente.preco = livro.preco;
    } else {
      this.itens.push({
        id: livro.id,
        titulo: livro.titulo,
        preco: livro.preco,
        estoque: livro.estoque,
        quantidade: qtd,
      });
    }

    this.salvar();
    return { ok: true, mensagem: '"' + livro.titulo + '" adicionado ao carrinho.' };
  },

  alterarQuantidade(id, quantidade) {
    const item = this.buscar(id);
    if (!item) {
      return 0;
    }

    const qtd = Number.parseInt(quantidade, 10);
    item.quantidade = (!Number.isInteger(qtd) || qtd < 1) ? 1 : Math.min(qtd, item.estoque);

    this.salvar();
    return item.quantidade;
  },

  remover(id) {
    this.itens = this.itens.filter((item) => item.id !== id);
    this.salvar();
  },

  limpar() {
    this.itens = [];
    this.salvar();
  },

  totalItens() {
    return this.itens.reduce((soma, item) => soma + item.quantidade, 0);
  },
};

const REGRAS_CARRINHO = {
  descontoMinimo: 150,
  descontoPercentual: 0.10,
  freteFixo: 15,
  freteGratisAPartirDe: 100,
  maxParcelas: 6,
  parcelaMinima: 20,
};

Carrinho.calcularSubtotal = function () {
  return arredondar(
    this.itens.reduce((soma, item) => soma + item.preco * item.quantidade, 0)
  );
};

Carrinho.calcularDesconto = function (subtotal) {
  if (subtotal >= REGRAS_CARRINHO.descontoMinimo) {
    return arredondar(subtotal * REGRAS_CARRINHO.descontoPercentual);
  }
  return 0;
};

Carrinho.calcularFrete = function (subtotal) {
  if (subtotal === 0 || subtotal >= REGRAS_CARRINHO.freteGratisAPartirDe) {
    return 0;
  }
  return REGRAS_CARRINHO.freteFixo;
};

Carrinho.calcularTotais = function () {
  const subtotal = this.calcularSubtotal();
  const desconto = this.calcularDesconto(subtotal);
  const frete = this.calcularFrete(subtotal);
  const total = arredondar(subtotal - desconto + frete);
  return { subtotal, desconto, frete, total };
};

Carrinho.calcularParcelas = function (total) {
  if (total <= 0) {
    return [];
  }
  const maximo = Math.max(
    1,
    Math.min(REGRAS_CARRINHO.maxParcelas, Math.floor(total / REGRAS_CARRINHO.parcelaMinima))
  );
  const parcelas = [];
  for (let n = 1; n <= maximo; n++) {
    parcelas.push({ numero: n, valor: arredondar(total / n) });
  }
  return parcelas;
};

function criarElemento(tag, texto, classe) {
  const elemento = document.createElement(tag);
  if (texto !== undefined) {
    elemento.textContent = texto;
  }
  if (classe) {
    elemento.className = classe;
  }
  return elemento;
}

function atualizarValorParcela() {
  const saida = document.getElementById('valor-parcela');
  const select = document.getElementById('parcelas');
  const numero = Number.parseInt(select.value, 10);
  const { total } = Carrinho.calcularTotais();

  saida.value = numero ? numero + 'x de ' + formatarPreco(arredondar(total / numero)) : '—';
}

function atualizarResumo() {
  const t = Carrinho.calcularTotais();

  document.getElementById('resumo-subtotal').value = formatarPreco(t.subtotal);
  document.getElementById('resumo-desconto').value =
    t.desconto > 0 ? '- ' + formatarPreco(t.desconto) : formatarPreco(0);
  document.getElementById('resumo-frete').value =
    t.frete === 0 ? 'Grátis' : formatarPreco(t.frete);
  document.getElementById('resumo-total').value = formatarPreco(t.total);

  const select = document.getElementById('parcelas');
  const anterior = Number.parseInt(select.value, 10);
  const opcoes = Carrinho.calcularParcelas(t.total);

  select.replaceChildren();
  opcoes.forEach((parcela) => {
    const opcao = criarElemento(
      'option',
      parcela.numero + 'x de ' + formatarPreco(parcela.valor) + ' sem juros'
    );
    opcao.value = String(parcela.numero);
    select.appendChild(opcao);
  });

  if (anterior >= 1 && anterior <= opcoes.length) {
    select.value = String(anterior);
  }
  atualizarValorParcela();
}

function renderizarCarrinho() {
  const corpo = document.getElementById('carrinho-corpo');
  if (!corpo) {
    return;
  }

  const urlLivro = document.getElementById('carrinho').dataset.urlLivro;
  const temItens = Carrinho.itens.length > 0;

  document.getElementById('carrinho-vazio').hidden = temItens;
  document.getElementById('form-carrinho').hidden = !temItens;

  corpo.replaceChildren();

  Carrinho.itens.forEach((item) => {
    const linha = document.createElement('tr');
    linha.dataset.id = item.id;

    const tdLivro = document.createElement('td');
    const link = criarElemento('a', item.titulo);
    link.href = urlLivro + '?id=' + item.id;
    tdLivro.appendChild(link);

    const tdPreco = criarElemento('td', formatarPreco(item.preco));

    const tdQtd = document.createElement('td');
    const campo = document.createElement('input');
    campo.type = 'number';
    campo.className = 'qtd-input';
    campo.min = 1;
    campo.max = item.estoque;
    campo.value = item.quantidade;
    campo.setAttribute('aria-label', 'Quantidade de ' + item.titulo);
    tdQtd.appendChild(campo);

    const tdSubtotal = criarElemento('td', formatarPreco(item.preco * item.quantidade));

    const tdAcao = document.createElement('td');
    const botao = criarElemento('button', 'Remover', 'btn-remover');
    botao.type = 'button';
    botao.dataset.acao = 'remover';
    botao.setAttribute('aria-label', 'Remover ' + item.titulo);
    tdAcao.appendChild(botao);

    linha.append(tdLivro, tdPreco, tdQtd, tdSubtotal, tdAcao);
    corpo.appendChild(linha);
  });

  atualizarResumo();
}

function atualizarContador() {
  const total = Carrinho.totalItens();
  document.querySelectorAll('[data-carrinho-contador]').forEach((elemento) => {
    elemento.textContent = total;
    elemento.hidden = total === 0;
  });
}

function iniciarBotaoAdicionar() {
  const botao = document.getElementById('btn-adicionar');
  if (!botao) {
    return;
  }

  const bloco = botao.closest('.comprar');
  const campoQtd = document.getElementById('quantidade');
  const aviso = criarElemento('p', '', 'aviso-carrinho');
  aviso.setAttribute('role', 'status');
  bloco.after(aviso);

  botao.addEventListener('click', () => {
    const livro = {
      id: Number.parseInt(bloco.dataset.livroId, 10),
      titulo: bloco.dataset.livroTitulo,
      preco: Number.parseFloat(bloco.dataset.livroPreco),
      estoque: Number.parseInt(bloco.dataset.livroEstoque, 10),
    };

    const resultado = Carrinho.adicionar(livro, campoQtd.value);

    aviso.textContent = resultado.mensagem + ' ';
    aviso.classList.toggle('aviso-carrinho--erro', !resultado.ok);

    if (resultado.ok) {
      const ver = criarElemento('a', 'Ver carrinho');
      ver.href = 'carrinho.php';
      aviso.appendChild(ver);
    }
  });
}

function iniciarPaginaCarrinho() {
  const corpo = document.getElementById('carrinho-corpo');
  if (!corpo) {
    return;
  }

  const aviso = document.getElementById('carrinho-aviso');

  corpo.addEventListener('change', (evento) => {
    if (!evento.target.classList.contains('qtd-input')) {
      return;
    }
    const id = Number.parseInt(evento.target.closest('tr').dataset.id, 10);
    const pedida = Number.parseInt(evento.target.value, 10);
    const final = Carrinho.alterarQuantidade(id, pedida);

    aviso.textContent = pedida !== final
      ? 'Quantidade ajustada para ' + final + ' (limite do estoque).'
      : '';
  });

  corpo.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-acao="remover"]');
    if (!botao) {
      return;
    }
    aviso.textContent = '';
    Carrinho.remover(Number.parseInt(botao.closest('tr').dataset.id, 10));
  });

  document.getElementById('btn-limpar').addEventListener('click', () => {
    if (window.confirm('Remover todos os itens do carrinho?')) {
      aviso.textContent = '';
      Carrinho.limpar();
    }
  });

  document.getElementById('parcelas').addEventListener('change', atualizarValorParcela);

  document.getElementById('form-carrinho').addEventListener('submit', (evento) => {
    if (Carrinho.itens.length === 0) {
      evento.preventDefault();
      return;
    }
    const resumo = Carrinho.itens.map((item) => ({ id: item.id, quantidade: item.quantidade }));
    document.getElementById('itens-json').value = JSON.stringify(resumo);
  });

  renderizarCarrinho();
}

document.addEventListener('carrinho:alterado', () => {
  atualizarContador();
  renderizarCarrinho();
});

document.addEventListener('DOMContentLoaded', () => {
  atualizarContador();
  iniciarBotaoAdicionar();
  iniciarPaginaCarrinho();
});

Carrinho.carregar();