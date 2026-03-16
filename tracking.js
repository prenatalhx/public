// Advanced tracking pro engagement metriky
(function() {
    'use strict';

    // Sledované metriky
    let metrics = {
        entryTime: Date.now(),
        maxScroll: 0,
        scrollDepth: 0,
        sections: {},
        interactions: 0,
        hasScrolled: false,

        // Audio přehrávač metriky
        audioPlayClicks: 0,        // PLAY button kliknutí
        audioStopClicks: 0,        // STOP button kliknutí
        audioNextClicks: 0,        // FF (Next) button kliknutí
        audioMuteClicks: 0,        // Mute button kliknutí
        audioVolumeChanges: 0,     // Počet změn hlasitosti
        audioAutoStarted: false,   // Zda se audio spustilo automaticky
        audioTotalPlayTime: 0,     // Celkový čas přehrávání (sekundy)
        audioTracksPlayed: 0,      // Počet přehraných tracků
        audioAdsPlayed: 0,         // Počet přehraných reklam
        audioPlayStartTime: null,  // Čas spuštění přehrávání
        audioWasUsed: false,       // Zda uživatel vůbec používal přehrávač

        // Menu metriky
        menuOpened: 0,             // Počet otevření menu
        menuClicks: 0,             // Celkový počet kliknutí na položky menu
        menuItemsClicked: {}       // Jednotlivé položky menu a jejich kliknutí
    };

    // Sledování scroll depth
    function trackScrollDepth() {
        const windowHeight = window.innerHeight;
        const documentHeight = document.documentElement.scrollHeight;
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollPercent = Math.round((scrollTop / (documentHeight - windowHeight)) * 100);

        metrics.maxScroll = Math.max(metrics.maxScroll, scrollPercent);
        metrics.scrollDepth = scrollPercent;

        if (scrollTop > 100 && !metrics.hasScrolled) {
            metrics.hasScrolled = true;
        }

        // Milestones
        const milestones = [25, 50, 75, 100];
        milestones.forEach(milestone => {
            if (scrollPercent >= milestone && !metrics[`scroll_${milestone}`]) {
                metrics[`scroll_${milestone}`] = true;
            }
        });
    }

    // Sledování viditelnosti sekcí
    function setupSectionTracking() {
        const sections = document.querySelectorAll('section[id]');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const sectionId = entry.target.id;
                    if (!metrics.sections[sectionId]) {
                        metrics.sections[sectionId] = {
                            viewed: true,
                            viewedAt: Date.now() - metrics.entryTime
                        };
                    }
                }
            });
        }, {
            threshold: 0.5
        });

        sections.forEach(section => observer.observe(section));
    }

    // Sledování interakcí
    function trackInteractions() {
        metrics.interactions++;
    }

    // Odeslání dat na server
    function sendMetrics() {
        const timeOnPage = Math.round((Date.now() - metrics.entryTime) / 1000); // v sekundách

        // Pokud je přehrávač zapnutý, přičti aktuální play čas
        if (metrics.audioPlayStartTime) {
            const currentPlayTime = Math.round((Date.now() - metrics.audioPlayStartTime) / 1000);
            metrics.audioTotalPlayTime += currentPlayTime;
            metrics.audioPlayStartTime = Date.now(); // Reset pro další interval
        }

        const data = {
            timeOnPage: timeOnPage,
            maxScroll: metrics.maxScroll,
            scrollDepth: metrics.scrollDepth,
            hasScrolled: metrics.hasScrolled,
            scroll_25: metrics.scroll_25 || false,
            scroll_50: metrics.scroll_50 || false,
            scroll_75: metrics.scroll_75 || false,
            scroll_100: metrics.scroll_100 || false,
            sections: Object.keys(metrics.sections),
            interactions: metrics.interactions,

            // Audio přehrávač metriky
            audioPlayClicks: metrics.audioPlayClicks,
            audioStopClicks: metrics.audioStopClicks,
            audioNextClicks: metrics.audioNextClicks,
            audioMuteClicks: metrics.audioMuteClicks,
            audioVolumeChanges: metrics.audioVolumeChanges,
            audioAutoStarted: metrics.audioAutoStarted,
            audioTotalPlayTime: metrics.audioTotalPlayTime,
            audioTracksPlayed: metrics.audioTracksPlayed,
            audioAdsPlayed: metrics.audioAdsPlayed,
            audioWasUsed: metrics.audioWasUsed,

            // Menu metriky
            menuOpened: metrics.menuOpened,
            menuClicks: metrics.menuClicks,
            menuItemsClicked: metrics.menuItemsClicked
        };

        // Odeslat přes Beacon API (funguje i při zavření stránky)
        if (navigator.sendBeacon) {
            const blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
            navigator.sendBeacon('tracking.php', blob);
        } else {
            // Fallback pro staré prohlížeče
            fetch('tracking.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
                keepalive: true
            }).catch(err => console.log('Tracking error:', err));
        }
    }

    // Event listenery
    window.addEventListener('scroll', trackScrollDepth, { passive: true });
    document.addEventListener('click', trackInteractions);
    document.addEventListener('touchstart', trackInteractions, { passive: true });

    // Tracking pro audio controls (Radio GROOVOLVER)
    function setupAudioTracking() {
        const playBtn = document.getElementById('audio-play-btn');
        const nextBtn = document.getElementById('audio-next-btn');
        const muteBtn = document.getElementById('audio-mute-btn');
        const volumeSlider = document.getElementById('volume-slider');
        const audioPlayer = document.getElementById('audio-player');

        // PLAY/STOP button tracking
        if (playBtn) {
            playBtn.addEventListener('click', () => {
                const state = playBtn.dataset.state || 'play';

                if (state === 'play') {
                    metrics.audioPlayClicks++;
                    metrics.audioWasUsed = true;
                    console.log('📊 Tracking: PLAY clicked', metrics.audioPlayClicks);
                } else {
                    metrics.audioStopClicks++;
                    console.log('📊 Tracking: STOP clicked', metrics.audioStopClicks);
                }
            });
        }

        // NEXT (FF) button tracking
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                metrics.audioNextClicks++;
                metrics.audioWasUsed = true;
                console.log('📊 Tracking: NEXT clicked', metrics.audioNextClicks);
            });
        }

        // MUTE button tracking
        if (muteBtn) {
            muteBtn.addEventListener('click', () => {
                metrics.audioMuteClicks++;
                metrics.audioWasUsed = true;
                console.log('📊 Tracking: MUTE clicked', metrics.audioMuteClicks);
            });
        }

        // VOLUME slider tracking
        if (volumeSlider) {
            volumeSlider.addEventListener('input', () => {
                metrics.audioVolumeChanges++;
                metrics.audioWasUsed = true;
                console.log('📊 Tracking: VOLUME changed', metrics.audioVolumeChanges);
            });
        }

        // Track audio events (play, pause, ended)
        if (audioPlayer) {
            // Track autostart
            audioPlayer.addEventListener('play', () => {
                if (!metrics.audioAutoStarted && metrics.audioPlayClicks === 0) {
                    metrics.audioAutoStarted = true;
                    metrics.audioWasUsed = true;
                    console.log('📊 Tracking: Audio auto-started');
                }

                // Začni měřit čas přehrávání
                if (!metrics.audioPlayStartTime) {
                    metrics.audioPlayStartTime = Date.now();
                    console.log('📊 Tracking: Play time started');
                }
            });

            // Track pause/stop
            audioPlayer.addEventListener('pause', () => {
                if (metrics.audioPlayStartTime) {
                    const playTime = Math.round((Date.now() - metrics.audioPlayStartTime) / 1000);
                    metrics.audioTotalPlayTime += playTime;
                    metrics.audioPlayStartTime = null;
                    console.log('📊 Tracking: Play time paused, total:', metrics.audioTotalPlayTime);
                }
            });

            // Track track ended (nový track se spustil)
            audioPlayer.addEventListener('ended', () => {
                metrics.audioTracksPlayed++;
                console.log('📊 Tracking: Track ended, total tracks:', metrics.audioTracksPlayed);
            });

            // Track když se načte nový track - detekuj reklamu vs normální track
            audioPlayer.addEventListener('loadstart', () => {
                const src = audioPlayer.src;
                if (src && src.includes('/reklama/')) {
                    metrics.audioAdsPlayed++;
                    console.log('📊 Tracking: Ad playing, total ads:', metrics.audioAdsPlayed);
                }
            });
        }
    }

    // Tracking pro menu použití
    function setupMenuTracking() {
        const hamburgerBtn = document.getElementById('hamburger-btn');
        const menuLinks = document.querySelectorAll('.menu-link');

        // Track otevření menu
        if (hamburgerBtn) {
            hamburgerBtn.addEventListener('click', () => {
                metrics.menuOpened++;
                console.log('📊 Tracking: Menu opened', metrics.menuOpened);
            });
        }

        // Track klikání na položky menu
        menuLinks.forEach(link => {
            link.addEventListener('click', () => {
                const menuItemName = link.textContent.trim();

                // Celkový počet kliknutí
                metrics.menuClicks++;

                // Jednotlivé položky
                if (!metrics.menuItemsClicked[menuItemName]) {
                    metrics.menuItemsClicked[menuItemName] = 0;
                }
                metrics.menuItemsClicked[menuItemName]++;

                console.log(`📊 Tracking: Menu item clicked: ${menuItemName} (${metrics.menuItemsClicked[menuItemName]}x, total: ${metrics.menuClicks})`);
            });
        });
    }

    // Setup
    setupSectionTracking();

    // Setup audio tracking když je DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setupAudioTracking();
            setupMenuTracking();
        });
    } else {
        setupAudioTracking();
        setupMenuTracking();
    }

    // Odeslat data při opuštění stránky
    window.addEventListener('beforeunload', sendMetrics);

    // Pravidelné odesílání (každých 30 sekund pro aktivní uživatele)
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            sendMetrics();
        }
    }, 30000);

    // Odeslat také při změně visibility (např. přepnutí tabu)
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            sendMetrics();
        }
    });

    console.log('🎯 Advanced tracking initialized');
})();
