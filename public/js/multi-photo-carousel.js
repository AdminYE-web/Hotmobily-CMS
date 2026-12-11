document.querySelectorAll('[data-multi-photo-carousel]').forEach(carousel => {
    const controls = carousel.querySelector('[data-multi-photo-controls]');
    if (!controls) return;

    const slides = Array.from(carousel.querySelectorAll('[data-multi-photo-slide]'));
    const dots = Array.from(controls.querySelectorAll('[data-multi-photo-dot]'));
    let current = 0;
    let touchStart = null;

    function show(index) {
        const next = (index + slides.length) % slides.length;
        if (next === current) return;

        const moveFocus = document.activeElement === slides[current];
        slides[current].hidden = true;
        dots[current].removeAttribute('aria-current');
        slides[next].hidden = false;
        dots[next].setAttribute('aria-current', 'true');
        current = next;
        if (moveFocus) slides[current].focus({ preventScroll: true });
    }

    controls.addEventListener('click', event => {
        const step = event.target.closest('[data-multi-photo-step]');
        const dot = event.target.closest('[data-multi-photo-dot]');
        if (step) show(current + Number(step.dataset.multiPhotoStep));
        if (dot) show(Number(dot.dataset.multiPhotoDot));
    });

    carousel.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        show(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });

    carousel.addEventListener('touchstart', event => {
        const touch = event.touches[0];
        touchStart = event.touches.length === 1 ? touch : null;
    }, { passive: true });

    carousel.addEventListener('touchend', event => {
        if (!touchStart) return;
        const end = event.changedTouches[0];
        const x = end.clientX - touchStart.clientX;
        const y = end.clientY - touchStart.clientY;
        touchStart = null;
        if (Math.abs(x) < 40 || Math.abs(x) <= Math.abs(y)) return;

        if (event.cancelable) event.preventDefault();
        show(current + (x > 0 ? -1 : 1));
    });

    carousel.addEventListener('touchcancel', () => { touchStart = null; });
    controls.hidden = false;
});
