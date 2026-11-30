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
