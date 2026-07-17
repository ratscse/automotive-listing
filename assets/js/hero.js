/**
 * Final Gear Auto — Hero Slider (vanilla, dependency-free).
 * Autoplay (pauses on hover / off-screen), arrows, dots, keyboard, swipe,
 * and prefers-reduced-motion awareness.
 */
(function () {
    'use strict';

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initHero(root) {
        if (root.dataset.fgInit) return;
        root.dataset.fgInit = '1';

        var slides = [].slice.call(root.querySelectorAll('.fg-hero__slide'));
        var dots = [].slice.call(root.querySelectorAll('.fg-hero__dot'));
        if (slides.length === 0) return;

        var idx = Math.max(0, slides.findIndex(function (s) { return s.classList.contains('is-active'); }));
        var autoplay = root.dataset.autoplay === '1' && slides.length > 1 && !reduce;
        var speed = parseInt(root.dataset.speed, 10) || 5000;
        var timer = null;
        var videos = [].slice.call(root.querySelectorAll('video'));
        var embeds = [].slice.call(root.querySelectorAll('.fg-hero__embed iframe'));
        var visible = true;

        function stopAllMedia() {
            videos.forEach(function (v) { try { v.pause(); } catch (e) {} });
            // Unload inactive embeds (stops YouTube/Vimeo playback + network use).
            embeds.forEach(function (f) { if (f.getAttribute('src')) f.removeAttribute('src'); });
        }
        function syncMedia() {
            stopAllMedia();
            if (reduce || !visible) return;
            var active = slides[idx];
            var v = active.querySelector('video');
            if (v) { var p = v.play(); if (p && p.catch) p.catch(function () {}); }
            var f = active.querySelector('.fg-hero__embed iframe');
            if (f && f.dataset.src) f.setAttribute('src', f.dataset.src);
        }

        function show(n) {
            slides[idx].classList.remove('is-active');
            slides[idx].setAttribute('aria-hidden', 'true');
            if (dots[idx]) dots[idx].classList.remove('is-active');

            idx = (n + slides.length) % slides.length;

            slides[idx].classList.add('is-active');
            slides[idx].setAttribute('aria-hidden', 'false');
            if (dots[idx]) dots[idx].classList.add('is-active');

            syncMedia();
        }
        function next() { show(idx + 1); }
        function prev() { show(idx - 1); }

        function start() {
            if (!autoplay) return;
            stop();
            timer = window.setInterval(next, speed);
        }
        function stop() {
            if (timer) { window.clearInterval(timer); timer = null; }
        }
        function restart() { stop(); start(); }

        var nextBtn = root.querySelector('.fg-hero__arrow--next');
        var prevBtn = root.querySelector('.fg-hero__arrow--prev');
        if (nextBtn) nextBtn.addEventListener('click', function () { next(); restart(); });
        if (prevBtn) prevBtn.addEventListener('click', function () { prev(); restart(); });

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { show(i); restart(); });
        });

        // Pause on hover / focus
        root.addEventListener('mouseenter', stop);
        root.addEventListener('mouseleave', start);
        root.addEventListener('focusin', stop);
        root.addEventListener('focusout', start);

        // Keyboard (when slider is focused)
        root.setAttribute('tabindex', '0');
        root.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { next(); restart(); }
            else if (e.key === 'ArrowLeft') { prev(); restart(); }
        });

        // Touch swipe
        var x0 = null;
        root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
        root.addEventListener('touchend', function (e) {
            if (x0 === null) return;
            var dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 40) { (dx < 0 ? next : prev)(); restart(); }
            x0 = null;
        }, { passive: true });

        // Only autoplay while visible (saves CPU/battery)
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    visible = en.isIntersecting;
                    if (visible) { start(); syncMedia(); }
                    else { stop(); stopAllMedia(); }
                });
            }, { threshold: 0.25 });
            io.observe(root);
        } else {
            start();
            syncMedia();
        }
    }

    function boot() {
        [].forEach.call(document.querySelectorAll('.fg-hero'), initHero);
    }

    if (document.readyState !== 'loading') boot();
    else document.addEventListener('DOMContentLoaded', boot);
})();
