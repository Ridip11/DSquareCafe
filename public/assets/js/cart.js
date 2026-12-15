/* =====================================================================
   D'Square Cafe: cart.js
   ---------------------------------------------------------------------
   REPAIRED IN 2026 from legacy/assets/cart.js (Capstone II).
   The 2023 file used jQuery and never worked: a missing semicolon made
   `$(document).ready(...)(function ($) {...})` throw a TypeError on load,
   and the $.Shop plugin was an empty skeleton. Its first block tried to
   build a list of menu categories (['Specials','Beverages','Desserts']);
   that list is now rendered by menu.php on the server.

   This version is plain JavaScript (no jQuery) and only enhances pages:
   everything works without it.
     - carousels (poster "Menu Items" and "Blog" sections): arrows + dots
     - quantity stepper on the product page
     - live line totals / subtotal preview on the cart page
   Prices shown by JavaScript are a preview only; the server recalculates
   every total from the database.
   ===================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    function formatCents(cents) {
        return '$ ' + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    /* ---- Carousels ---------------------------------------------------- */
    function initCarousel(root) {
        var track = root.querySelector('.carousel-track');
        var prev = root.querySelector('[data-prev]');
        var next = root.querySelector('[data-next]');
        var dotsBox = root.querySelector('[data-dots]');
        if (!track) { return; }
        var slides = Array.prototype.slice.call(track.children);
        if (slides.length === 0) { return; }

        function perView() {
            var first = slides[0].getBoundingClientRect().width || 1;
            return Math.max(1, Math.round(track.clientWidth / first));
        }
        function pageCount() { return Math.max(1, Math.ceil(slides.length / perView())); }
        function currentPage() {
            var step = slides[0].getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0);
            return Math.round(track.scrollLeft / (step * perView()));
        }
        function goTo(page) {
            var index = Math.min(slides.length - 1, Math.max(0, page * perView()));
            track.scrollTo({ left: slides[index].offsetLeft - track.offsetLeft, behavior: 'smooth' });
        }
        function renderDots() {
            if (!dotsBox) { return; }
            dotsBox.innerHTML = '';
            var pages = pageCount();
            if (pages < 2) { return; }
            for (var i = 0; i < pages; i++) {
                var b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', 'Show page ' + (i + 1) + ' of ' + pages);
                b.addEventListener('click', goTo.bind(null, i));
                dotsBox.appendChild(b);
            }
            update();
        }
        function update() {
            var page = currentPage();
            var pages = pageCount();
            if (dotsBox) {
                Array.prototype.forEach.call(dotsBox.children, function (d, i) {
                    d.setAttribute('aria-current', i === page ? 'true' : 'false');
                });
            }
            if (prev) { prev.disabled = page <= 0; }
            if (next) { next.disabled = page >= pages - 1; }
        }

        if (prev) { prev.addEventListener('click', function () { goTo(currentPage() - 1); }); }
        if (next) { next.addEventListener('click', function () { goTo(currentPage() + 1); }); }
        var timer;
        track.addEventListener('scroll', function () { clearTimeout(timer); timer = setTimeout(update, 60); });
        window.addEventListener('resize', renderDots);
        track.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { goTo(currentPage() + 1); }
            if (e.key === 'ArrowLeft') { goTo(currentPage() - 1); }
        });
        renderDots();
    }

    /* ---- Quantity stepper (product page) --------------------------------- */
    function initStepper(root) {
        var input = root.querySelector('input[type="number"]');
        Array.prototype.forEach.call(root.querySelectorAll('[data-step]'), function (btn) {
            btn.addEventListener('click', function () {
                var min = parseInt(input.min || '1', 10);
                var max = parseInt(input.max || '50', 10);
                var value = parseInt(input.value || '1', 10) || min;
                input.value = String(Math.min(max, Math.max(min, value + parseInt(btn.getAttribute('data-step'), 10))));
            });
        });
    }

    /* ---- Live cart preview (cart page) ----------------------------------- */
    function initCartPreview(form) {
        var inputs = form.querySelectorAll('input[data-unit-cents]');
        var subtotalEl = form.querySelector('[data-subtotal]');
        if (inputs.length === 0 || !subtotalEl) { return; }
        function recalc() {
            var subtotal = 0;
            Array.prototype.forEach.call(inputs, function (input) {
                var qty = Math.max(0, Math.min(parseInt(input.max || '50', 10), parseInt(input.value || '0', 10) || 0));
                var line = qty * parseInt(input.getAttribute('data-unit-cents'), 10);
                subtotal += line;
                var cell = input.closest('tr').querySelector('.line-total');
                if (cell) { cell.textContent = formatCents(line); }
            });
            subtotalEl.textContent = formatCents(subtotal);
        }
        Array.prototype.forEach.call(inputs, function (input) { input.addEventListener('input', recalc); });
    }

    document.addEventListener('DOMContentLoaded', function () {
        Array.prototype.forEach.call(document.querySelectorAll('[data-carousel]'), initCarousel);
        Array.prototype.forEach.call(document.querySelectorAll('[data-stepper]'), initStepper);
        var cartForm = document.querySelector('.cart form');
        if (cartForm) { initCartPreview(cartForm); }
    });
}());
