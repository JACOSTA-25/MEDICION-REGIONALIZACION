// Encuesta pública por pasos: una cosa a la vez, con progreso y caritas.
// Mejora progresiva: sin JavaScript el formulario se muestra completo y funciona igual.
(function () {
    var form = document.querySelector('[data-survey-steps]');
    if (!form) return;

    var LABELS = { 1: 'Deficiente', 2: 'Malo', 3: 'Regular', 4: 'Bueno', 5: 'Excelente' };
    var COLORS = { 1: '#CC5E50', 2: '#E07B3C', 3: '#F5A538', 4: '#4FA88A', 5: '#047D8B' };

    var steps = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
    var questions = Array.prototype.slice.call(form.querySelectorAll('[data-question]'));
    var backBtn = form.querySelector('[data-step-back]');
    var nextBtn = form.querySelector('[data-step-next]');
    var submitBtn = form.querySelector('[data-step-submit]');
    var alertBox = form.querySelector('[data-step-alert]');
    var fill = document.querySelector('[data-progress-fill]');
    var progressItems = Array.prototype.slice.call(document.querySelectorAll('[data-progress-step]'));
    var summary = form.querySelector('[data-summary]');

    var estamento = document.getElementById('id_estamento');
    var programa = document.getElementById('id_programa');
    var proceso = document.getElementById('id_proceso');
    var dependencia = document.getElementById('id_dependencia');
    var servicio = document.getElementById('id_servicio');

    // Pantallas: paso 1, paso 2, cada pregunta del paso 3 y el paso 4.
    var screens = [{ step: 1 }, { step: 2 }];
    questions.forEach(function (q) { screens.push({ step: 3, question: q }); });
    screens.push({ step: 4 });

    var current = 0;
    var advanceTimer = null;

    function stepEl(n) { return form.querySelector('[data-step="' + n + '"]'); }

    function answered(q) { return !!q.querySelector('input[type="radio"]:checked'); }

    function showAlert(message) {
        if (!message) {
            alertBox.hidden = true;
            alertBox.textContent = '';
            return;
        }
        alertBox.textContent = message;
        alertBox.hidden = false;
    }

    function markInvalid(select, invalid) {
        var field = select && select.closest('.ug-field');
        if (field) field.classList.toggle('is-invalid', invalid);
    }

    function validate(index) {
        var screen = screens[index];
        if (screen.step === 1) {
            if (!estamento.value) return 'Selecciona tu relación con la universidad.';
            if (programa && programa.required && !programa.value) {
                markInvalid(programa, true);
                return 'Selecciona tu programa académico.';
            }
            markInvalid(programa, false);
        }
        if (screen.step === 2) {
            var missing = [[proceso, 'el proceso'], [dependencia, 'la dependencia'], [servicio, 'el servicio']]
                .filter(function (pair) { markInvalid(pair[0], !pair[0].value); return !pair[0].value; });
            if (missing.length) return 'Selecciona ' + missing[0][1] + ' que te atendió.';
        }
        if (screen.step === 3 && !answered(screen.question)) {
            return 'Elige una calificación para continuar.';
        }
        return '';
    }

    function renderSummary() {
        if (!summary) return;
        summary.innerHTML = '';
        questions.forEach(function (q, i) {
            var checked = q.querySelector('input:checked');
            if (!checked) return;
            var chip = document.createElement('span');
            var dot = document.createElement('i');
            dot.style.background = COLORS[checked.value];
            chip.appendChild(dot);
            chip.appendChild(document.createTextNode('P' + (i + 1) + ': ' + LABELS[checked.value] + ' '));
            var edit = document.createElement('button');
            edit.type = 'button';
            edit.textContent = 'cambiar';
            edit.setAttribute('aria-label', 'Cambiar la respuesta de la pregunta ' + (i + 1));
            edit.addEventListener('click', function () { go(2 + i); });
            chip.appendChild(edit);
            summary.appendChild(chip);
        });
        summary.hidden = summary.children.length === 0;
    }

    function go(index, options) {
        clearTimeout(advanceTimer);
        current = Math.max(0, Math.min(index, screens.length - 1));
        var screen = screens[current];

        steps.forEach(function (s) { s.classList.toggle('is-active', Number(s.dataset.step) === screen.step); });
        questions.forEach(function (q) { q.classList.toggle('is-active', q === screen.question); });

        progressItems.forEach(function (item) {
            var n = Number(item.dataset.progressStep);
            item.classList.toggle('is-current', n === screen.step);
            item.classList.toggle('is-done', n < screen.step);
        });
        if (fill) fill.style.width = Math.round((current / (screens.length - 1)) * 100) + '%';

        var last = current === screens.length - 1;
        backBtn.hidden = current === 0;
        nextBtn.hidden = last;
        submitBtn.hidden = !last;
        if (last) renderSummary();
        showAlert('');

        if (!options || options.focus !== false) {
            var target = screen.question
                ? screen.question.querySelector('input:checked') || screen.question.querySelector('input')
                : stepEl(screen.step).querySelector('[aria-checked="true"], .ug-chip, select:not([disabled]), textarea');
            if (target && window.matchMedia('(min-width: 561px)').matches) {
                try { target.focus({ preventScroll: true }); } catch (e) { target.focus(); }
            }
        }

        var card = form.closest('.ug-survey-card');
        if (card && card.getBoundingClientRect().top < 0) {
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function next() {
        var message = validate(current);
        if (message) {
            showAlert(message);
            return;
        }
        go(current + 1);
    }

    backBtn.addEventListener('click', function () { go(current - 1); });
    nextBtn.addEventListener('click', next);

    // Estamento como botones grandes que controlan el select real.
    var chips = Array.prototype.slice.call(form.querySelectorAll('[data-estamento-chip]'));
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.setAttribute('aria-checked', c === chip ? 'true' : 'false'); });
            if (estamento.value !== chip.dataset.estamentoChip) {
                estamento.value = chip.dataset.estamentoChip;
                estamento.dispatchEvent(new Event('change', { bubbles: true }));
            }
            showAlert('');
            window.setTimeout(function () {
                if (programa && programa.required && !programa.value) {
                    programa.focus();
                } else {
                    advanceTimer = window.setTimeout(next, 350);
                }
            }, 0);
        });
    });
    if (programa) programa.addEventListener('change', function () {
        markInvalid(programa, false);
        if (programa.value && screens[current].step === 1) advanceTimer = window.setTimeout(next, 350);
    });
    // Procesos en botones con ícono que controlan el select real.
    var processChips = Array.prototype.slice.call(form.querySelectorAll('[data-proceso-chip]'));
    processChips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            processChips.forEach(function (c) { c.setAttribute('aria-checked', c === chip ? 'true' : 'false'); });
            if (proceso.value !== chip.dataset.procesoChip) {
                proceso.value = chip.dataset.procesoChip;
                proceso.dispatchEvent(new Event('change', { bubbles: true }));
            }
            showAlert('');
            window.setTimeout(function () {
                var target = dependencia.closest('.ug-field');
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 350);
        });
    });

    [proceso, dependencia, servicio].forEach(function (select) {
        select.addEventListener('change', function () { markInvalid(select, false); showAlert(''); });
    });
    servicio.addEventListener('change', function () {
        if (servicio.value && screens[current].step === 2) advanceTimer = window.setTimeout(next, 450);
    });

    // Las listas de dependencias y servicios llegan filtradas por proceso, dependencia y estamento.
    // Si solo hay una opción (por ejemplo, un proceso con una sola dependencia), se elige sola.
    var hint = form.querySelector('[data-catalog-hint]');
    function realOptions(select) {
        return Array.prototype.filter.call(select.options, function (o) { return o.value !== ''; });
    }
    function setHint(message) {
        if (!hint) return;
        hint.textContent = message || '';
        hint.hidden = !message;
    }
    function watchCatalog(select, emptyMessage) {
        new MutationObserver(function () {
            var options = realOptions(select);
            if (options.length === 1 && !select.value) {
                select.value = options[0].value;
                select.closest('.ug-field').classList.add('is-auto');
                select.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                select.closest('.ug-field').classList.remove('is-auto');
            }
            var parentChosen = select === dependencia ? !!proceso.value : !!dependencia.value;
            setHint(parentChosen && options.length === 0 ? emptyMessage : '');
        }).observe(select, { childList: true });
    }
    watchCatalog(dependencia, 'Este proceso no tiene servicios para tu estamento. Elige otro proceso o revisa tu respuesta del paso 1.');
    watchCatalog(servicio, 'Esta dependencia no tiene servicios para tu estamento. Elige otra dependencia.');

    // Al elegir una carita, pasa sola a la siguiente pregunta.
    questions.forEach(function (q) {
        q.addEventListener('change', function () {
            showAlert('');
            clearTimeout(advanceTimer);
            advanceTimer = window.setTimeout(next, 480);
        });
    });

    // Contador del comentario.
    var counterSource = form.querySelector('[data-counter-source]');
    var counter = form.querySelector('[data-counter]');
    function updateCounter() {
        if (counter && counterSource) counter.textContent = counterSource.value.length + ' / ' + counterSource.maxLength;
    }
    if (counterSource) counterSource.addEventListener('input', updateCounter);
    updateCounter();

    form.addEventListener('submit', function (event) {
        for (var i = 0; i < screens.length; i++) {
            var message = validate(i);
            if (message) {
                event.preventDefault();
                go(i);
                showAlert(message);
                return;
            }
        }
        submitBtn.disabled = true;
        submitBtn.textContent = 'Enviando...';
    });

    // Pantalla inicial: la del primer error, o la primera pregunta sin responder del paso indicado.
    var startStep = Number(form.dataset.startStep || 1);
    var start = 0;
    for (var i = 0; i < screens.length; i++) {
        if (screens[i].step === startStep) {
            start = i;
            if (startStep !== 3 || !answered(screens[i].question)) break;
        }
    }
    go(start, { focus: false });

    // Mensaje de agradecimiento tras enviar.
    var thanks = document.querySelector('[data-thanks]');
    if (thanks) {
        var close = thanks.querySelector('[data-thanks-close]');
        var dismiss = function () {
            thanks.remove();
            go(0);
        };
        close.addEventListener('click', dismiss);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.body.contains(thanks)) dismiss(); });
        close.focus();
    }
})();
