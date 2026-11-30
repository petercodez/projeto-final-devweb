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

Carrinho.carregar();