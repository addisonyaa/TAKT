'use strict';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const today = document.querySelector('meta[name="app-today"]')?.content;
const number = new Intl.NumberFormat('ru-RU');
const toast = document.getElementById('toast');
const weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
let toastTimer;

function notify(message, isError = false, context = null) {
    const dialog = context?.closest('dialog[open]');
    if (dialog && isError) {
        let feedback = dialog.querySelector('.dialog-feedback');
        if (!feedback) {
            feedback = document.createElement('p');
            feedback.className = 'form-error dialog-feedback';
            feedback.setAttribute('role', 'alert');
            dialog.querySelector('h2').after(feedback);
        }
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.scrollIntoView({block: 'nearest'});
        return;
    }
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('error', isError);
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, isError ? 7000 : 3500);
}

function saveNotice(message) {
    try {
        sessionStorage.setItem('takt_notice', message);
    } catch {
        // Действия остаются доступны при запрете хранения в браузере.
    }
}

try {
    const pendingNotice = sessionStorage.getItem('takt_notice');
    if (pendingNotice) {
        sessionStorage.removeItem('takt_notice');
        notify(pendingNotice);
    }
} catch {
    // Уведомление необязательно для работы страницы.
}

async function post(url, fields) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/json', Accept: 'application/json'},
        body: JSON.stringify({...fields, csrf: fields.csrf || csrf}),
    });
    let result;
    try {
        result = await response.json();
    } catch {
        throw new Error('Сервер вернул неожиданный ответ. Обновите страницу и повторите действие.');
    }
    if (!response.ok || !result.ok) {
        throw new Error(result.message || 'Не удалось выполнить действие.');
    }
    return result;
}

function errorMessage(error) {
    return error instanceof TypeError ? 'Не удалось связаться с сервером. Проверьте подключение.' : error.message;
}

function validFields(form) {
    for (const input of form.querySelectorAll('input, textarea, select')) {
        if (input.disabled) continue;
        input.setCustomValidity('');
        if (input.matches('textarea, input[type="text"], input:not([type]), input[type="email"], input[type="password"], input[type="search"]')) {
            const trimmed = input.value.trim();
            if (input.value !== trimmed) input.value = trimmed;
        }
        if (input.validity.valueMissing) input.setCustomValidity('Заполните это поле.');
        else if (input.validity.typeMismatch) input.setCustomValidity('Проверьте формат значения.');
        else if (input.validity.badInput || input.validity.stepMismatch) input.setCustomValidity('Проверьте формат числа.');
        else if (input.validity.rangeUnderflow || input.validity.rangeOverflow) input.setCustomValidity('Значение выходит за допустимый диапазон.');
        else if ((input.minLength > 0 && input.value && input.value.length < input.minLength)
            || input.validity.tooLong || input.validity.tooShort) {
            input.setCustomValidity('Проверьте длину текста.');
        }
    }
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('password_confirmation');
    if (password && new TextEncoder().encode(password.value).length > 72) {
        password.setCustomValidity('Пароль должен занимать не более 72 байт.');
    }
    if (confirmation && password.value !== confirmation.value) {
        confirmation.setCustomValidity('Пароли должны совпадать.');
    }
    return form.reportValidity();
}

function getFormFields(form) {
    const values = Object.fromEntries(Array.from(new FormData(form), ([key, value]) => [key, value.trim()]));
    if (form.hasAttribute('data-trainer')) {
        const read = (row, name) => row.querySelector('[name="' + name + '"]').value.trim();
        values.items = Array.from(form.querySelectorAll('.schedule-row'), row => ({
            day_number: read(row, 'day_number'),
            id_exercise: read(row, 'id_exercise'),
            sets_reps: read(row, 'sets_reps'),
        }));
        delete values.day_number;
        delete values.id_exercise;
        delete values.sets_reps;
        if (values.items.length === 0) throw new Error('Добавьте хотя бы одно упражнение.');
        const added = new Set();
        for (const item of values.items) {
            const key = item.day_number + ':' + item.id_exercise;
            if (added.has(key)) throw new Error('В одном дне упражнение можно указать один раз.');
            added.add(key);
        }
    }
    return values;
}

function openDialog(dialog) {
    const feedback = dialog?.querySelector('.dialog-feedback');
    if (feedback) feedback.hidden = true;
    if (dialog && !dialog.open) dialog.showModal();
}

let pendingAdaptation = null;
const adaptDialog = document.getElementById('adapt-dialog');

function finishAction(form, result) {
    if (form.hasAttribute('data-profile')) {
        renderMetrics(result.metrics);
        const name = form.elements.namedItem('name').value.trim().split(/\s+/u)[0];
        const greeting = document.querySelector('.topbar-greeting strong');
        const avatar = document.querySelector('.topbar .avatar');
        if (greeting) greeting.textContent = 'Привет, ' + name + '!';
        if (avatar) avatar.textContent = Array.from(name)[0].toLocaleUpperCase('ru-RU');
        notify(result.message);
        return;
    }
    saveNotice(result.message);
    if (form.hasAttribute('data-add-workout') || form.hasAttribute('data-go-calendar')) {
        window.location.assign('calendar.php?date=' + encodeURIComponent(result.date));
    } else if (form.hasAttribute('data-trainer')) {
        window.history.replaceState(null, '', 'trainer.php#programs');
        window.location.reload();
    } else {
        window.location.reload();
    }
}

document.querySelectorAll('form').forEach(form => {
    form.noValidate = true;
    form.addEventListener('submit', async event => {
        const valid = validFields(form);
        if (!valid || form.hasAttribute('data-api')) event.preventDefault();
        if (!valid) return;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }
        if (!form.hasAttribute('data-api')) return;
        const submit = event.submitter || form.querySelector('button[type="submit"]');
        if (form.dataset.busy === '1') return;
        form.dataset.busy = '1';
        if (submit) submit.disabled = true;
        try {
            const fields = getFormFields(form);
            const result = await post(form.getAttribute('action'), fields);
            if (result.recommendation) {
                pendingAdaptation = {form, fields};
                adaptDialog.querySelector('[data-adapt-message]').textContent = result.message;
                openDialog(adaptDialog);
            } else {
                finishAction(form, result);
            }
        } catch (error) {
            notify(errorMessage(error), true, form);
        } finally {
            form.dataset.busy = '0';
            if (submit) submit.disabled = false;
        }
    });
});

document.querySelectorAll('[data-open]').forEach(button => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.open);
        if (button.dataset.exerciseId) {
            dialog.querySelector('[name="exercise_id"]').value = button.dataset.exerciseId;
            dialog.querySelector('[data-exercise-name]').textContent = button.dataset.exerciseTitle;
        }
        openDialog(dialog);
    });
});
document.querySelectorAll('[data-auto-open]').forEach(openDialog);
document.querySelectorAll('dialog').forEach(dialog => {
    dialog.querySelector('[data-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const {left, right, top, bottom} = dialog.getBoundingClientRect();
        if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) dialog.close();
    });
});
if (adaptDialog) {
    const buttons = Array.from(adaptDialog.querySelectorAll('[data-decision]'));
    adaptDialog.addEventListener('close', () => { pendingAdaptation = null; });
    buttons.forEach(button => button.addEventListener('click', async () => {
        if (!pendingAdaptation) return;
        const {form, fields} = pendingAdaptation;
        buttons.forEach(item => { item.disabled = true; });
        try {
            const result = await post(form.getAttribute('action'), {...fields, decision: button.dataset.decision});
            finishAction(form, result);
        } catch (error) {
            notify(errorMessage(error), true, button);
        } finally {
            buttons.forEach(item => { item.disabled = false; });
        }
    }));
}

document.querySelectorAll('[data-demo]').forEach(button => {
    button.addEventListener('click', () => {
        const form = document.getElementById('login-form');
        const role = button.dataset.demo;
        form.elements.email.value = role + '@takt.fit';
        form.elements.password.value = role + '123';
        form.elements.prepare_demo.value = role === 'client' ? '1' : '0';
        form.querySelector('button[type="submit"]').focus();
    });
});

function renderMetrics(metrics) {
    for (const key of ['bmr', 'calories']) {
        const target = document.querySelector('[data-' + key + ']');
        if (target) target.textContent = metrics ? number.format(metrics[key]) : '—';
    }
}

document.querySelectorAll('[data-profile]').forEach(form => {
    const gender = form.querySelector('[data-gender]');
    const cycle = form.querySelector('[data-cycle]');
    const recommendation = document.querySelector('[data-goal-recommendation]');
    function refreshProfile() {
        const isFemale = gender.value === 'female';
        cycle.classList.toggle('hidden', !isFemale);
        cycle.disabled = !isFemale;
        if (!recommendation) return;

        const height = form.elements.height.valueAsNumber;
        const weight = form.elements.weight.valueAsNumber;
        const birth = form.elements.birth_date.value;
        const goal = form.elements.goal.value;
        recommendation.textContent = {weight_loss: 'Кардио', hypertrophy: 'Силовые', wellness: 'Пилатес и растяжка'}[goal];
        if (!birth || !form.elements.birth_date.validity.valid || height < 100 || height > 250 || weight < 30 || weight > 350
            || !Number.isFinite(height) || !Number.isFinite(weight)) {
            renderMetrics(null);
            return;
        }
        const years = Number(today.slice(0, 4)) - Number(birth.slice(0, 4)) - (today.slice(5) < birth.slice(5) ? 1 : 0);
        const bmr = 10 * weight + 6.25 * height - 5 * years + (isFemale ? -161 : 5);
        const adjustment = {weight_loss: 0.9, hypertrophy: 1.1, wellness: 1}[goal];
        renderMetrics({bmr: Math.round(bmr), calories: Math.round(bmr * 1.375 * adjustment)});
    }
    form.addEventListener('input', refreshProfile);
    form.addEventListener('change', refreshProfile);
    refreshProfile();
});

function getCookie(name) {
    const prefix = name + '=';
    return document.cookie.split(';').map(entry => entry.trim())
        .find(entry => entry.startsWith(prefix))?.slice(prefix.length) || '';
}

function setCookie(name, value, days) {
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    const path = location.pathname.slice(0, location.pathname.lastIndexOf('/') + 1);
    document.cookie = name + '=' + value + '; Max-Age=' + (days * 86400) + '; Path=' + path + '; SameSite=Lax' + secure;
}

const cookiePanel = document.querySelector('[data-cookie-panel]');
const cookieSettings = document.querySelector('[data-cookie-open]');
let cookieChoice = getCookie('takt_cookie_choice');
let openedCookieSettings = false;
if (cookiePanel) {
    cookiePanel.hidden = ['all', 'essential'].includes(cookieChoice);
    cookieSettings?.addEventListener('click', () => {
        openedCookieSettings = true;
        cookiePanel.hidden = false;
        cookiePanel.querySelector('[data-cookie-choice]').focus();
    });
    cookiePanel.querySelectorAll('[data-cookie-choice]').forEach(button => {
        button.addEventListener('click', () => {
            cookieChoice = button.dataset.cookieChoice;
            setCookie('takt_cookie_choice', cookieChoice, 180);
            if (cookieChoice === 'essential') setCookie('takt_exercise_category', '', 0);
            cookiePanel.hidden = true;
            if (openedCookieSettings) cookieSettings.focus();
            openedCookieSettings = false;
        });
    });
}

document.querySelectorAll('[data-filter-root]').forEach(root => {
    const filters = Array.from(root.querySelectorAll('[data-filter]'));
    const pills = Array.from(root.querySelectorAll('[data-filter-category]'));
    const cards = Array.from(root.querySelectorAll('[data-result]'));
    const stored = cookieChoice === 'all' && !filters.some(field => field.dataset.filter === 'search' && field.value)
        ? getCookie('takt_exercise_category')
        : '';
    let category = pills.some(pill => pill.dataset.filterCategory === stored) ? stored : 'all';
    pills.forEach(pill => pill.setAttribute('aria-pressed', String(pill.dataset.filterCategory === category)));
    function refreshFilters() {
        const entries = filters.map(field => [field.dataset.filter, field.value.trim()]);
        let count = 0;
        for (const card of cards) {
            const matches = (category === 'all' || card.dataset.category === category) && entries.every(([key, value]) => {
                if (!value) return true;
                const candidate = card.dataset[key] || '';
                return key === 'search'
                    ? candidate.toLocaleLowerCase('ru-RU').includes(value.toLocaleLowerCase('ru-RU'))
                    : candidate === value;
            });
            card.hidden = !matches;
            count += Number(matches);
        }
        root.querySelector('[data-filter-count]').textContent = String(count);
        root.querySelector('[data-filter-empty]').hidden = count !== 0;
    }
    pills.forEach(pill => {
        pill.addEventListener('click', () => {
            category = pill.dataset.filterCategory;
            if (cookieChoice === 'all') setCookie('takt_exercise_category', category, 30);
            pills.forEach(item => item.setAttribute('aria-pressed', String(item === pill)));
            refreshFilters();
        });
    });
    filters.forEach(field => {
        field.addEventListener('input', refreshFilters);
        field.addEventListener('change', refreshFilters);
    });
    refreshFilters();
});

document.querySelectorAll('[data-trainer]').forEach(form => {
    const list = form.querySelector('[data-schedule]');
    const template = document.getElementById('schedule-row');
    const duration = form.elements.duration_days;
    function updateMax() {
        for (const input of list.querySelectorAll('[name="day_number"]')) input.max = duration.value;
    }
    function addRow() {
        if (list.children.length >= 120) {
            notify('Добавьте не более 120 упражнений.', true);
            return;
        }
        const row = template.content.firstElementChild.cloneNode(true);
        const dayField = row.querySelector('[name="day_number"]');
        dayField.value = list.lastElementChild?.querySelector('[name="day_number"]').value || '1';
        row.querySelector('[name="id_exercise"]').addEventListener('change', event => {
            row.querySelector('[name="sets_reps"]').value = event.target.selectedOptions[0]?.dataset.reps || '';
        });
        row.querySelector('[data-remove-row]').addEventListener('click', () => {
            row.remove();
            if (!list.children.length) addRow();
        });
        list.appendChild(row);
        updateMax();
    }
    form.querySelector('[data-add-row]').addEventListener('click', addRow);
    duration.addEventListener('input', updateMax);
    addRow();
});

const graph = document.getElementById('weekly-chart');
const weekValues = graph ? JSON.parse(graph.dataset.values) : [];
let weeklyChart;
function initializeChart() {
    if (!graph || !window.Chart || weeklyChart) return;
    try {
        graph.hidden = false;
        const gradient = graph.getContext('2d').createLinearGradient(0, 0, 0, 132);
        gradient.addColorStop(0, '#2fa89b4d');
        gradient.addColorStop(1, '#2fa89b02');
        weeklyChart = new window.Chart(graph, {
            type: 'line',
            data: {labels: weekdays, datasets: [{
                label: 'Выполнено', data: weekValues, borderColor: '#2FA89B', backgroundColor: gradient,
                fill: true, tension: 0.35, pointRadius: 4, pointHoverRadius: 6,
                pointBorderWidth: 2, pointBorderColor: '#2FA89B', pointBackgroundColor: '#FFFFFF',
            }]},
            options: {
                responsive: true, maintainAspectRatio: false,
                animation: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                plugins: {legend: {display: false}},
                scales: {
                    x: {grid: {display: false}, border: {display: false}, ticks: {color: '#6B7280'}},
                    y: {beginAtZero: true, suggestedMax: 2, ticks: {precision: 0, color: '#6B7280'}, grid: {color: '#E9F0EB'}, border: {display: false}},
                },
            },
        });
        graph.nextElementSibling.hidden = true;
    } catch {
        graph.hidden = true;
    }
}

initializeChart();
document.getElementById('chart-cdn')?.addEventListener('load', initializeChart);

function updateWeek(delta) {
    if (!graph || delta === 0) return;
    const card = graph.closest('[data-chart-card]');
    const index = Number(card.dataset.dayIndex);
    weekValues[index] = Math.max(0, weekValues[index] + delta);
    const total = weekValues.reduce((sum, value) => sum + value, 0);
    const russianPlural = new Intl.PluralRules('ru-RU').select(total);
    card.querySelector('[data-week-count]').textContent = String(total);
    card.querySelector('[data-week-label]').textContent = {one: 'тренировка', few: 'тренировки', many: 'тренировок', other: 'тренировки'}[russianPlural];
    graph.setAttribute('aria-label', weekdays.map((label, i) => label + ': ' + weekValues[i]).join(', '));
    if (weeklyChart) {
        weeklyChart.data.datasets[0].data = [...weekValues];
        weeklyChart.update();
    } else {
        const peak = Math.max(1, ...weekValues);
        graph.nextElementSibling.querySelectorAll(':scope > div').forEach((column, i) => {
            column.querySelector('i').style.setProperty('--bar', Math.round(weekValues[i] / peak * 100) + '%');
            column.querySelector('small').textContent = String(weekValues[i]);
        });
    }
}

document.querySelectorAll('[data-progress]').forEach(card => {
    const checkboxes = Array.from(card.querySelectorAll('[data-exercise-check]'));
    const statusForm = card.querySelector('form[action="api/workout_status.php"]');
    const statusButton = statusForm?.querySelector('button');
    checkboxes.forEach(checkbox => checkbox.addEventListener('change', async () => {
        const checked = checkbox.checked;
        checkboxes.forEach(input => { input.disabled = true; });
        if (statusButton) statusButton.disabled = true;
        try {
            const result = await post('api/toggle_exercise.php', {
                id_workout: checkbox.dataset.workout,
                id_entry: checkbox.dataset.entry,
                is_done: checked ? 1 : 0,
            });
            const percentage = result.total ? Math.round(100 * result.done / result.total) : 0;
            card.querySelector('[data-count]').textContent = result.done + ' из ' + result.total;
            const percent = card.querySelector('[data-percent]');
            if (percent) {
                percent.textContent = percentage + '%';
                percent.closest('.ring').style.setProperty('--progress', percentage + '%');
            }
            const completed = result.status === 'completed';
            const badge = card.querySelector('[data-status] .pill');
            if (badge) {
                badge.textContent = completed ? 'Выполнена' : 'Запланирована';
                badge.classList.toggle('mint', completed);
                badge.classList.toggle('neutral', !completed);
            }
            if (statusButton) {
                statusForm.elements.status.value = completed ? 'planned' : 'completed';
                statusButton.lastChild.textContent = completed ? 'Вернуть в план' : (percent ? 'Отметить выполненной' : 'Выполнено');
            }
            updateWeek(Number(completed) - Number(result.previous_status === 'completed'));
        } catch (error) {
            checkbox.checked = !checked;
            notify(errorMessage(error), true);
        } finally {
            checkboxes.forEach(input => { input.disabled = false; });
            if (statusButton) statusButton.disabled = false;
            if (document.activeElement === document.body) checkbox.focus();
        }
    }));
});


document.querySelectorAll('[data-video-details]').forEach(details => {
    details.addEventListener('toggle', () => {
        if (!details.open) details.querySelectorAll('video').forEach(video => video.pause());
    });
});

const reminderDialog = document.getElementById('reminder-dialog');
if (reminderDialog) {
    const trigger = document.getElementById('reminder-trigger');
    const count = trigger.querySelector('[data-reminder-count]');
    const list = reminderDialog.querySelector('[data-reminder-items]');
    const status = reminderDialog.querySelector('[data-reminder-status]');
    const readButton = reminderDialog.querySelector('[data-reminder-read]');
    let requestInProgress = null;
    let displayed = '';

    function showReminders(items) {
        const unread = items.filter(item => item.unread).length;
        count.hidden = unread === 0;
        count.textContent = unread > 99 ? '99+' : String(unread);
        trigger.setAttribute('aria-label', unread === 0 ? 'Напоминания' : 'Напоминания, новых: ' + unread);
        status.hidden = items.length > 0;
        status.textContent = items.length === 0 ? 'На сегодня и завтра тренировок нет.' : '';
        list.hidden = items.length === 0;
        readButton.hidden = unread === 0;
        const current = JSON.stringify(items);
        if (current === displayed) return;
        displayed = current;
        list.replaceChildren(...items.map(item => {
            const row = document.createElement('li');
            row.classList.toggle('unread', item.unread);
            const link = document.createElement('a');
            const date = document.createElement('small');
            const title = document.createElement('strong');
            link.href = item.url;
            date.textContent = item.label + (item.unread ? ' · Новое' : '');
            title.textContent = item.title;
            link.append(date, title);
            row.append(link);
            return row;
        }));
    }

    function refreshReminders() {
        if (requestInProgress) return requestInProgress;
        requestInProgress = (async () => {
            try {
                const response = await fetch('api/reminders.php', {credentials: 'same-origin', cache: 'no-store'});
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error();
                showReminders(result.reminders);
            } catch {
                status.textContent = 'Не удалось обновить напоминания. Попробуйте открыть их позже.';
                status.hidden = false;
            } finally {
                requestInProgress = null;
            }
        })();
        return requestInProgress;
    }

    trigger.addEventListener('click', refreshReminders);
    readButton.addEventListener('click', async () => {
        readButton.disabled = true;
        try {
            if (requestInProgress) await requestInProgress;
            await post('api/reminders.php', {});
            if (requestInProgress) await requestInProgress;
            await refreshReminders();
            reminderDialog.querySelector('[data-close]').focus();
        } catch (error) {
            notify(errorMessage(error), true, readButton);
        } finally {
            readButton.disabled = false;
        }
    });
    refreshReminders();
    window.setInterval(() => { if (!document.hidden) refreshReminders(); }, 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshReminders(); });
}
