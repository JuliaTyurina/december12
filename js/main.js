// Меню на телефоне открывает браузер: popover в includes/header.php

const toast = document.querySelector('[data-toast]');
if (toast) {
    setTimeout(() => toast.remove(), 4000);
}

// Подтверждение: <form data-confirm="Сменить статус?"> → окно <dialog>
const dialog = document.querySelector('[data-confirm-dialog]');
let pendingForm = null;
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (pendingForm === form) return;
        event.preventDefault();
        pendingForm = form;
        dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
        dialog.returnValue = '';
        dialog.showModal();
    });
});
if (dialog) {
    // кнопка «Подтвердить» закрывает окно с value="ok"
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'ok') pendingForm.requestSubmit();
        pendingForm = null;
    });
}

// Загрузка: у нажатой кнопки крутится значок, пока сервер отвечает
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || event.target.method !== 'post') return; // окно подтверждения еще открыто
    const button = event.submitter || event.target.querySelector('[type="submit"]');
    if (button) button.setAttribute('aria-busy', 'true');
});
// «Назад» в браузере возвращает страницу из памяти — убрать значок
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[aria-busy]').forEach((button) => button.removeAttribute('aria-busy'));
});

// Слайдер: кнопки и автосмена, листание — на CSS
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-slider-track]');
    const count = track.children.length;
    const go = (step) => {
        const index = Math.round(track.scrollLeft / track.clientWidth);
        const next = (index + step + count) % count;
        track.scrollTo({ left: next * track.clientWidth });
    };
    slider.querySelector('[data-slider-prev]').addEventListener('click', () => go(-1));
    slider.querySelector('[data-slider-next]').addEventListener('click', () => go(1));
    setInterval(() => go(1), Number(slider.dataset.interval) || 3000);
});

// Маска телефона: <input data-mask="+7(999)-999-99-99">, 9 — цифра
document.querySelectorAll('input[data-mask]').forEach((input) => {
    const mask = input.dataset.mask;
    const head = mask.slice(0, mask.indexOf('9'));  // начало маски, например +7(
    const prefix = head.replace(/\D/g, '');         // его цифры, например 7
    input.addEventListener('input', () => {
        let digits = input.value.replace(/\D/g, '');
        if (!input.value.startsWith(head) && /^[78]/.test(digits)) {
            digits = digits.slice(1);                 // набрали 8 или 7 в начале номера
        } else if (prefix && digits.startsWith(prefix)) {
            digits = digits.slice(prefix.length);
        }
        let out = '';
        let i = 0;
        for (const ch of mask) {
            if (i >= digits.length) break;
            out += ch === '9' ? digits[i++] : ch;
        }
        input.value = out;
    });
});

// «Иная услуга»: чекбокс прячет список и открывает поле для своего варианта
document.querySelectorAll('[data-other]').forEach((box) => {
    const list = document.querySelector(box.dataset.other);
    const text = document.querySelector(box.dataset.otherText);
    const sync = () => {
        list.hidden = box.checked;
        text.hidden = !box.checked;
    };
    box.addEventListener('change', sync);
    sync();
});

// Админка: поле причины видно только у статуса с причиной
document.querySelectorAll('select[data-reason]').forEach((select) => {
    const reason = select.form.querySelector('[name="reason"]');
    if (!reason) return;
    select.addEventListener('change', () => {
        reason.hidden = select.value !== select.dataset.reason;
    });
});
