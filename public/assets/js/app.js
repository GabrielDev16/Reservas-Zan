// ==================================================================
// NaMesa · comportamentos da interface (sem bibliotecas além do Bootstrap)
// ==================================================================
document.addEventListener('DOMContentLoaded', function () {

    // ---------- mostra as mensagens (toasts) ----------
    document.querySelectorAll('#toasts .toast').forEach(function (el) {
        var erro = el.classList.contains('text-bg-danger');
        new bootstrap.Toast(el, { delay: erro ? 7000 : 4000 }).show();
    });

    // ---------- validação dos formulários com aviso em vermelho ----------
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
                var invalido = form.querySelector(':invalid');
                if (invalido) invalido.focus();
            } else {
                travarEnvio(form);
            }
            form.classList.add('was-validated');
        });
    });

    // evita clique duplo criando reserva repetida
    function travarEnvio(form) {
        var botao = form.querySelector('[type="submit"]');
        if (!botao) return;
        setTimeout(function () { botao.disabled = true; }, 0);
        setTimeout(function () { botao.disabled = false; }, 5000);
    }

    // ---------- confirmação antes de ações destrutivas ----------
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!confirm(form.dataset.confirmar)) ev.preventDefault();
        });
    });

    // ---------- máscara de telefone: (11) 98412-3310 ----------
    function mascararTelefone(valor) {
        var n = valor.replace(/\D/g, '');
        if (n.length > 11 && n.startsWith('55')) n = n.slice(2);
        n = n.slice(0, 11);
        if (n.length <= 2) return n.length ? '(' + n : '';
        if (n.length <= 6) return '(' + n.slice(0, 2) + ') ' + n.slice(2);
        if (n.length <= 10) return '(' + n.slice(0, 2) + ') ' + n.slice(2, 6) + '-' + n.slice(6);
        return '(' + n.slice(0, 2) + ') ' + n.slice(2, 7) + '-' + n.slice(7);
    }

    document.querySelectorAll('[data-mascara-telefone]').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = mascararTelefone(input.value);
        });
        if (input.value) input.value = mascararTelefone(input.value);
    });

    // ---------- botões - / + de pessoas ----------
    document.querySelectorAll('[data-contador]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var input = botao.parentElement.querySelector('input');
            var valor = (parseInt(input.value, 10) || 0) + parseInt(botao.dataset.contador, 10);
            input.value = Math.min(Math.max(valor, 1), 200);
        });
    });

    // ---------- mostrar/ocultar senha ----------
    document.querySelectorAll('[data-mostrar-senha]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var input = document.querySelector(botao.dataset.mostrarSenha);
            var mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            botao.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    // ---------- filtro rápido de lista (check-in) ----------
    document.querySelectorAll('[data-filtro]').forEach(function (input) {
        input.addEventListener('input', function () {
            var termo = input.value.trim().toLowerCase();
            document.querySelectorAll(input.dataset.filtro).forEach(function (item) {
                item.classList.toggle('d-none', termo !== '' && !item.dataset.busca.includes(termo));
            });
        });
    });

    // ---------- preview da logo antes de enviar ----------
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.querySelector(input.dataset.preview);
            if (img && input.files[0]) {
                img.src = URL.createObjectURL(input.files[0]);
                img.classList.remove('d-none');
            }
        });
    });

    // ---------- preenche um formulário com um objeto {campo: valor} ----------
    function preencher(form, dados) {
        Object.keys(dados).forEach(function (campo) {
            var input = form.querySelector('[name="' + campo + '"]');
            // campos ocultos (como o token csrf) não são sobrescritos, exceto o id
            if (input && (input.type !== 'hidden' || campo === 'id')) {
                input.value = dados[campo] == null ? '' : dados[campo];
                if (input.hasAttribute('data-mascara-telefone')) input.value = mascararTelefone(input.value);
            }
            var texto = form.querySelector('[data-campo="' + campo + '"]');
            if (texto) texto.textContent = dados[campo];
        });
    }

    // ---------- modal de nova reserva ----------
    var modalNova = document.getElementById('modalNova');
    if (modalNova) {
        var formNova = modalNova.querySelector('form');
        var hoje = new Date();
        var hojeISO = new Date(hoje.getTime() - hoje.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

        // ao abrir: data do dia que está na tela e foco no nome
        modalNova.addEventListener('show.bs.modal', function () {
            if (!formNova.dataset.preenchido) {
                formNova.reset();
                formNova.classList.remove('was-validated');
                formNova.querySelector('[name="data_reserva"]').value = modalNova.dataset.dataPadrao || hojeISO;
            }
            formNova.querySelector('[name="data_reserva"]').min = hojeISO;
        });
        modalNova.addEventListener('shown.bs.modal', function () {
            formNova.querySelector('[name="reservista"]').focus();
        });
        modalNova.addEventListener('hidden.bs.modal', function () {
            delete formNova.dataset.preenchido;
        });

        // deu erro no servidor? reabre com o que foi digitado
        if (modalNova.dataset.reabrir) {
            preencher(formNova, JSON.parse(modalNova.dataset.reabrir));
            formNova.dataset.preenchido = '1';
            bootstrap.Modal.getOrCreateInstance(modalNova).show();
        }
    }

    // ---------- modal de edição: um só, preenchido com a reserva clicada ----------
    var modalEditar = document.getElementById('modalEditar');
    if (modalEditar) {
        var formEditar = modalEditar.querySelector('form');
        document.querySelectorAll('[data-editar-reserva]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                formEditar.reset();
                formEditar.classList.remove('was-validated');
                preencher(formEditar, JSON.parse(botao.dataset.editarReserva));
                bootstrap.Modal.getOrCreateInstance(modalEditar).show();
            });
        });
    }
});
