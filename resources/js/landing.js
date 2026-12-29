const landing = document.querySelector('[data-landing]');

if (landing) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.08 });

        landing.querySelectorAll('[data-reveal]').forEach((element) => {
            const siblings = [...element.parentElement.children].filter((child) => child.hasAttribute('data-reveal'));
            const delay = element.closest('.editorial-about')
                ? (element.classList.contains('editorial-feature') ? 160 + siblings.indexOf(element) * 80 : 0)
                : (siblings.indexOf(element) % 4) * 70;
            element.style.transitionDelay = `${delay}ms`;
            element.classList.add('will-reveal');
            observer.observe(element);
        });
    }

    const reviews = landing.querySelector('[data-reviews]');
    const quotes = JSON.parse(reviews.querySelector('[data-review-data]').textContent);
    const quote = reviews.querySelector('.editorial-quote');
    const image = reviews.querySelector('.editorial-review-image');
    const previous = reviews.querySelector('[data-review-prev]');
    const next = reviews.querySelector('[data-review-next]');
    let index = 0;
    let animation;
    let timer;
    let hovered = false;
    let focused = false;

    function showReview(direction) {
        index = (index + direction + quotes.length) % quotes.length;
        quote.querySelector('p').textContent = quotes[index].quote;
        quote.querySelector('footer').textContent = `— ${quotes[index].name}`;
        if (quotes[index].image) image.src = quotes[index].image;
        animation?.cancel();
        if (!reducedMotion.matches && quote.animate) {
            animation = quote.animate([
                { opacity: 0, transform: `translateX(${direction * 14}px)` },
                { opacity: 1, transform: 'translateX(0)' },
            ], { duration: 300, easing: 'ease-out' });
        }
    }

    previous.disabled = next.disabled = quotes.length < 2;
    function scheduleRotation() {
        window.clearTimeout(timer);
        quote.setAttribute('aria-live', reducedMotion.matches || focused ? 'polite' : 'off');
        if (quotes.length < 2 || reducedMotion.matches || hovered || focused || document.hidden) return;
        timer = window.setTimeout(() => {
            showReview(1);
            scheduleRotation();
        }, 5000);
    }

    function moveReview(direction) {
        quote.setAttribute('aria-live', 'polite');
        showReview(direction);
        scheduleRotation();
    }

    previous.addEventListener('click', () => moveReview(-1));
    next.addEventListener('click', () => moveReview(1));
    reviews.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'mouse') return;
        hovered = true;
        scheduleRotation();
    });
    reviews.addEventListener('pointerleave', (event) => {
        if (event.pointerType !== 'mouse') return;
        hovered = false;
        scheduleRotation();
    });
    reviews.addEventListener('focusin', () => {
        focused = true;
        scheduleRotation();
    });
    reviews.addEventListener('focusout', (event) => {
        if (reviews.contains(event.relatedTarget)) return;
        focused = false;
        scheduleRotation();
    });
    document.addEventListener('visibilitychange', scheduleRotation);
    reducedMotion.addEventListener('change', scheduleRotation);
    scheduleRotation();
}
