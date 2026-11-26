// EquipTrack toast notifications (styles: public/css/toast.css).
//
//   EquipToast.show(title, message, type)   type: 'success' | 'error' | 'warning' | 'info'
//
// Toasts stack in the bottom-right corner above every modal form, up to three
// at a time (newest closest to the bottom edge). While an open form or the
// confirmation window would be covered by them (their Save / Cancel buttons
// sit at the bottom), the stack moves to the bottom-left, over the dimmed
// background instead. Each one closes by itself (errors stay longer),
// waits while the mouse is over it, and has a close button. Screen readers
// announce them. The pages keep calling their usual showNotification(); the
// shared shell (admin-shell.js) hands those calls to this file when it is
// loaded.
(function () {
    'use strict';

    const MAX_VISIBLE = 3;

    const TYPES = {
        success: { icon: 'fa-circle-check', duration: 4500 },
        error: { icon: 'fa-circle-xmark', duration: 7000 },
        warning: { icon: 'fa-triangle-exclamation', duration: 6000 },
        info: { icon: 'fa-circle-info', duration: 5000 },
    };

    // Open windows the toasts must not cover: modal forms, the confirmation
    // window (partials/confirm-dialog) and My Penalties' Submit Proof window.
    const OPEN_WINDOWS = '.modal-overlay.show > *, .et-confirm:not([hidden]) .et-confirm-box, .pp-modal:not([hidden]) .pp-modal-card';

    let stack = null;
    let watcher = null;

    function overlaps(a, b) {
        return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
    }

    const MIN_SIDE_WIDTH = 260; // narrowest a toast may get to fit beside a window
    const EDGE = 24;            // gap to the screen edge (toast.css)
    const GAP = 16;             // gap kept to the window

    function visibleRects(elements) {
        return elements
            .map(el => el.getBoundingClientRect())
            .filter(r => r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < window.innerHeight);
    }

    // Bottom-right as usual. While a form or the confirmation window is open:
    //  1. beside it (right, then left), narrowed to the free space when needed;
    //  2. otherwise over it, in the corner that covers none of its buttons or fields;
    //  3. otherwise the usual corner.
    function place() {
        if (!stack) return;
        stack.classList.remove('is-left');
        stack.style.width = '';
        if (!stack.children.length || window.innerWidth <= 640) return; // phones: full width (toast.css)

        const openWindows = Array.from(document.querySelectorAll(OPEN_WINDOWS));
        const windows = visibleRects(openWindows);
        if (!windows.length) return;
        const controls = visibleRects(openWindows.flatMap(w =>
            Array.from(w.querySelectorAll('button, input, select, textarea, a[href], [role="button"]'))));

        const hits = list => {
            const s = stack.getBoundingClientRect();
            return list.some(r => overlaps(s, r));
        };
        const trySide = (left, free) => {
            stack.classList.toggle('is-left', left);
            stack.style.width = free >= MIN_SIDE_WIDTH ? Math.min(380, free) + 'px' : '';
            if (free >= MIN_SIDE_WIDTH && !hits(windows)) return true;
            stack.classList.remove('is-left');
            stack.style.width = '';
            return false;
        };

        const rightFree = window.innerWidth - Math.max(...windows.map(w => w.right)) - EDGE - GAP;
        const leftFree = Math.min(...windows.map(w => w.left)) - EDGE - GAP;
        if (trySide(false, rightFree) || trySide(true, leftFree)) return;

        if (!hits(controls)) return;
        stack.classList.add('is-left');
        if (!hits(controls)) return;
        stack.classList.remove('is-left');
    }

    // While toasts are showing, follow windows opening, closing or resizing.
    function watch() {
        if (watcher) return;
        watcher = setInterval(() => {
            if (!stack || !stack.children.length) {
                clearInterval(watcher);
                watcher = null;
                return;
            }
            place();
        }, 300);
    }

    function getStack() {
        if (stack && document.body.contains(stack)) return stack;
        stack = document.createElement('div');
        stack.className = 'et-toast-stack';
        stack.setAttribute('role', 'region');
        stack.setAttribute('aria-label', 'Notifications');
        document.body.appendChild(stack);
        return stack;
    }

    function dismiss(toast) {
        if (!toast || toast.dataset.leaving) return;
        toast.dataset.leaving = '1';
        clearTimeout(toast._etTimer);
        toast.classList.remove('is-visible');
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 220);
    }

    // Starts (or resumes) the countdown with the time left.
    function startTimer(toast) {
        clearTimeout(toast._etTimer);
        toast._etStarted = Date.now();
        toast._etTimer = setTimeout(() => dismiss(toast), toast._etRemaining);
    }

    function pauseTimer(toast) {
        if (toast.dataset.leaving) return;
        clearTimeout(toast._etTimer);
        toast._etRemaining = Math.max(800, toast._etRemaining - (Date.now() - toast._etStarted));
    }

    function show(title, message, type) {
        const kind = TYPES[type] ? type : 'success';
        const settings = TYPES[kind];
        const container = getStack();
        const text = String(message ?? '');
        const heading = String(title ?? '');

        // The same message again: restart its countdown instead of stacking a copy.
        const same = Array.from(container.children).find(t =>
            !t.dataset.leaving && t.dataset.kind === kind && t.dataset.title === heading && t.dataset.message === text);
        if (same) {
            same._etRemaining = settings.duration;
            const bar = same.querySelector('.et-toast__bar');
            if (bar) {
                bar.style.animation = 'none';
                void bar.offsetWidth; // restart the countdown bar
                bar.style.animation = '';
            }
            startTimer(same);
            return same;
        }

        const toast = document.createElement('div');
        toast.className = 'et-toast et-toast--' + kind;
        toast.dataset.kind = kind;
        toast.dataset.title = heading;
        toast.dataset.message = text;
        // Errors and warnings are announced at once; the rest politely.
        toast.setAttribute('role', kind === 'error' || kind === 'warning' ? 'alert' : 'status');
        toast.setAttribute('aria-live', kind === 'error' || kind === 'warning' ? 'assertive' : 'polite');
        toast.style.setProperty('--et-duration', settings.duration + 'ms');

        const icon = document.createElement('div');
        icon.className = 'et-toast__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = '<i class="fa-solid ' + settings.icon + '"></i>';

        const body = document.createElement('div');
        body.className = 'et-toast__body';
        if (heading) {
            const t = document.createElement('span');
            t.className = 'et-toast__title';
            t.textContent = heading;
            body.appendChild(t);
        }
        if (text) {
            const m = document.createElement('span');
            m.className = 'et-toast__message';
            m.textContent = text;
            body.appendChild(m);
        }

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'et-toast__close';
        close.setAttribute('aria-label', 'Close notification');
        close.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
        close.addEventListener('click', () => dismiss(toast));

        const bar = document.createElement('div');
        bar.className = 'et-toast__bar';
        bar.setAttribute('aria-hidden', 'true');

        toast.append(icon, body, close, bar);

        // Wait while the mouse is over the toast (or the close button has focus).
        toast.addEventListener('mouseenter', () => pauseTimer(toast));
        toast.addEventListener('mouseleave', () => { if (!toast.dataset.leaving) startTimer(toast); });
        toast.addEventListener('focusin', () => pauseTimer(toast));
        toast.addEventListener('focusout', () => { if (!toast.dataset.leaving) startTimer(toast); });

        // Newest first in the stack (shown closest to the bottom edge); keep at
        // most MAX_VISIBLE, or one on phones, where the full-width stack sits
        // over the bottom of the screen.
        container.prepend(toast);
        const limit = window.innerWidth <= 640 ? 1 : MAX_VISIBLE;
        const live = Array.from(container.children).filter(t => !t.dataset.leaving);
        live.slice(limit).forEach(dismiss);

        place();
        watch();
        requestAnimationFrame(() => toast.classList.add('is-visible'));

        toast._etRemaining = settings.duration;
        startTimer(toast);
        return toast;
    }

    window.EquipToast = { show, dismiss };
})();
