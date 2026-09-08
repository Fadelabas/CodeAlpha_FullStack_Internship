// One slideshow per section; no timer for a single image or reduced motion.
document.querySelectorAll('[data-bean-moment]').forEach(section => {
    const slides = [...section.querySelectorAll('[data-story-slide]')];
    const pause = section.querySelector('[data-story-pause]');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0, timer, visible = false, paused = false, pending = false;
    const show = async next => {
        if (pending || !slides[next]) return;
        pending = true;
        try {
            const image = slides[next];
            if (image.dataset.src) { image.src = image.dataset.src; delete image.dataset.src; }
            image.loading = 'eager';
            await image.decode();
            slides[index].classList.remove('is-active');
            slides[index].setAttribute('aria-hidden', 'true');
            index = next;
            image.classList.add('is-active');
            image.setAttribute('aria-hidden', 'false');
        } catch { /* Keep the current image if the next upload cannot load. */ }
        finally { pending = false; }
    };
    const sync = () => {
        clearInterval(timer);
        if (slides.length > 1 && visible && !document.hidden && !motion.matches && !paused) {
            // Next photograph is requested only when its turn arrives.
            timer = setInterval(() => show((index + 1) % slides.length), 2000);
        }
        if (pause) {
            pause.textContent = paused || motion.matches ? 'Play images' : 'Pause images';
            pause.setAttribute('aria-pressed', String(paused));
            pause.disabled = motion.matches;
        }
    };
    pause?.addEventListener('click', () => { paused = !paused; sync(); });
    section.addEventListener('focusin', event => { if (event.target !== pause) { paused = true; sync(); } });
    const observer = new IntersectionObserver(entries => {
        visible = entries[0].isIntersecting;
        sync();
    }, { threshold: 0.1 });
    observer.observe(section);
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    addEventListener('pagehide', () => clearInterval(timer));
    addEventListener('pageshow', sync);
    sync();
});
