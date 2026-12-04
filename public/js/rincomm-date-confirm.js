(() => {
    const pad = number => String(number).padStart(2, '0');
    const dateKey = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const monthLabel = new Intl.DateTimeFormat('en-PH', { month: 'long', year: 'numeric' });
    const dayLabel = new Intl.DateTimeFormat('en-PH', { dateStyle: 'full' });

    const installedFields = new WeakSet();

    function install() {
        if (!HTMLDialogElement.prototype.showModal) return;

        const style = document.createElement('style');
        style.textContent = `
            .rin-picker-field::-webkit-calendar-picker-indicator { pointer-events:none }
            .rin-picker-field { cursor:pointer }
            dialog.rin-picker { position:fixed; inset:0; margin:auto; padding:0; width:min(620px,calc(100% - 24px)); max-height:calc(100% - 24px); overflow:auto; border:1px solid #b7c6cb; border-radius:12px!important; background:#fff; color:#15252c }
            .dark dialog.rin-picker { background:#171f27; color:#f4f7f8; border-color:#4b5c66 }
            .rin-picker::backdrop { background:rgb(10 25 33 / 55%) }
            .rin-picker header { padding:16px 22px; background:#007778; color:white; font-size:1.15rem; font-weight:700 }
            .rin-picker form { padding:20px }
            .rin-picker article { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:16px; align-items:start }
            .rin-picker article:has([hidden]) { grid-template-columns:1fr }
            .rin-picker [hidden] { display:none!important }
            .rin-picker section { padding:10px; border:1px solid #97aab3; border-radius:8px!important }
            .rin-picker nav,.rin-picker footer { display:flex; align-items:center; justify-content:space-between; gap:8px }
            .rin-picker .days { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:3px; text-align:center; margin:10px 0 }
            .rin-picker .days span { font-size:.75rem }
            .rin-picker button,.rin-picker select { min-height:36px; border:1px solid #8ca2ad; border-radius:5px!important; padding:4px 8px }
            .rin-picker .days button { padding:2px; border-color:transparent; width:100% }
            .rin-picker .days button:hover { outline:1px solid #008080 }
            .rin-picker button[aria-pressed=true],.rin-picker button[type=submit] { background:#007778; color:white }
            .rin-picker footer { justify-content:flex-end; margin-top:16px }
            .rin-picker footer button { padding-inline:18px }
            .rin-picker output { display:block; margin-bottom:12px; font-weight:600 }
            .rin-picker [role=alert] { margin-top:10px }
            @media(max-width:540px) { .rin-picker article { grid-template-columns:1fr } }
        `;
                if (!document.getElementById('rin-picker-styles')) {
            style.id = 'rin-picker-styles';
            document.head.append(style);
        }

        for (const input of document.querySelectorAll('input[type=date],input[type=time],input[type=datetime-local]')) {
            if (input.disabled || input.readOnly || installedFields.has(input)) continue;
            installedFields.add(input);
            input.classList.add('rin-picker-field');

            const type = input.type;
            const title = { date: 'Choose date', time: 'Choose time', 'datetime-local': 'Choose date and time' }[type];
            const opener = document.createElement('button');
            opener.type = 'button';
            opener.className = 'mt-1 rounded border px-3 py-2 text-sm';
            opener.textContent = title;
            input.insertAdjacentElement('afterend', opener);
            opener.addEventListener('click', () => openPicker(input, opener, title));
            input.addEventListener('click', event => {
                event.preventDefault();
                if (!input.disabled && !input.readOnly) openPicker(input, input, title);
            });
        }
    }

    function openPicker(input, opener, title) {
        if (document.querySelector('dialog.rin-picker[open]')) return;

        const hasDate = input.type !== 'time';
        const hasTime = input.type !== 'date';
        const now = new Date();
        let chosenDate = hasDate ? input.value.split('T')[0] : '';
        const selectedTime = hasTime ? input.value.split('T').at(-1) : '';
        const [startHour, startMinute, startSecond] = selectedTime.split(':');
        const initialHour = startHour === undefined || startHour === '' ? now.getHours() : Number(startHour);
        const initialMonth = chosenDate ? new Date(chosenDate + 'T12:00:00') : now;
        const month = new Date(initialMonth.getFullYear(), initialMonth.getMonth(), 1);
        const dialog = document.createElement('dialog');
        dialog.className = 'rin-picker';
        dialog.setAttribute('aria-label', title);
        dialog.innerHTML = `
            <header></header>
            <form>
                <output></output>
                <article>
                    <section data-calendar>
                        <nav>
                            <button type="button" data-prev aria-label="Previous month">‹</button>
                            <strong aria-live="polite" data-month></strong>
                            <button type="button" data-next aria-label="Next month">›</button>
                        </nav>
                        <div class="days"></div>
                        <button type="button" data-today>Today</button>
                    </section>
                    <section data-time>
                        <strong>Time</strong>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <select aria-label="Hour" data-hour></select>
                            <select aria-label="Minute" data-minute></select>
                            <select aria-label="AM or PM" data-period><option>AM</option><option>PM</option></select>
                        </div>
                    </section>
                </article>
                <p role="alert"></p>
                <footer>
                    <button type="button" data-clear>Clear</button>
                    <button type="button" data-cancel>Cancel</button>
                    <button type="submit">Apply</button>
                </footer>
            </form>`;
        const item = selector => dialog.querySelector(selector);
        item('header').textContent = 'Rincomm  |  ' + title;
        item('[data-calendar]').hidden = !hasDate;
        item('[data-time]').hidden = !hasTime;
        item('[data-clear]').hidden = input.required;

        const hour = item('[data-hour]');
        const minute = item('[data-minute]');
        const period = item('[data-period]');
        for (let n = 1; n <= 12; n++) hour.add(new Option(pad(n), n));
        for (let n = 0; n < 60; n++) minute.add(new Option(pad(n), n));
        hour.value = initialHour % 12 || 12;
        minute.value = Number(startMinute ?? now.getMinutes());
        period.value = initialHour < 12 ? 'AM' : 'PM';

        function preview() {
            const dateText = hasDate ? (chosenDate || 'Select a date') : '';
            const timeText = hasTime ? `${hour.value}:${pad(minute.value)} ${period.value}` : '';
            item('output').textContent = [dateText, timeText].filter(Boolean).join(' · ');
        }

        function renderCalendar() {
            const grid = item('.days');
            grid.replaceChildren();
            item('[data-month]').textContent = monthLabel.format(month);
            for (const weekday of ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']) {
                const label = document.createElement('span');
                label.textContent = weekday;
                grid.append(label);
            }
            for (let blank = 0; blank < month.getDay(); blank++) grid.append(document.createElement('span'));
            const last = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
            for (let day = 1; day <= last; day++) {
                const date = new Date(month.getFullYear(), month.getMonth(), day);
                const value = dateKey(date);
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = day;
                button.setAttribute('aria-label', dayLabel.format(date));
                button.setAttribute('aria-pressed', String(value === chosenDate));
                button.addEventListener('click', () => {
                    chosenDate = value;
                    grid.querySelector('[aria-pressed=true]')?.setAttribute('aria-pressed', 'false');
                    button.setAttribute('aria-pressed', 'true');
                    preview();
                });
                grid.append(button);
            }
        }

        function apply(value) {
            const check = input.cloneNode();
            check.value = value;
            if ((value && !check.value) || !check.checkValidity()) {
                item('[role=alert]').textContent = check.validationMessage || 'Choose a valid date and time.';
                return;
            }
            input.value = check.value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            dialog.close();
        }

        item('[data-prev]').onclick = () => { month.setMonth(month.getMonth() - 1); renderCalendar(); };
        item('[data-next]').onclick = () => { month.setMonth(month.getMonth() + 1); renderCalendar(); };
        item('[data-today]').onclick = () => {
            chosenDate = dateKey(now);
            month.setFullYear(now.getFullYear(), now.getMonth(), 1);
            renderCalendar();
            preview();
        };
        for (const select of [hour, minute, period]) select.addEventListener('change', preview);
        item('[data-clear]').onclick = () => apply('');
        item('[data-cancel]').onclick = () => dialog.close();

        item('form').addEventListener('submit', event => {
            event.preventDefault();
            if (hasDate && !chosenDate) {
                item('[role=alert]').textContent = 'Choose a date before clicking Apply.';
                return;
            }
            const hours = Number(hour.value) % 12 + (period.value === 'PM' ? 12 : 0);
            const time = `${pad(hours)}:${pad(minute.value)}${startSecond ? ':' + startSecond : ''}`;
            apply(input.type === 'datetime-local' ? `${chosenDate}T${time}` : (hasDate ? chosenDate : time));
        });
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Escape') event.stopPropagation();
        });
        dialog.addEventListener('close', () => {
            dialog.remove();
            opener.focus();
        }, { once: true });

        if (hasDate) renderCalendar();
        preview();
        document.body.append(dialog);
        dialog.showModal();
    }

    function observeDateFields() {
        install();
        const selector = 'input[type=date],input[type=time],input[type=datetime-local]';
        const observer = new MutationObserver(records => {
            const changed = records.some(record =>
                record.type === 'attributes'
                    ? record.target.matches(selector)
                    : Array.from(record.addedNodes).some(node =>
                        node instanceof Element &&
                        (node.matches(selector) || node.querySelector(selector))
                    )
            );
            if (changed) install();
        });
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['type', 'disabled', 'readonly']
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observeDateFields, { once: true });
    } else {
        observeDateFields();
    }
})();