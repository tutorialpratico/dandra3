/**
 * Mobile Menu - Dandra
 */

(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {

        // Cria o overlay do menu mobile dinamicamente
        const nav = document.querySelector('.nav .nav-row');
        const menuToggle = document.querySelector('.menu-toggle');

        if (!nav || !menuToggle) return;

        // Cria overlay
        const overlay = document.createElement('div');
        overlay.className = 'mobile-nav-overlay';
        overlay.setAttribute('aria-hidden', 'true');
        overlay.innerHTML = `
            <div class="mobile-nav-overlay-backdrop"></div>
            <div class="mobile-nav-overlay-panel" role="dialog" aria-modal="true" aria-label="Menu">
                
                <nav class="mobile-nav-overlay-links" aria-label="Menu mobile">
                    ${nav.innerHTML}
                </nav>
            </div>
        `;
        document.body.appendChild(overlay);

        // Injeta CSS do overlay
        const style = document.createElement('style');
        style.textContent = `
            .mobile-nav-overlay { position: fixed; inset: 0; z-index: 100; visibility: hidden; }
            .mobile-nav-overlay.active { visibility: visible; }
            .mobile-nav-overlay-backdrop {
                position: absolute; inset: 0;
                background: rgba(33, 21, 24, 0.55);
                opacity: 0; transition: opacity 0.25s ease;
            }
            .mobile-nav-overlay.active .mobile-nav-overlay-backdrop { opacity: 1; }
            .mobile-nav-overlay-panel {
                position: absolute; top: 0; right: 0; bottom: 0;
                width: min(85vw, 340px);
                background: #fff; box-shadow: var(--shadow-lg);
                transform: translateX(100%); transition: transform 0.28s ease;
                display: flex; flex-direction: column;
            }
            .mobile-nav-overlay.active .mobile-nav-overlay-panel { transform: translateX(0); }
            .mobile-nav-overlay-header {
                display: flex; justify-content: space-between; align-items: center;
                padding: 16px 20px; border-bottom: 1px solid var(--line);
            }
            .mobile-nav-overlay-close {
                width: 36px; height: 36px; border: 1px solid var(--line);
                border-radius: 9px; background: #fff; font-size: 1.3rem;
                cursor: pointer; color: var(--ink);
            }
            .mobile-nav-overlay-close:hover { background: var(--soft); }
            .mobile-nav-overlay-links { padding: 20px; overflow-y: auto; }
            .mobile-nav-overlay-links a {
                display: block; padding: 13px 10px; border-radius: 10px;
                font-weight: 700; color: var(--ink); font-size: 0.95rem;
            }
            .mobile-nav-overlay-links a:hover { background: var(--primary-soft); color: var(--primary); }
            .mobile-nav-overlay-links .sub-menu { display: none; }
            body.menu-open { overflow: hidden; }
        `;
        document.head.appendChild(style);

        // Abrir/fechar
        const closeBtn = overlay.querySelector('.mobile-nav-overlay-close');
        const backdrop = overlay.querySelector('.mobile-nav-overlay-backdrop');

        menuToggle.addEventListener('click', function() {
            overlay.classList.add('active');
            document.body.classList.add('menu-open');
        });

        function closeMenu() {
            overlay.classList.remove('active');
            document.body.classList.remove('menu-open');
        }

        closeBtn?.addEventListener('click', closeMenu);
        backdrop?.addEventListener('click', closeMenu);

        // Fechar com ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeMenu();
        });

        // Fechar ao clicar em um link
        overlay.querySelectorAll('.mobile-nav-overlay-links a').forEach(link => {
            link.addEventListener('click', closeMenu);
        });

    });
})();

/* ========================================
   SUBMENUS — toque/clique no mobile
   1º toque abre o submenu, 2º navega
   ======================================== */
(function () {
    'use strict';

    function isMobileLayout() {
        return window.matchMedia('(max-width: 991px)').matches;
    }

    document.querySelectorAll('.nav-row .nav-link.has-children').forEach(function (link) {
        var submenu = link.parentElement.querySelector('.submenu');
        if (!submenu) return;

        link.addEventListener('click', function (e) {
            if (!isMobileLayout() && !window.matchMedia('(hover: none)').matches) {
                return; // Desktop com mouse: hover cuida da abertura
            }
            if (!submenu.classList.contains('is-open')) {
                e.preventDefault();
                // Fecha os demais
                document.querySelectorAll('.nav-row .submenu.is-open').forEach(function (other) {
                    if (other !== submenu) {
                        other.classList.remove('is-open');
                        other.setAttribute('aria-hidden', 'true');
                        var l = other.parentElement.querySelector('.nav-link');
                        if (l) l.setAttribute('aria-expanded', 'false');
                    }
                });
                submenu.classList.add('is-open');
                submenu.setAttribute('aria-hidden', 'false');
                link.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // Fecha submenus ao clicar fora
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-item')) {
            document.querySelectorAll('.nav-row .submenu.is-open').forEach(function (submenu) {
                submenu.classList.remove('is-open');
                submenu.setAttribute('aria-hidden', 'true');
                var l = submenu.parentElement.querySelector('.nav-link');
                if (l) l.setAttribute('aria-expanded', 'false');
            });
        }
    });

    // Esc fecha submenus (acessibilidade)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.nav-row .submenu.is-open').forEach(function (submenu) {
                submenu.classList.remove('is-open');
                submenu.setAttribute('aria-hidden', 'true');
                var l = submenu.parentElement.querySelector('.nav-link');
                if (l) {
                    l.setAttribute('aria-expanded', 'false');
                    l.focus();
                }
            });
        }
    });
})();
