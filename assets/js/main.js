document.addEventListener('DOMContentLoaded', () => {
  const botao = document.querySelector('.menu-toggle');
  const menu = document.getElementById('menu-principal');

  if (!botao || !menu) return;

  botao.addEventListener('click', () => {
    const aberto = menu.classList.toggle('aberto');
    botao.setAttribute('aria-expanded', String(aberto));
    botao.setAttribute('aria-label', aberto ? 'Fechar menu' : 'Abrir menu');
  });
});

document.addEventListener('submit', (evento) => {
  const mensagem = evento.target.dataset.confirmar;

  if (mensagem && !window.confirm(mensagem)) {
    evento.preventDefault();
  }
});