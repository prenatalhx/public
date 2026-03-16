// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        // Ignore empty anchors (just "#")
        if (href === '#' || href.length <= 1) {
            return;
        }
        e.preventDefault();
        const target = document.querySelector(href);
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Add scroll animation for sections
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -100px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe all sections
document.querySelectorAll('section').forEach(section => {
    section.style.opacity = '0';
    section.style.transform = 'translateY(30px)';
    section.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
    observer.observe(section);
});

// Hero section should be visible immediately
const heroSection = document.querySelector('#hero');
if (heroSection) {
    heroSection.style.opacity = '1';
    heroSection.style.transform = 'translateY(0)';
}

// Vinyl rotation speed increase on hover
const vinylDecoration = document.querySelector('.vinyl-decoration');
if (vinylDecoration) {
    vinylDecoration.addEventListener('mouseenter', () => {
        vinylDecoration.style.animationDuration = '5s';
    });
    vinylDecoration.addEventListener('mouseleave', () => {
        vinylDecoration.style.animationDuration = '20s';
    });
}

// Add parallax effect to hero section
window.addEventListener('scroll', () => {
    const scrolled = window.pageYOffset;
    const hero = document.querySelector('#hero');

    if (hero && scrolled < window.innerHeight) {
        hero.style.transform = `translateY(${scrolled * 0.5}px)`;
        hero.style.opacity = 1 - (scrolled / window.innerHeight);
    }
});

// Scroll down on indicator click - scroll to next section
const scrollIndicator = document.querySelector('.scroll-indicator');
if (scrollIndicator) {
    scrollIndicator.addEventListener('click', () => {
        // Get all sections
        const sections = document.querySelectorAll('section');
        const scrollPosition = window.scrollY + window.innerHeight / 2;

        // Find current section
        let nextSection = null;
        for (let i = 0; i < sections.length; i++) {
            const section = sections[i];
            const sectionTop = section.offsetTop;
            const sectionBottom = sectionTop + section.offsetHeight;

            // If we're in this section, get the next one
            if (scrollPosition >= sectionTop && scrollPosition < sectionBottom) {
                if (i + 1 < sections.length) {
                    nextSection = sections[i + 1];
                }
                break;
            }
        }

        // If no next section found, scroll to first section (lineup)
        if (!nextSection) {
            nextSection = document.querySelector('#lineup');
        }

        if (nextSection) {
            nextSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
}

// Visitor counter
fetch('counter.php')
    .then(response => response.json())
    .then(data => {
        const counterElement = document.getElementById('visitor-count');
        if (counterElement && data.count) {
            counterElement.textContent = data.count.toLocaleString('cs-CZ');
        }
    })
    .catch(error => {
        console.log('Counter error:', error);
    });

// Load ticket clicks count
function loadTicketClicks() {
    fetch('ticket-clicks.php')
        .then(response => response.json())
        .then(data => {
            const clicksElement = document.getElementById('ticket-clicks');
            if (clicksElement && data.clicks !== undefined) {
                clicksElement.textContent = data.clicks;
            }
        })
        .catch(error => {
            console.log('Ticket clicks error:', error);
        });
}

// Track ticket button clicks
function trackTicketClick() {
    fetch('ticket-clicks.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        // Optionally update the counter immediately
        const clicksElement = document.getElementById('ticket-clicks');
        if (clicksElement && data.clicks !== undefined) {
            clicksElement.textContent = data.clicks;
        }
    })
    .catch(error => {
        console.log('Ticket click tracking error:', error);
    });
}

// Load initial ticket clicks count
loadTicketClicks();

// Load ZUN clicks count
function loadZunClicks() {
    fetch('zun-clicks.php')
        .then(response => response.json())
        .then(data => {
            const clicksElement = document.getElementById('zun-clicks');
            if (clicksElement && data.clicks !== undefined) {
                clicksElement.textContent = data.clicks;
            }
        })
        .catch(error => {
            console.log('ZUN clicks error:', error);
        });
}

// Track ZUN link clicks
function trackZunClick() {
    fetch('zun-clicks.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        const clicksElement = document.getElementById('zun-clicks');
        if (clicksElement && data.clicks !== undefined) {
            clicksElement.textContent = data.clicks;
        }
    })
    .catch(error => {
        console.log('ZUN click tracking error:', error);
    });
}

// Load initial ZUN clicks count
loadZunClicks();

// Wait for DOM to initialize button handlers
window.addEventListener('load', function() {

    // Add click tracking to hero buttons (only ticket links)
    document.querySelectorAll('.hero-buttons .cta-button.primary-big').forEach(button => {
        const href = button.getAttribute('href');
        if (href && href.includes('book-tickets.cz')) {
            button.addEventListener('click', function(e) {
                trackTicketClick();
            });
        }
    });

    // Add click tracking to active ticket cards
    document.querySelectorAll('.ticket-card.active').forEach(card => {
        card.addEventListener('click', function(e) {
            trackTicketClick();
        });
    });

    // Add click tracking to ZUN Radio links
    document.querySelectorAll('a[href*="zunradio.cz"]').forEach(link => {
        link.addEventListener('click', function(e) {
            trackZunClick();
        });
    });

});

console.log('🎛️ GR◎◎VOLVER – Groove Culture Festival');
console.log('Web by Funkonix | 25. 4. 2026');

// Video background loading handler
const heroVideo = document.querySelector('.hero-video-bg');
const heroSectionForVideo = document.getElementById('hero');

if (heroVideo && heroSectionForVideo) {
    // Show video when it's ready to play
    heroVideo.addEventListener('canplay', function() {
        console.log('🎬 Video ready to play');
        heroVideo.classList.add('loaded');
        heroSectionForVideo.classList.add('video-loaded');
    });

    // Fallback - show video after 2 seconds even if not loaded
    setTimeout(function() {
        if (!heroVideo.classList.contains('loaded')) {
            console.log('⏱️ Video fallback timeout');
            heroVideo.classList.add('loaded');
            heroSectionForVideo.classList.add('video-loaded');
        }
    }, 2000);
}

// Image Lightbox functionality
document.addEventListener('DOMContentLoaded', function() {
    const lightbox = document.getElementById('image-lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const closeBtn = document.querySelector('.lightbox-close');
    const downloadBtn = document.getElementById('lightbox-download');

    console.log('🖼️ Lightbox initialized:', lightbox ? 'OK' : 'FAIL');

    if (!lightbox) {
        console.error('❌ Lightbox element not found!');
        return;
    }

    // Open lightbox on image click
    function openLightbox(imageSrc) {
        console.log('✅ Opening lightbox with image:', imageSrc);
        lightbox.classList.add('active');
        lightboxImg.src = imageSrc;
        if (downloadBtn) downloadBtn.href = imageSrc;
        document.body.style.overflow = 'hidden';
    }

    // Close lightbox
    function closeLightbox() {
        console.log('❌ Closing lightbox');
        lightbox.classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    // Add click handlers to all gallery items (except video items)
    const galleryItems = document.querySelectorAll('.gallery-item:not(.video-item)');
    console.log('📷 Found gallery items:', galleryItems.length);

    galleryItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const imgSrc = this.getAttribute('href');
            console.log('🖱️ Gallery item clicked:', imgSrc);
            openLightbox(imgSrc);
        });
    });

    // Add click handler to about-visual image
    const aboutVisualLink = document.querySelector('.about-visual a');
    if (aboutVisualLink) {
        console.log('🎨 About visual link found');
        aboutVisualLink.addEventListener('click', function(e) {
            e.preventDefault();
            const imgSrc = this.getAttribute('href');
            console.log('🖱️ About visual clicked:', imgSrc);
            openLightbox(imgSrc);
        });
    }

    // Close on X button click
    if (closeBtn) {
        closeBtn.addEventListener('click', closeLightbox);
    }

    // Close on background click
    if (lightbox) {
        lightbox.addEventListener('click', function(e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && lightbox.classList.contains('active')) {
            closeLightbox();
        }
    });

    // ===== VIDEO LIGHTBOX FUNCTIONALITY =====
    const videoLightbox = document.getElementById('video-lightbox');
    const videoFrame = document.getElementById('video-frame');
    const videoCloseBtn = document.querySelector('.video-lightbox-close');
    const videoYoutubeLink = document.getElementById('video-youtube-link');

    console.log('🎥 Video Lightbox initialized:', videoLightbox ? 'OK' : 'FAIL');

    if (!videoLightbox) {
        console.error('❌ Video Lightbox element not found!');
        return;
    }

    // Open video lightbox
    function openVideoLightbox(videoId, videoUrl) {
        console.log('✅ Opening video lightbox with ID:', videoId);
        const embedUrl = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
        videoFrame.src = embedUrl;
        videoYoutubeLink.href = videoUrl;
        videoLightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    // Close video lightbox
    function closeVideoLightbox() {
        console.log('❌ Closing video lightbox');
        videoLightbox.classList.remove('active');
        videoFrame.src = ''; // Stop video playback
        document.body.style.overflow = 'auto';
    }

    // Extract YouTube video ID from URL
    function getYouTubeVideoId(url) {
        const regExp = /^.*((youtu.be\/)|(v\/)|(\/u\/\w\/)|(embed\/)|(watch\?))\??v?=?([^#&?]*).*/;
        const match = url.match(regExp);
        return (match && match[7].length === 11) ? match[7] : null;
    }

    // Add click handlers to all video thumbnails
    const videoThumbs = document.querySelectorAll('.video-thumb');
    console.log('🎬 Found video thumbnails:', videoThumbs.length);

    videoThumbs.forEach(thumb => {
        thumb.addEventListener('click', function(e) {
            e.preventDefault();
            const videoUrl = this.getAttribute('href');
            const videoId = getYouTubeVideoId(videoUrl);
            console.log('🖱️ Video thumbnail clicked:', videoUrl, 'ID:', videoId);
            if (videoId) {
                openVideoLightbox(videoId, videoUrl);
            }
        });
    });

    // Close on X button click
    if (videoCloseBtn) {
        videoCloseBtn.addEventListener('click', closeVideoLightbox);
    }

    // Close on background click
    if (videoLightbox) {
        videoLightbox.addEventListener('click', function(e) {
            if (e.target === videoLightbox) {
                closeVideoLightbox();
            }
        });
    }

    // Close on ESC key (for video lightbox)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && videoLightbox.classList.contains('active')) {
            closeVideoLightbox();
        }
    });
});

// ===== PRESS RELEASE MODAL =====
function openPressModal() {
    const pressModal = document.getElementById('press-modal');
    pressModal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closePressModal() {
    const pressModal = document.getElementById('press-modal');
    pressModal.classList.remove('active');
    document.body.style.overflow = 'auto';
}

// Close press modal on background click
document.addEventListener('DOMContentLoaded', function() {
    const pressModal = document.getElementById('press-modal');
    if (pressModal) {
        pressModal.addEventListener('click', function(e) {
            if (e.target === pressModal) {
                closePressModal();
            }
        });
    }

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && pressModal && pressModal.classList.contains('active')) {
            closePressModal();
        }
    });
});

// Video Modal
document.addEventListener('DOMContentLoaded', function() {
    const videoModal = document.getElementById('video-modal');
    const videoModalClose = document.getElementById('video-modal-close');
    const modalVideo = document.getElementById('modal-video');
    const videoItems = document.querySelectorAll('.video-item');

    // Open video modal
    videoItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.stopPropagation();
            videoModal.classList.add('active');
            modalVideo.play();
            console.log('🎬 Video modal opened');
        });
    });

    // Close video modal
    function closeVideoModal() {
        videoModal.classList.remove('active');
        modalVideo.pause();
        modalVideo.currentTime = 0;
        console.log('🎬 Video modal closed');
    }

    // Close on X button click
    if (videoModalClose) {
        videoModalClose.addEventListener('click', closeVideoModal);
    }

    // Close on overlay click
    videoModal.addEventListener('click', function(e) {
        if (e.target === videoModal) {
            closeVideoModal();
        }
    });

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && videoModal && videoModal.classList.contains('active')) {
            closeVideoModal();
        }
    });
});
