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

window.Alertas = (function () {
  let area = null;

  function obterArea() {
    if (!area) {
      area = document.createElement('div');
      area.className = 'alertas-flutuantes';
      document.body.appendChild(area);
    }
    return area;
  }

  function mostrar(tipo, texto) {
    const alerta = document.createElement('div');
    alerta.className = 'alerta alerta-' + tipo + ' alerta-flutuante';
    alerta.setAttribute('role', tipo === 'erro' ? 'alert' : 'status');

    const mensagem = document.createElement('span');
    mensagem.textContent = texto;

    const fechar = document.createElement('button');
    fechar.type = 'button';
    fechar.className = 'alerta-fechar';
    fechar.setAttribute('aria-label', 'Fechar alerta');
    fechar.textContent = '×';

    const remover = () => alerta.remove();
    fechar.addEventListener('click', remover);

    alerta.append(mensagem, fechar);
    obterArea().appendChild(alerta);
    setTimeout(remover, 5000);
  }

  return {
    sucesso: (texto) => mostrar('sucesso', texto),
    erro: (texto) => mostrar('erro', texto),
    aviso: (texto) => mostrar('aviso', texto),
    info: (texto) => mostrar('info', texto),
  };
})();

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.alerta-sucesso:not(.alerta-flutuante)').forEach((alerta) => {
    setTimeout(() => {
      alerta.style.transition = 'opacity 0.4s';
      alerta.style.opacity = '0';
      setTimeout(() => alerta.remove(), 400);
    }, 6000);
  });
});