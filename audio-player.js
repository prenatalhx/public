// Audio Player - Random audio ads with mute button and volume control
(function() {
    'use strict';

    // Získej elementy
    const audioPlayer = document.getElementById('audio-player');
    const muteBtn = document.getElementById('audio-mute-btn');
    const muteIcon = muteBtn.querySelector('.mute-icon');
    const volumeSlider = document.getElementById('volume-slider');
    const playBtn = document.getElementById('audio-play-btn');
    const nextBtn = document.getElementById('audio-next-btn');
    const nowPlayingText = document.querySelector('.now-playing-text');

    // Načti preference z LocalStorage
    let isMuted = localStorage.getItem('audioMuted') === 'true';
    let savedVolume = localStorage.getItem('audioVolume');
    let currentVolume = savedVolume ? parseInt(savedVolume) : 50;

    // Seznam audio souborů (načte se z PHP)
    let audioFiles = [];
    let ads = [];        // Reklamy (GV-*)
    let tracks = [];     // Normální skladby
    let trackCounter = 0; // Počítadlo všech tracků
    let tracksSinceLastAd = 0; // Počítadlo normálních tracků od poslední reklamy

    // Nepřehrané tracky/reklamy (pro zajištění rozmanitosti)
    let availableTracks = [];
    let availableAds = [];

    // Načti seznam audio souborů z PHP
    async function loadAudioList() {
        try {
            const response = await fetch('get-audio-list.php');
            const data = await response.json();

            if (data.success && data.files.length > 0) {
                audioFiles = data.files;

                // Rozděl na reklamy a skladby
                ads = audioFiles.filter(file => file.includes('/reklama/'));
                tracks = audioFiles.filter(file => !file.includes('/reklama/'));

                // Inicializuj dostupné tracky (nepřehrané)
                availableTracks = [...tracks]; // Kopie všech skladeb
                availableAds = [...ads];       // Kopie všech reklam

                console.log(`🎵 Loaded ${tracks.length} tracks + ${ads.length} ads (${data.count} total)`);
                initAudioPlayer();
            } else {
                console.error('❌ No audio files found');
            }
        } catch (error) {
            console.error('❌ Error loading audio list:', error);
            console.error('❌ Error details:', error.message, error.stack);
            // Fallback na hardcodovaný seznam
            ads = [
                'reklama/14 nice.mp3',
                'reklama/Divoky-Deep in the universe.mp3',
                'reklama/Riding down like a rhytm-1.mp3',
                'reklama/bass-Riding down like a rhytm.mp3',
                'reklama/guitar-brass-Riding down like a rhytm.mp3',
                'reklama/hardbass-Deep in the universe (Remastered).mp3'
            ];
            tracks = [];

            // Inicializuj dostupné tracky
            availableTracks = [...tracks];
            availableAds = [...ads];

            console.log('⚠️ Using fallback audio list - ERROR was:', error.message);
            initAudioPlayer();
        }
    }

    // Vyber náhodný track z nepřehraných (bez opakování)
    function pickUnplayedTrack(isAd) {
        const sourceList = isAd ? availableAds : availableTracks;
        const fullList = isAd ? ads : tracks;

        // Pokud jsou všechny přehrané, reset
        if (sourceList.length === 0) {
            if (isAd) {
                availableAds = [...ads];
                console.log('🔄 All ads played - resetting ad pool');
            } else {
                availableTracks = [...tracks];
                console.log('🔄 All tracks played - resetting track pool');
            }
        }

        // Vyber náhodný z dostupných
        const currentList = isAd ? availableAds : availableTracks;
        if (currentList.length === 0) return null; // Safety

        const randomIndex = Math.floor(Math.random() * currentList.length);
        const selectedTrack = currentList[randomIndex];

        // Odstraň z dostupných (už je přehraný)
        currentList.splice(randomIndex, 1);

        return selectedTrack;
    }

    // Vyber audio podle pravidla:
    // - První track (po načtení): 50% šance na reklamu
    // - Po každých 3 normálních trackách MUSÍ být reklama
    // - Po reklamě NESMÍ být další reklama
    // - Tracky se neopakují, dokud se nepřehrají všechny
    function getRandomAudio() {
        trackCounter++;

        // PRVNÍ TRACK: VŽDY reklama
        if (trackCounter === 1) {
            if (ads.length > 0) {
                tracksSinceLastAd = 0; // Reset counter
                const selectedAd = pickUnplayedTrack(true);
                console.log(`📢 AD #${trackCounter} (first track - always ad) [tracksSinceAd: ${tracksSinceLastAd}] [${availableAds.length}/${ads.length} ads left]: ${selectedAd}`);
                return selectedAd;
            } else if (tracks.length > 0) {
                // Fallback pokud nejsou reklamy
                tracksSinceLastAd = 1;
                const selectedTrack = pickUnplayedTrack(false);
                console.log(`🎵 Track #${trackCounter} (first track - no ads available) [tracksSinceAd: ${tracksSinceLastAd}] [${availableTracks.length}/${tracks.length} tracks left]: ${selectedTrack}`);
                return selectedTrack;
            }
        }

        // DALŠÍ TRACKY: Po každých 3 normálních trackách MUSÍ být reklama
        if (tracksSinceLastAd >= 3 && ads.length > 0) {
            // MUSÍ být reklama (po 3 normálních trackách)
            tracksSinceLastAd = 0; // Reset counter
            const selectedAd = pickUnplayedTrack(true);
            console.log(`📢 AD #${trackCounter} (after 3 tracks) [tracksSinceAd: ${tracksSinceLastAd}] [${availableAds.length}/${ads.length} ads left]: ${selectedAd}`);
            return selectedAd;
        } else if (tracks.length > 0) {
            // Normální track
            tracksSinceLastAd++; // Počítáme normální tracky
            const selectedTrack = pickUnplayedTrack(false);
            console.log(`🎵 Track #${trackCounter} [tracksSinceAd: ${tracksSinceLastAd}] [${availableTracks.length}/${tracks.length} tracks left]: ${selectedTrack}`);
            return selectedTrack;
        } else {
            // Fallback - pokud nejsou tracky, hraj reklamy
            return pickUnplayedTrack(true);
        }
    }

    // ODSTRANĚNO - FF button nyní používá getRandomAudio() pro respektování cyklu reklam

    // Načti metadata z MP3 - parsuj název souboru ve formátu "název_Autor.mp3"
    function loadTrackMetadata(trackUrl) {
        // Extrahuj název souboru bez cesty
        const fileName = trackUrl.split('/').pop();

        // Pokud je to reklama (cesta obsahuje /reklama/), zobraz jen "REKLAMA"
        if (trackUrl.includes('/reklama/')) {
            if (nowPlayingText) {
                nowPlayingText.textContent = 'REKLAMA';
            }
            console.log('📢 Now Playing: REKLAMA');
            return;
        }

        // Pro normální tracky parsuj název souboru: "název_Autor.mp3"
        const fileNameOnly = fileName.replace('.mp3', '');

        // Parsuj formát: název_Autor
        if (fileNameOnly.includes('_')) {
            const parts = fileNameOnly.split('_');
            const title = parts[0].trim();  // název tracku
            let artist = parts[1].trim();   // autor

            // Přelož TDC na Top Dream Company
            if (artist === 'TDC') {
                artist = 'Top Dream Company';
            }

            // Zobraz ve formátu "Autor - Název"
            const displayText = `${artist} - ${title}`;

            if (nowPlayingText) {
                nowPlayingText.textContent = displayText;
            }
            console.log(`🎵 Now Playing: ${displayText}`);
        } else {
            // Není formát název_Autor, zobraz jen název souboru
            if (nowPlayingText) {
                nowPlayingText.textContent = fileNameOnly;
            }
            console.log(`🎵 Now Playing (no underscore): ${fileNameOnly}`);
        }
    }

    // Nastav hlasitost
    function setVolume(volume) {
        currentVolume = volume;
        audioPlayer.volume = volume / 100;
        volumeSlider.value = volume;
        localStorage.setItem('audioVolume', volume);
    }

    // Detekce mobilu
    function isMobile() {
        return window.innerWidth <= 768 || /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
    }

    // Inicializuj audio player
    function initAudioPlayer() {
        const selectedAudio = getRandomAudio();
        audioPlayer.src = selectedAudio;
        audioPlayer.loop = false;
        audioPlayer.preload = 'auto';

        console.log('🎵 Selected audio:', selectedAudio);

        // Načti a zobraz metadata z názvu souboru
        loadTrackMetadata(selectedAudio);

        // Nastav hlasitost
        setVolume(currentVolume);

        // Aplikuj mute stav na UI
        if (isMuted) {
            muteBtn.classList.add('muted');
            muteIcon.textContent = '🔇';
        } else {
            muteBtn.classList.remove('muted');
            muteIcon.textContent = '🔊';
        }

        // NA MOBILU: ROVNOU zobraz PLAY button, NESPOUŠTĚJ automaticky
        if (isMobile()) {
            console.log('📱 MOBILE detected - showing PLAY button, NO autoplay');
            showPlayButton();
            return; // Konec - žádný autoplay
        }

        // NA DESKTOPU: ZKUS autoplay
        console.log('🖥️ DESKTOP detected - trying autoplay...');
        audioPlayer.muted = true; // VŽDY začni MUTED

        // Pokus 1: Okamžitě
        tryMutedAutoplay(1);

        // Pokus 2: Po 100ms
        setTimeout(() => tryMutedAutoplay(2), 100);

        // Pokus 3: Po 300ms
        setTimeout(() => tryMutedAutoplay(3), 300);

        // Pokus 4: Po 500ms
        setTimeout(() => tryMutedAutoplay(4), 500);

        // Pokus 5: Po loadeddata event
        audioPlayer.addEventListener('loadeddata', () => {
            console.log('✅ Audio loaded');
            tryMutedAutoplay(5);
        }, { once: true });
    }

    // JEDNODUCHÁ MUTED AUTOPLAY STRATEGIE
    function tryMutedAutoplay(attemptNumber) {
        // Pokud už hraje, nic nedělej
        if (!audioPlayer.paused) {
            console.log(`⏭️ Attempt ${attemptNumber}: Already playing, skipping`);
            return;
        }

        console.log(`🎵 Attempt ${attemptNumber}: Trying MUTED autoplay...`);

        audioPlayer.muted = true;
        audioPlayer.volume = currentVolume / 100;

        const playPromise = audioPlayer.play();

        if (playPromise !== undefined) {
            playPromise
                .then(() => {
                    console.log(`✅ SUCCESS #${attemptNumber}: Audio PLAYING MUTED!`);
                    changeToStopButton();

                    // Pokud uživatel nemá zapnutý mute, zkus unmute
                    if (!isMuted) {
                        // Zkus unmute po 50ms
                        setTimeout(() => {
                            audioPlayer.muted = false;
                            console.log('🔊 Auto-unmuted');
                        }, 50);

                        // Backup: unmute na první interakci
                        const unmuteOnce = () => {
                            if (audioPlayer.muted) {
                                audioPlayer.muted = false;
                                console.log('🔊 Unmuted after interaction');
                            }
                        };
                        document.addEventListener('click', unmuteOnce, { once: true });
                        document.addEventListener('touchstart', unmuteOnce, { once: true });
                        document.addEventListener('keydown', unmuteOnce, { once: true });
                    }
                })
                .catch(error => {
                    console.log(`⚠️ Attempt ${attemptNumber} failed:`, error.message);

                    // Poslední pokus: zobraz PLAY button
                    if (attemptNumber >= 5 && audioPlayer.paused) {
                        console.log('❌ All attempts failed - showing PLAY button');
                        showPlayButton();
                    }
                });
        } else {
            console.log(`⚠️ Attempt ${attemptNumber}: play() returned undefined`);
            if (attemptNumber >= 5) {
                showPlayButton();
            }
        }
    }

    // Zobraz PLAY button
    function showPlayButton() {
        if (playBtn) {
            playBtn.style.display = 'flex';
            const icon = playBtn.querySelector('.play-icon-big');
            const label = playBtn.querySelector('.play-label');
            if (icon) icon.textContent = '▶';
            if (label) label.innerHTML = 'Radio<br>Groovolver';
            playBtn.dataset.state = 'play';
            console.log('▶️ PLAY button shown - user must click');
        }
    }

    // Změň PLAY button na STOP button
    function changeToStopButton() {
        if (playBtn) {
            const icon = playBtn.querySelector('.play-icon-big');
            const label = playBtn.querySelector('.play-label');
            if (icon) icon.textContent = '⏹';
            if (label) label.innerHTML = 'Stop<br>Radio';
            playBtn.dataset.state = 'stop';
            playBtn.style.display = 'flex';
            console.log('⏹️ STOP button shown');
        }
    }

    // Play/Stop button click handler
    if (playBtn) {
        playBtn.addEventListener('click', () => {
            const state = playBtn.dataset.state || 'play';

            if (state === 'play') {
                // PLAY - spusť přehrávání
                console.log('▶️ PLAY button clicked!');
                audioPlayer.muted = false;
                audioPlayer.volume = currentVolume / 100;
                audioPlayer.play()
                    .then(() => {
                        console.log('✅ Playing after user click');
                        changeToStopButton();
                    })
                    .catch(error => {
                        console.error('❌ Cannot play even after click:', error);
                    });
            } else {
                // STOP - zastav přehrávání
                console.log('⏹️ STOP button clicked!');
                audioPlayer.pause();
                audioPlayer.currentTime = 0; // Reset na začátek
                showPlayButton(); // Změň zpět na PLAY
            }
        });
    }

    // Next button click handler - respektuje cyklus reklam (každý 3. = reklama)
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            console.log('⏭️ NEXT button clicked - following ad cycle');
            const selectedAudio = getRandomAudio(); // Respektuje cyklus reklam
            audioPlayer.src = selectedAudio;
            console.log('🎵 Next track:', selectedAudio);

            // Načti a zobraz metadata z názvu souboru
            loadTrackMetadata(selectedAudio);

            // Nastav správný mute stav
            audioPlayer.muted = isMuted;
            audioPlayer.volume = currentVolume / 100;

            audioPlayer.play()
                .then(() => {
                    console.log('✅ Next track playing');
                    changeToStopButton();
                })
                .catch(error => {
                    console.error('❌ Cannot play next track:', error);
                    // Fallback: zkus muted
                    audioPlayer.muted = true;
                    audioPlayer.play()
                        .then(() => changeToStopButton())
                        .catch(err => console.error('❌ Muted play failed:', err));
                });
        });
    }

    // Toggle mute
    function toggleMute() {
        isMuted = !isMuted;
        audioPlayer.muted = isMuted;

        // Ulož preference
        localStorage.setItem('audioMuted', isMuted);

        // Aktualizuj UI
        if (isMuted) {
            muteBtn.classList.add('muted');
            muteIcon.textContent = '🔇';
            console.log('🔇 Audio muted');
        } else {
            muteBtn.classList.remove('muted');
            muteIcon.textContent = '🔊';
            console.log('🔊 Audio unmuted');

            // Pokud je audio pausnuté, zkus ho přehrát
            if (audioPlayer.paused) {
                audioPlayer.play().catch(err => {
                    console.log('⚠️ Cannot play audio:', err);
                });
            }
        }
    }

    // Event listeners
    muteBtn.addEventListener('click', toggleMute);

    // Volume slider change
    volumeSlider.addEventListener('input', (e) => {
        const volume = parseInt(e.target.value);
        setVolume(volume);

        // Pokud byl muted a uživatel mění hlasitost, unmute
        if (isMuted && volume > 0) {
            toggleMute();
        }
    });

    // Přehraj další náhodnou skladbu - RADIO STYL (stále hraje, náhodně)
    function playNextTrack() {
        console.log('⏭️ Playing next track in 1 second...');

        setTimeout(() => {
            const selectedAudio = getRandomAudio();
            audioPlayer.src = selectedAudio;
            console.log('🎵 Next track:', selectedAudio);

            // Načti a zobraz metadata z názvu souboru
            loadTrackMetadata(selectedAudio);

            // Nastav správný mute stav před přehráváním
            audioPlayer.muted = isMuted;
            audioPlayer.volume = currentVolume / 100;

            // Přehraj VŽDY - respektuj mute stav, ale vždy spusť
            audioPlayer.play()
                .then(() => {
                    console.log('🎵 Next track playing (muted: ' + isMuted + ')');
                })
                .catch(error => {
                    console.log('⚠️ Cannot play next track:', error);
                    // Zkus to znovu s muted = true
                    audioPlayer.muted = true;
                    audioPlayer.play().catch(err => {
                        console.error('❌ Failed even with mute:', err);
                    });
                });
        }, 1000); // 1 sekunda pauza (radio styl)
    }

    // Když audio začne hrát - VŽDY změň tlačítko na STOP
    audioPlayer.addEventListener('play', () => {
        console.log('▶️ Audio playing - changing button to STOP');
        changeToStopButton();
    });

    // Když audio je pausnuto - změň tlačítko na PLAY
    audioPlayer.addEventListener('pause', () => {
        console.log('⏸️ Audio paused - changing button to PLAY');
        showPlayButton();
    });

    // Když audio skončí
    audioPlayer.addEventListener('ended', () => {
        console.log('🎵 Audio finished');
        playNextTrack();
    });

    // Když se audio načte
    audioPlayer.addEventListener('loadeddata', () => {
        console.log('✅ Audio loaded successfully');
    });

    // Error handling
    audioPlayer.addEventListener('error', (e) => {
        console.error('❌ Audio error:', e);
    });

    // SUPER AGRESIVNÍ STRATEGIE: Přidej listener na PRVNÍ interakci (POUZE NA DESKTOPU)
    let hasTriedUserInteractionPlay = false;

    function tryPlayOnInteraction() {
        if (hasTriedUserInteractionPlay) return;
        hasTriedUserInteractionPlay = true;

        // NA MOBILU: NIC NEDĚLEJ (čekáme na kliknutí na PLAY button)
        if (isMobile()) {
            console.log('👆 User interaction detected - MOBILE, waiting for PLAY button');
            return;
        }

        console.log('👆 User interaction detected - DESKTOP, trying to play...');

        if (audioPlayer.paused && audioPlayer.src) {
            audioPlayer.muted = true;
            audioPlayer.play()
                .then(() => {
                    console.log('✅ Playing after user interaction!');
                    changeToStopButton();

                    // Unmute if user doesn't have mute enabled
                    if (!isMuted) {
                        setTimeout(() => {
                            audioPlayer.muted = false;
                            console.log('🔊 Unmuted after interaction');
                        }, 100);
                    }
                })
                .catch(err => {
                    console.log('⚠️ Play on interaction failed:', err.message);
                });
        }
    }

    // Přidej listenery na PRVNÍ interakci (funguje i na mobilu, ale tryPlayOnInteraction to ignoruje)
    const interactionEvents = ['click', 'touchstart', 'touchend', 'mousemove', 'keydown', 'scroll'];
    interactionEvents.forEach(eventType => {
        document.addEventListener(eventType, tryPlayOnInteraction, { once: true, passive: true });
    });

    // Inicializuj IHNED po načtení DOMu (ne až load)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            console.log('📄 DOM loaded, starting audio...');
            loadAudioList();
        });
    } else {
        // DOM už je načtený, spusť hned
        console.log('📄 DOM already loaded, starting audio immediately...');
        loadAudioList();
    }

    console.log('🎛️ Audio Player initialized');
})();
