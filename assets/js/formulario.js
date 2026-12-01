(function () {
  'use strict';

  const apenasDigitos = (valor) => valor.replace(/\D/g, '');
  const obrigatorio = (rotulo) => (valor) =>
    valor.trim() !== '' ? '' : 'Informe ' + rotulo + '.';

  function cpfValido(valor) {
    const cpf = apenasDigitos(valor);
    if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;

    for (let t = 9; t < 11; t++) {
      let soma = 0;
      for (let i = 0; i < t; i++) {
        soma += Number(cpf[i]) * (t + 1 - i);
      }
      const digito = ((soma * 10) % 11) % 10;
      if (digito !== Number(cpf[t])) return false;
    }
    return true;
  }

  const regras = {
    nome: (v) => (v.trim().length >= 3 ? '' : 'Informe seu nome (mínimo de 3 caracteres).'),
    email: (v) => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? '' : 'Informe um e-mail válido.'),
    cpf: (v) => (cpfValido(v) ? '' : 'Informe um CPF válido.'),
    telefone: (v) =>
      [10, 11].includes(apenasDigitos(v).length) ? '' : 'Informe o telefone com DDD.',
    cep: (v) => (apenasDigitos(v).length === 8 ? '' : 'Informe um CEP com 8 dígitos.'),
    uf: (v) => (/^[A-Za-z]{2}$/.test(v.trim()) ? '' : 'Informe a UF com 2 letras (ex.: DF).'),
    logradouro: obrigatorio('o logradouro'),
    numero: obrigatorio('o número'),
    bairro: obrigatorio('o bairro'),
    cidade: obrigatorio('a cidade'),
    senha: (v) =>
      v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)
        ? ''
        : 'A senha deve ter pelo menos 8 caracteres, com letras e números.',
    confirmar_senha: (v, form) =>
      v === form.elements.senha.value ? '' : 'A confirmação de senha não confere.',
    assunto: (v) => (v !== '' ? '' : 'Selecione um assunto.'),
    mensagem: (v) =>
      v.trim().length >= 10 ? '' : 'A mensagem deve ter pelo menos 10 caracteres.',
  };

  function mostrarErro(campo, mensagem) {
    const grupo = campo.closest('.campo') || campo.parentElement;
    let aviso = grupo.querySelector('.campo__erro');

    if (!aviso) {
      aviso = document.createElement('small');
      aviso.className = 'campo__erro';
      aviso.id = 'erro-' + campo.id;
      grupo.appendChild(aviso);
    }

    aviso.textContent = mensagem;
    grupo.classList.add('campo--erro');
    campo.setAttribute('aria-invalid', 'true');
    campo.setAttribute('aria-describedby', aviso.id);
  }

  function limparErro(campo) {
    const grupo = campo.closest('.campo') || campo.parentElement;
    const aviso = grupo.querySelector('.campo__erro');

    if (aviso) aviso.remove();
    grupo.classList.remove('campo--erro');
    campo.removeAttribute('aria-invalid');
    campo.removeAttribute('aria-describedby');
  }

  function validarCampo(campo, form) {
    const mensagem = regras[campo.name](campo.value, form);
    if (mensagem) {
      mostrarErro(campo, mensagem);
    } else {
      limparErro(campo);
    }
    return mensagem === '';
  }

  function iniciar(form) {
    if (!form) return;

    form.noValidate = true;
    const campos = Array.from(form.elements).filter((el) => regras[el.name]);

    campos.forEach((campo) => {
      campo.addEventListener('blur', () => {
        if (campo.value !== '') validarCampo(campo, form);
      });

      campo.addEventListener('input', () => {
        const grupo = campo.closest('.campo') || campo.parentElement;
        if (grupo.classList.contains('campo--erro')) validarCampo(campo, form);

        if (campo.name === 'senha' && form.elements.confirmar_senha.value !== '') {
          validarCampo(form.elements.confirmar_senha, form);
        }
      });
    });

    form.addEventListener('submit', (evento) => {
      const invalidos = campos.filter((campo) => !validarCampo(campo, form));
      if (invalidos.length === 0) return;

      evento.preventDefault();
      invalidos[0].focus();

      if (window.Alertas) {
        window.Alertas.erro(
          invalidos.length === 1
            ? 'Corrija o campo destacado antes de enviar.'
            : 'Corrija os ' + invalidos.length + ' campos destacados antes de enviar.'
        );
      }
    });
  }

  window.Formulario = { mostrarErro, limparErro, validarCampo, cpfValido };

  const campoCpf = document.getElementById('cpf');
  const campoMensagem = document.getElementById('mensagem');

  iniciar(campoCpf ? campoCpf.form : null);
  iniciar(campoMensagem ? campoMensagem.form : null);
})();