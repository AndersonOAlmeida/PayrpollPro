(function () {
    'use strict';

    var botao = document.querySelector('.menu-botao');
    if (botao) {
        botao.addEventListener('click', function () {
            var aberto = botao.getAttribute('aria-expanded') === 'true';
            botao.setAttribute('aria-expanded', String(!aberto));
        });
    }

    // Relógio a partir do horário do servidor (o do computador pode estar errado).
    var relogio = document.querySelector('[data-relogio]');
    if (relogio) {
        var diferenca = Number(relogio.dataset.relogio) * 1000 - Date.now();
        var formato = new Intl.DateTimeFormat('pt-BR', {
            timeZone: 'America/Sao_Paulo', hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
        setInterval(function () {
            relogio.textContent = formato.format(new Date(Date.now() + diferenca));
        }, 1000);
    }

    document.querySelectorAll('[data-imprimir]').forEach(function (el) {
        el.addEventListener('click', function () { window.print(); });
    });

    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!window.confirm(form.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    // Evita envio duplo por clique repetido.
    document.querySelectorAll('form[data-uma-vez]').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-uma-vez] button').forEach(function (b) { b.disabled = false; });
    });
}());
