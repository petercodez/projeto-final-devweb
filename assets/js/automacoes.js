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