// Hamburger Menu - Open/Close & Smooth Scrolling
(function() {
    'use strict';

    const hamburgerBtn = document.getElementById('hamburger-btn');
    const menuOverlay = document.getElementById('menu-overlay');
    const menuNav = document.getElementById('menu-nav');
    const menuClose = document.getElementById('menu-close');
    const menuLinks = document.querySelectorAll('.menu-link');

    // Open menu
    function openMenu() {
        menuOverlay.classList.add('active');
        menuNav.classList.add('active');
        document.body.style.overflow = 'hidden'; // Prevent scrolling when menu is open
        console.log('📖 Menu opened');
    }

    // Close menu
    function closeMenu() {
        menuOverlay.classList.remove('active');
        menuNav.classList.remove('active');
        document.body.style.overflow = ''; // Re-enable scrolling
        console.log('📕 Menu closed');
    }

    // Event listeners
    if (hamburgerBtn) {
        hamburgerBtn.addEventListener('click', openMenu);
    }

    if (menuClose) {
        menuClose.addEventListener('click', closeMenu);
    }

    // Close menu when clicking on overlay background
    if (menuOverlay) {
        menuOverlay.addEventListener('click', (e) => {
            if (e.target === menuOverlay) {
                closeMenu();
            }
        });
    }

    // Close menu and smooth scroll when clicking menu links
    menuLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = link.getAttribute('href');

            // Close menu first
            closeMenu();

            // Smooth scroll to section after short delay
            setTimeout(() => {
                const targetSection = document.querySelector(targetId);
                if (targetSection) {
                    targetSection.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    console.log(`🎯 Scrolling to: ${targetId}`);
                }
            }, 300); // Wait for menu close animation
        });
    });

    // Close menu on ESC key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menuOverlay.classList.contains('active')) {
            closeMenu();
        }
    });

    // Menu Audio Player Controls
    const menuPlayBtn = document.getElementById('menu-audio-play-btn');
    const menuMuteBtn = document.getElementById('menu-audio-mute-btn');
    const menuNextBtn = document.getElementById('menu-audio-next-btn');

    // Reference k hlavním audio tlačítkům
    const mainPlayBtn = document.getElementById('audio-play-btn');
    const mainMuteBtn = document.getElementById('audio-mute-btn');
    const mainNextBtn = document.getElementById('audio-next-btn');

    // Sync stavu PLAY/STOP tlačítka v menu s hlavním tlačítkem
    function syncMenuPlayButton() {
        if (mainPlayBtn && menuPlayBtn) {
            const state = mainPlayBtn.dataset.state;
            menuPlayBtn.dataset.state = state;

            const icon = menuPlayBtn.querySelector('.menu-play-icon');
            if (icon) {
                icon.textContent = state === 'play' ? '▶' : '⏹';
            }
        }
    }

    // Sync stavu MUTE tlačítka
    function syncMenuMuteButton() {
        const audioPlayer = document.getElementById('audio-player');
        if (audioPlayer && menuMuteBtn) {
            const icon = menuMuteBtn.querySelector('.menu-mute-icon');
            if (icon) {
                icon.textContent = audioPlayer.muted ? '🔇' : '🔊';
            }
        }
    }

    // PLAY/STOP tlačítko v menu
    if (menuPlayBtn && mainPlayBtn) {
        menuPlayBtn.addEventListener('click', () => {
            mainPlayBtn.click();
            setTimeout(syncMenuPlayButton, 100);
            console.log('🎵 Menu: Play/Stop clicked');
        });
    }

    // MUTE tlačítko v menu
    if (menuMuteBtn && mainMuteBtn) {
        menuMuteBtn.addEventListener('click', () => {
            mainMuteBtn.click();
            setTimeout(syncMenuMuteButton, 100);
            console.log('🔇 Menu: Mute clicked');
        });
    }

    // NEXT tlačítko v menu
    if (menuNextBtn && mainNextBtn) {
        menuNextBtn.addEventListener('click', () => {
            mainNextBtn.click();
            console.log('⏭ Menu: Next clicked');
        });
    }

    // Pravidelná synchronizace stavu tlačítek
    setInterval(() => {
        syncMenuPlayButton();
        syncMenuMuteButton();
    }, 500);

    // Inicializační sync
    setTimeout(() => {
        syncMenuPlayButton();
        syncMenuMuteButton();
    }, 1000);

    console.log('🍔 Hamburger menu initialized');
})();
