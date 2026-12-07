/**
 * Hero Slider - Dandra
 */

(function() {
    'use strict';

    const slides = document.getElementById('slides');
    const dots = [...document.querySelectorAll('.slider-dot')];
    const total = dots.length;
    let current = 0;
    let timer;

    if (!slides || !dots.length) return;

    /**
     * Mostrar slide específico
     */
    function showSlide(index) {
        current = (index + total) % total;
        slides.style.transform = `translateX(-${current * 100}%)`;

        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === current);
        });
    }

    /**
     * Reiniciar timer
     */
    function restartTimer() {
        clearInterval(timer);
        timer = setInterval(() => showSlide(current + 1), 5500);
    }

    /**
     * Event listeners
     */
    document.getElementById('prev')?.addEventListener('click', () => {
        showSlide(current - 1);
        restartTimer();
    });

    document.getElementById('next')?.addEventListener('click', () => {
        showSlide(current + 1);
        restartTimer();
    });

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            restartTimer();
        });
    });

    // Iniciar auto-play
    restartTimer();

    // Pause on hover (opcional)
    const slider = document.getElementById('slider');
    slider?.addEventListener('mouseenter', () => clearInterval(timer));
    slider?.addEventListener('mouseleave', () => restartTimer());

})();
