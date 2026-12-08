export default function initDashboard() {
    const page = document.querySelector('.dashboard');
    if (!page) return;

    const hero = page.querySelector('.dashboard-hero');
    const slides = Array.from(page.querySelectorAll('.hero-slide'));
    const dots = Array.from(page.querySelectorAll('[data-hero-dot]'));
    const prevBtn = page.querySelector('[data-hero-prev]');
    const nextBtn = page.querySelector('[data-hero-next]');

    if (slides.length <= 1) return;

    let currentIndex = 0;
    let autoplayTimer = null;

    function showSlide(index) {
        const normalized = (index + slides.length) % slides.length;
        currentIndex = normalized;

        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === normalized);
        });

        dots.forEach((dot, i) => {
            const isActive = i === normalized;
            dot.classList.toggle('active', isActive);
            dot.setAttribute('aria-pressed', String(isActive));
        });
    }

    function nextSlide() {
        showSlide(currentIndex + 1);
    }

    function prevSlide() {
        showSlide(currentIndex - 1);
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    function startAutoplay() {
        stopAutoplay();
        autoplayTimer = setInterval(nextSlide, 7000);
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', (e) => {
            e.preventDefault();
            prevSlide();
            startAutoplay();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', (e) => {
            e.preventDefault();
            nextSlide();
            startAutoplay();
        });
    }

    dots.forEach((dot) => {
        dot.addEventListener('click', (e) => {
            e.preventDefault();
            const targetIndex = Number(dot.dataset.heroDot);
            if (!Number.isNaN(targetIndex)) {
                showSlide(targetIndex);
                startAutoplay();
            }
        });
    });

    if (hero) {
        hero.addEventListener('mouseenter', stopAutoplay);
        hero.addEventListener('mouseleave', startAutoplay);
        hero.addEventListener('focusin', stopAutoplay);
        hero.addEventListener('focusout', startAutoplay);

        let touchStartX = 0;
        let touchStartY = 0;

        hero.addEventListener('touchstart', (e) => {
            if (e.touches.length !== 1) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }, { passive: true });

        hero.addEventListener('touchend', (e) => {
            if (e.changedTouches.length !== 1) return;
            const deltaX = e.changedTouches[0].clientX - touchStartX;
            const deltaY = e.changedTouches[0].clientY - touchStartY;

            if (Math.abs(deltaX) > 45 && Math.abs(deltaX) > Math.abs(deltaY)) {
                if (deltaX < 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
                startAutoplay();
            }
        }, { passive: true });
    }

    startAutoplay();
}
