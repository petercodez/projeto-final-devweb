// ---- Máscaras de CPF, telefone, CEP e UF ----
(function () {
  'use strict';

  const digitos = (valor) => valor.replace(/\D/g, '');

  const mascaras = {
    cpf(valor) {
      const d = digitos(valor).slice(0, 11);
      let r = d.slice(0, 3);
      if (d.length > 3) r += '.' + d.slice(3, 6);
      if (d.length > 6) r += '.' + d.slice(6, 9);
      if (d.length > 9) r += '-' + d.slice(9, 11);
      return r;
    },

    telefone(valor) {
      const d = digitos(valor).slice(0, 11);
      if (d.length === 0) return '';
      if (d.length <= 2) return '(' + d;

      const corte = d.length > 10 ? 7 : 6;
      let r = '(' + d.slice(0, 2) + ') ' + d.slice(2, corte);
      if (d.length > corte) r += '-' + d.slice(corte);
      return r;
    },

    cep(valor) {
      const d = digitos(valor).slice(0, 8);
      return d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
    },

    uf(valor) {
      return valor.replace(/[^a-zA-Z]/g, '').toUpperCase().slice(0, 2);
    },
  };

  Object.keys(mascaras).forEach((id) => {
    const campo = document.getElementById(id);
    if (!campo) return;

    campo.addEventListener('input', () => {
      campo.value = mascaras[id](campo.value);
    });

    campo.value = mascaras[id](campo.value);
  });
})();

// ---- Preenchimento automático de endereço por CEP (ViaCEP) ----
(function () {
  'use strict';

  const campoCep = document.getElementById('cep');
  if (!campoCep) return;

  const campos = { logradouro: 'logradouro', bairro: 'bairro', cidade: 'localidade', uf: 'uf' };
  let ultimoCep = '';

  function preencher(dados) {
    Object.keys(campos).forEach((id) => {
      const campo = document.getElementById(id);
      const valor = dados[campos[id]];
      if (!campo || !valor) return;

      campo.value = valor;
      campo.dispatchEvent(new Event('input', { bubbles: true }));
    });

    const numero = document.getElementById('numero');
    if (numero) numero.focus();
  }

  async function buscarEndereco() {
    const cep = campoCep.value.replace(/\D/g, '');
    if (cep.length !== 8 || cep === ultimoCep) return;

    ultimoCep = cep;
    campoCep.style.cursor = 'progress';

    const controlador = new AbortController();
    const limite = setTimeout(() => controlador.abort(), 6000);

    try {
      const resposta = await fetch('https://viacep.com.br/ws/' + cep + '/json/', {
        signal: controlador.signal,
      });
      if (!resposta.ok) throw new Error('HTTP ' + resposta.status);

      const dados = await resposta.json();
      if (campoCep.value.replace(/\D/g, '') !== cep) return;

      if (dados.erro) {
        ultimoCep = '';
        if (window.Formulario) {
          window.Formulario.mostrarErro(campoCep, 'CEP não encontrado. Confira o número ou preencha o endereço.');
        }
        return;
      }

      preencher(dados);
      if (window.Alertas) window.Alertas.sucesso('Endereço preenchido pelo CEP. Informe o número.');
    } catch (erro) {
      ultimoCep = '';
      if (window.Alertas) {
        window.Alertas.aviso('Não foi possível consultar o CEP agora. Preencha o endereço manualmente.');
      }
    } finally {
      clearTimeout(limite);
      campoCep.style.cursor = '';
    }
  }

  campoCep.addEventListener('input', buscarEndereco);
  campoCep.addEventListener('blur', buscarEndereco);
})();