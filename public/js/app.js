// ClinicQ: small progressive enhancements. The site still works without JavaScript.

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * Rolling queue numbers, like the counter on a ticket machine.
 * ClinicQ.roll(el, 9) shows "009"; calling it again with 10 rolls each digit to "010".
 * Milestone 2 uses this for the live Now Serving number.
 */
const ClinicQ = {
    roll(el, value) {
        const pad = Number(el.dataset.rollPad || 3);
        const text = String(value).padStart(pad, '0');

        if (!el.querySelector('.roll')) {
            el.textContent = '';
            const roll = document.createElement('span');
            roll.className = 'roll';
            roll.setAttribute('aria-hidden', 'true');
            for (let i = 0; i < pad; i++) {
                const digit = document.createElement('span');
                digit.className = 'roll-digit';
                const strip = document.createElement('span');
                strip.className = 'roll-strip';
                for (let n = 0; n <= 9; n++) {
                    const cell = document.createElement('span');
                    cell.textContent = n;
                    strip.appendChild(cell);
                }
                digit.appendChild(strip);
                roll.appendChild(digit);
            }
            const spoken = document.createElement('span');
            spoken.className = 'visually-hidden roll-spoken';
            el.append(roll, spoken);
        }

        el.querySelectorAll('.roll-strip').forEach((strip, i) => {
            strip.style.transform = `translateY(-${Number(text[i])}em)`;
        });
        el.querySelector('.roll-spoken').textContent = text;
    },
};
window.ClinicQ = ClinicQ;

const pad3 = (n) => String(n).padStart(3, '0');

/**
 * Show a queue number in el: roll the digits to it, or show emptyText when there is none.
 * Only changes that actually happened animate; the first paint comes from the server.
 */
function showNumber(el, value, emptyText) {
    const before = el.dataset.value ?? (/^\d+$/.test(el.textContent.trim()) ? String(Number(el.textContent)) : '');
    const after = value == null ? '' : String(value);
    if (before === after) return;
    el.dataset.value = after;

    el.classList.toggle('is-empty', after === '');
    if (after === '') {
        el.textContent = emptyText;
        return;
    }
    if (reduceMotion.matches) {
        el.textContent = pad3(after);
        return;
    }
    if (!el.querySelector('.roll')) {
        // Build the roller at the old number first (no animation), then roll to the new one.
        ClinicQ.roll(el, before === '' ? 0 : before);
        void el.offsetHeight;
    }
    ClinicQ.roll(el, after);
}

/** Ask url for fresh JSON every 5 seconds while the page is visible, and hand it to apply(). */
function poll(url, apply) {
    let timer;
    const tick = async () => {
        clearTimeout(timer);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.ok) apply(await response.json());
        } catch {
            // Offline for a moment or logged out: keep the last numbers and try again later.
        }
        if (!document.hidden) timer = setTimeout(tick, 5000);
    };
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else tick();
    });
    timer = setTimeout(tick, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
    // After a failed form submit, move focus to the error box so screen readers announce it.
    const errors = document.getElementById('form-errors');
    if (errors) errors.focus();

    // "Are you sure?" before forms that undo something (for example cancelling a check-up).
    // Without JavaScript the form still works; it just skips the question.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    // Show / hide password buttons (helps older patients check what they typed).
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.textContent = showing ? 'Show' : 'Hide';
            button.setAttribute('aria-pressed', String(!showing));
        });
    });

    // Patient ticket: Now serving, Your number, and the "coming up" message.
    const ticket = document.querySelector('[data-live-ticket]');
    if (ticket) {
        poll(ticket.dataset.liveTicket, (data) => {
            showNumber(ticket.querySelector('[data-ticket-serving]'), data.serving, 'None yet');
            showNumber(ticket.querySelector('[data-ticket-mine]'), data.mine?.number, 'None yet');
            const message = ticket.querySelector('[data-ticket-message]');
            if (data.mine && message.textContent !== data.mine.message) message.textContent = data.mine.message;
            const close = data.mine && (data.mine.status === 'serving' || (data.mine.ahead !== null && data.mine.ahead <= 3));
            ticket.classList.toggle('is-close', Boolean(close));
        });
    }

    // Waiting-room board: the big number and the next few.
    const board = document.querySelector('[data-live-board]');
    if (board) {
        poll(board.dataset.liveBoard, (data) => {
            showNumber(board.querySelector('[data-board-serving]'), data.serving, '---');
            const list = board.querySelector('[data-board-next]');
            const items = data.next.length
                ? data.next.map((n) => `<li>${pad3(n)}</li>`).join('')
                : '<li class="is-empty">No one waiting</li>';
            if (list.innerHTML.replace(/\s/g, '') !== items.replace(/\s/g, '')) list.innerHTML = items;
        });
    }

    // Demo counters (home page): tick from data-roll-from up to data-roll-to once, when seen.
    // The final number is already in the HTML, so nothing is lost without JavaScript or with reduced motion.
    const demos = document.querySelectorAll('[data-roll-from]');
    if (!demos.length || reduceMotion.matches || !('IntersectionObserver' in window)) return;

    const play = (el) => {
        let n = Number(el.dataset.rollFrom);
        const to = Number(el.dataset.rollTo);
        ClinicQ.roll(el, n);
        const tick = () => {
            if (n >= to) return;
            n += 1;
            ClinicQ.roll(el, n);
            setTimeout(tick, 600);
        };
        setTimeout(tick, 350);
    };

    const seen = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            seen.unobserve(entry.target);
            play(entry.target);
        });
    }, { threshold: 0.6 });

    demos.forEach((el) => seen.observe(el));
});
