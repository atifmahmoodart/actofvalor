// Initialize navigation after header is loaded
// Note: This function may be called by header.js, so we check if already initialized
function initNavigation() {
  // If header.js already initialized, skip
  if (window.__navigationInitialized) {
    return;
  }

  const navToggle = document.querySelector('.nav-toggle');
  const navLinks = document.querySelector('.nav-links');

  if (navToggle && navLinks) {
    // Mark as initialized
    window.__navigationInitialized = true;

    // Remove any existing listeners by cloning
    const newToggle = navToggle.cloneNode(true);
    navToggle.parentNode.replaceChild(newToggle, navToggle);

    newToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      e.preventDefault();
      navLinks.classList.toggle('open');
    });

    // Close menu when clicking outside
    if (!window.__navClickListenerAdded) {
      window.__navClickListenerAdded = true;
      document.addEventListener('click', (e) => {
        const isMobile = window.matchMedia('(max-width: 900px)').matches;
        const currentNavLinks = document.querySelector('.nav-links');
        const currentNavToggle = document.querySelector('.nav-toggle');
        if (isMobile && currentNavLinks && currentNavLinks.classList.contains('open')) {
          if (!currentNavLinks.contains(e.target) && !currentNavToggle?.contains(e.target)) {
            currentNavLinks.classList.remove('open');
          }
        }
      });
    }
  }

  const dropdownTriggers = document.querySelectorAll('.has-dropdown > a');
  dropdownTriggers.forEach((trigger) => {
    // Clone to remove old listeners
    const newTrigger = trigger.cloneNode(true);
    trigger.parentNode.replaceChild(newTrigger, trigger);

    const parent = newTrigger.parentElement;
    const dropdown = parent?.querySelector('.dropdown');

    newTrigger.addEventListener('click', (event) => {
      const isMobile = window.matchMedia('(max-width: 900px)').matches;
      if (isMobile) {
        event.preventDefault();
        event.stopPropagation();
        dropdown?.classList.toggle('open');
      }
    });
  });

  const navLinkItems = document.querySelectorAll('.nav-links a');
  navLinkItems.forEach((link) => {
    // Only clone if not a dropdown trigger (already cloned above)
    if (!link.parentElement?.classList.contains('has-dropdown')) {
      const newLink = link.cloneNode(true);
      link.parentNode.replaceChild(newLink, link);

      newLink.addEventListener('click', () => {
        const isMobile = window.matchMedia('(max-width: 900px)').matches;
        const currentNavLinks = document.querySelector('.nav-links');
        if (isMobile && currentNavLinks?.classList.contains('open')) {
          currentNavLinks.classList.remove('open');
        }
      });
    }
  });
}

// Wait for header to load, then initialize navigation
function waitForHeader() {
  // If already initialized by header.js, skip
  if (window.__navigationInitialized) {
    return;
  }

  if (document.querySelector('.nav-toggle') && document.querySelector('.nav-links')) {
    initNavigation();
  } else {
    // Retry after a short delay
    setTimeout(waitForHeader, 100);
  }
}

// Start waiting when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', waitForHeader);
} else {
  waitForHeader();
}

const yearEl = document.getElementById('year');

if (yearEl) {
  yearEl.textContent = new Date().getFullYear();
}

// Modal handling
const estimateModal = document.getElementById('estimate-modal');
let openModalBtn = document.getElementById('open-estimate-modal');
const closeModalBtn = document.getElementById('modal-close');
const modalOverlay = document.getElementById('modal-overlay');

function openModal() {
  const modal = document.getElementById('estimate-modal');
  if (modal) {
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal() {
  const modal = document.getElementById('estimate-modal');
  if (modal) {
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }
}

// Function to attach modal button event listener
function attachModalButtonListener() {
  const btn = document.getElementById('open-estimate-modal');
  if (btn && !btn.hasAttribute('data-modal-listener-attached')) {
    btn.setAttribute('data-modal-listener-attached', 'true');
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal();
    });
  }
}

// Try to attach immediately
attachModalButtonListener();

// Also use event delegation as a fallback (works even if button is added later)
document.addEventListener('click', (e) => {
  if (e.target && e.target.id === 'open-estimate-modal') {
    e.preventDefault();
    openModal();
  }
  // Also handle if the button contains the clicked element (for nested elements)
  const button = e.target.closest('#open-estimate-modal');
  if (button) {
    e.preventDefault();
    openModal();
  }
});

// Re-check for button after a delay (in case header loads slowly)
setTimeout(attachModalButtonListener, 100);
setTimeout(attachModalButtonListener, 500);
setTimeout(attachModalButtonListener, 1000);

// Also check when DOM is fully loaded
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    setTimeout(attachModalButtonListener, 100);
  });
}

if (closeModalBtn) {
  closeModalBtn.addEventListener('click', closeModal);
}

if (modalOverlay) {
  modalOverlay.addEventListener('click', closeModal);
}

// Close modal on Escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && estimateModal && estimateModal.getAttribute('aria-hidden') === 'false') {
    closeModal();
  }
});

// Contact form handling (for both regular and modal forms)
function setupContactForm(form, messageElement) {
  if (!form || !messageElement) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Reset message
    messageElement.textContent = '';
    messageElement.className = 'form-message';

    // Get form data
    const formData = new FormData(form);

    // Client-side check for math captcha answer
    const captchaAnswer = (formData.get('captcha_answer') || '').toString().trim();
    if (!captchaAnswer) {
      messageElement.textContent = 'Please answer the security check question.';
      messageElement.className = 'form-message error';
      return;
    }

    // Disable submit button to prevent duplicate clicks
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn.disabled) return; // Prevent extra submissions if somehow triggered again

    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    try {
      // Use the form's action attribute to support forms from different pages
      const formAction = form.getAttribute('action') || '/api/submit-contact.php';
      const response = await fetch(formAction, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      });

      const data = await response.json();

      if (data.success) {
        messageElement.textContent = data.message;
        messageElement.className = 'form-message success';
        form.reset();

        // Close modal after successful submission (with delay to show message)
        if (form.id === 'modal-contact-form') {
          setTimeout(() => {
            closeModal();
          }, 2000);
        }
      } else {
        messageElement.textContent = data.message || 'An error occurred. Please try again.';
        messageElement.className = 'form-message error';
      }
    } catch (error) {
      messageElement.textContent = 'Network error. Please check your connection and try again.';
      messageElement.className = 'form-message error';
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = originalText;

      // Refresh math captcha after every submission (success or failure)
      if (typeof window.refreshMathCaptcha === 'function') {
        window.refreshMathCaptcha();
      }
    }
  });
}

// Setup regular contact form
const contactForm = document.getElementById('contact-form');
const formMessage = document.getElementById('form-message');
setupContactForm(contactForm, formMessage);

// Setup modal contact form
const modalContactForm = document.getElementById('modal-contact-form');
const modalFormMessage = document.getElementById('modal-form-message');
setupContactForm(modalContactForm, modalFormMessage);

// Certifications Carousel
const certificationsCarousel = document.getElementById('certifications-carousel');
const certPrevBtn = document.getElementById('cert-prev');
const certNextBtn = document.getElementById('cert-next');
const certIndicators = document.getElementById('cert-indicators');
const certItems = certificationsCarousel?.querySelectorAll('.certification-item');

let currentCertSlide = 0;
let certAutoPlayInterval;

function updateCertCarousel() {
  if (!certificationsCarousel || !certItems) return;

  const itemWidth = certItems[0].offsetWidth + 24; // width + gap
  certificationsCarousel.scrollTo({
    left: currentCertSlide * itemWidth,
    behavior: 'smooth'
  });

  // Update indicators
  if (certIndicators) {
    const indicators = certIndicators.querySelectorAll('.carousel-indicator');
    indicators.forEach((indicator, index) => {
      indicator.classList.toggle('active', index === currentCertSlide);
    });
  }
}

function nextCertSlide() {
  if (!certItems) return;
  currentCertSlide = (currentCertSlide + 1) % certItems.length;
  updateCertCarousel();
}

function prevCertSlide() {
  if (!certItems) return;
  currentCertSlide = (currentCertSlide - 1 + certItems.length) % certItems.length;
  updateCertCarousel();
}

function goToCertSlide(index) {
  if (!certItems) return;
  currentCertSlide = index;
  updateCertCarousel();
}

function startCertAutoPlay() {
  certAutoPlayInterval = setInterval(nextCertSlide, 5000);
}

function stopCertAutoPlay() {
  if (certAutoPlayInterval) {
    clearInterval(certAutoPlayInterval);
  }
}

if (certNextBtn) {
  certNextBtn.addEventListener('click', () => {
    nextCertSlide();
    stopCertAutoPlay();
    startCertAutoPlay();
  });
}

if (certPrevBtn) {
  certPrevBtn.addEventListener('click', () => {
    prevCertSlide();
    stopCertAutoPlay();
    startCertAutoPlay();
  });
}

if (certIndicators) {
  const indicators = certIndicators.querySelectorAll('.carousel-indicator');
  indicators.forEach((indicator, index) => {
    indicator.addEventListener('click', () => {
      goToCertSlide(index);
      stopCertAutoPlay();
      startCertAutoPlay();
    });
  });
}

// Start autoplay if carousel exists
if (certificationsCarousel && certItems && certItems.length > 0) {
  startCertAutoPlay();

  // Pause autoplay on hover
  certificationsCarousel.addEventListener('mouseenter', stopCertAutoPlay);
  certificationsCarousel.addEventListener('mouseleave', startCertAutoPlay);

  // Handle window resize
  let resizeTimeout;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
      updateCertCarousel();
    }, 250);
  });
}

// Crisis Carousel
const crisisCarousel = document.getElementById('crisis-carousel');
const crisisPrevBtn = document.getElementById('crisis-prev');
const crisisNextBtn = document.getElementById('crisis-next');
const crisisIndicators = document.getElementById('crisis-indicators');
const crisisItems = crisisCarousel?.querySelectorAll('.crisis-item');

let currentCrisisSlide = 0;
let crisisAutoPlayInterval;

function updateCrisisCarousel() {
  if (!crisisCarousel || !crisisItems) return;

  const itemWidth = crisisItems[0].offsetWidth + 24; // width + gap
  crisisCarousel.scrollTo({
    left: currentCrisisSlide * itemWidth,
    behavior: 'smooth'
  });

  // Update indicators
  if (crisisIndicators) {
    const indicators = crisisIndicators.querySelectorAll('.carousel-indicator');
    indicators.forEach((indicator, index) => {
      indicator.classList.toggle('active', index === currentCrisisSlide);
    });
  }
}

function nextCrisisSlide() {
  if (!crisisItems) return;
  currentCrisisSlide = (currentCrisisSlide + 1) % crisisItems.length;
  updateCrisisCarousel();
}

function prevCrisisSlide() {
  if (!crisisItems) return;
  currentCrisisSlide = (currentCrisisSlide - 1 + crisisItems.length) % crisisItems.length;
  updateCrisisCarousel();
}

function goToCrisisSlide(index) {
  if (!crisisItems) return;
  currentCrisisSlide = index;
  updateCrisisCarousel();
}

function startCrisisAutoPlay() {
  crisisAutoPlayInterval = setInterval(nextCrisisSlide, 5000);
}

function stopCrisisAutoPlay() {
  if (crisisAutoPlayInterval) {
    clearInterval(crisisAutoPlayInterval);
    crisisAutoPlayInterval = null;
  }
}

if (crisisNextBtn) {
  crisisNextBtn.addEventListener('click', () => {
    nextCrisisSlide();
    stopCrisisAutoPlay();
    startCrisisAutoPlay();
  });
}

if (crisisPrevBtn) {
  crisisPrevBtn.addEventListener('click', () => {
    prevCrisisSlide();
    stopCrisisAutoPlay();
    startCrisisAutoPlay();
  });
}

if (crisisIndicators) {
  const indicators = crisisIndicators.querySelectorAll('.carousel-indicator');
  indicators.forEach((indicator, index) => {
    indicator.addEventListener('click', () => {
      goToCrisisSlide(index);
      stopCrisisAutoPlay();
      startCrisisAutoPlay();
    });
  });
}

// Start autoplay if carousel exists
if (crisisCarousel && crisisItems && crisisItems.length > 0) {
  startCrisisAutoPlay();

  // Pause autoplay on hover
  crisisCarousel.addEventListener('mouseenter', stopCrisisAutoPlay);
  crisisCarousel.addEventListener('mouseleave', startCrisisAutoPlay);

  // Handle window resize
  let crisisResizeTimeout;
  window.addEventListener('resize', () => {
    clearTimeout(crisisResizeTimeout);
    crisisResizeTimeout = setTimeout(() => {
      updateCrisisCarousel();
    }, 250);
  });
}

// Reviews Carousel
const reviewsCarousel = document.getElementById('reviews-carousel');
const reviewPrevBtn = document.getElementById('review-prev');
const reviewNextBtn = document.getElementById('review-next');
const reviewIndicators = document.getElementById('review-indicators');
const reviewItems = reviewsCarousel?.querySelectorAll('.review-item');

let currentReviewSlide = 0;
let reviewAutoPlayInterval;
let reviewsPerView = 3;

function getReviewsPerView() {
  if (window.innerWidth <= 768) return 1;
  if (window.innerWidth <= 1024) return 2;
  return 3;
}

function updateReviewsCarousel() {
  if (!reviewsCarousel || !reviewItems || reviewItems.length === 0) return;

  reviewsPerView = getReviewsPerView();
  const itemWidth = reviewItems[0].offsetWidth + 24; // width + gap
  const scrollAmount = currentReviewSlide * itemWidth * reviewsPerView;

  reviewsCarousel.scrollTo({
    left: scrollAmount,
    behavior: 'smooth'
  });

  // Update indicators
  if (reviewIndicators) {
    const indicators = reviewIndicators.querySelectorAll('.review-indicator');
    indicators.forEach((indicator, index) => {
      indicator.classList.toggle('active', index === currentReviewSlide);
    });
  }
}

function nextReviewSlide() {
  if (!reviewItems) return;
  reviewsPerView = getReviewsPerView();
  const maxSlides = Math.max(0, reviewItems.length - reviewsPerView);
  currentReviewSlide = (currentReviewSlide + 1) % (maxSlides + 1);
  updateReviewsCarousel();
}

function prevReviewSlide() {
  if (!reviewItems) return;
  reviewsPerView = getReviewsPerView();
  const maxSlides = Math.max(0, reviewItems.length - reviewsPerView);
  currentReviewSlide = (currentReviewSlide - 1 + maxSlides + 1) % (maxSlides + 1);
  updateReviewsCarousel();
}

function goToReviewSlide(index) {
  if (!reviewItems) return;
  currentReviewSlide = index;
  updateReviewsCarousel();
}

function startReviewAutoPlay() {
  reviewAutoPlayInterval = setInterval(nextReviewSlide, 5000);
}

function stopReviewAutoPlay() {
  if (reviewAutoPlayInterval) {
    clearInterval(reviewAutoPlayInterval);
    reviewAutoPlayInterval = null;
  }
}

// Create indicators dynamically
if (reviewIndicators && reviewItems) {
  const maxSlides = Math.max(0, reviewItems.length - reviewsPerView + 1);
  for (let i = 0; i < maxSlides; i++) {
    const indicator = document.createElement('button');
    indicator.className = 'review-indicator';
    if (i === 0) indicator.classList.add('active');
    indicator.setAttribute('aria-label', `Go to review group ${i + 1}`);
    indicator.setAttribute('data-slide', i);
    indicator.addEventListener('click', () => {
      goToReviewSlide(i);
      stopReviewAutoPlay();
      startReviewAutoPlay();
    });
    reviewIndicators.appendChild(indicator);
  }
}

if (reviewNextBtn) {
  reviewNextBtn.addEventListener('click', () => {
    nextReviewSlide();
    stopReviewAutoPlay();
    startReviewAutoPlay();
  });
}

if (reviewPrevBtn) {
  reviewPrevBtn.addEventListener('click', () => {
    prevReviewSlide();
    stopReviewAutoPlay();
    startReviewAutoPlay();
  });
}

// Start autoplay if carousel exists
if (reviewsCarousel && reviewItems && reviewItems.length > 0) {
  // Initial update
  updateReviewsCarousel();
  // Setup truncation with a small delay to ensure DOM is ready
  setTimeout(() => {
    setupReviewTruncation();
  }, 100);
  startReviewAutoPlay();

  // Pause autoplay on hover
  reviewsCarousel.addEventListener('mouseenter', stopReviewAutoPlay);
  reviewsCarousel.addEventListener('mouseleave', startReviewAutoPlay);

  // Handle window resize
  let reviewResizeTimeout;
  window.addEventListener('resize', () => {
    clearTimeout(reviewResizeTimeout);
    reviewResizeTimeout = setTimeout(() => {
      reviewsPerView = getReviewsPerView();
      currentReviewSlide = 0;
      updateReviewsCarousel();
      setupReviewTruncation();

      // Recreate indicators on resize
      if (reviewIndicators) {
        reviewIndicators.innerHTML = '';
        const maxSlides = Math.max(0, reviewItems.length - reviewsPerView + 1);
        for (let i = 0; i < maxSlides; i++) {
          const indicator = document.createElement('button');
          indicator.className = 'review-indicator';
          if (i === 0) indicator.classList.add('active');
          indicator.setAttribute('aria-label', `Go to review group ${i + 1}`);
          indicator.setAttribute('data-slide', i);
          indicator.addEventListener('click', () => {
            goToReviewSlide(i);
            stopReviewAutoPlay();
            startReviewAutoPlay();
          });
          reviewIndicators.appendChild(indicator);
        }
      }
    }, 250);
  });
}

// Review Truncation and Modal
const reviewModal = document.getElementById('review-modal');
const reviewModalClose = document.getElementById('review-modal-close');
const reviewModalAuthor = document.getElementById('review-modal-author');
const reviewModalStars = document.getElementById('review-modal-stars');
const reviewModalText = document.getElementById('review-modal-text');

const MAX_REVIEW_CHARS = 200; // characters - show more content before truncating

function setupReviewTruncation() {
  // Re-query items to ensure we have the latest DOM
  const reviewsCarouselEl = document.getElementById('reviews-carousel');
  if (!reviewsCarouselEl) {
    return false;
  }

  const items = reviewsCarouselEl.querySelectorAll('.review-item');
  if (!items || items.length === 0) {
    return false;
  }

  let processedCount = 0;

  items.forEach((reviewItem) => {
    const reviewText = reviewItem.querySelector('.review-text');
    if (!reviewText) return;

    // Remove existing "Read More" button if it exists
    const existingReadMore = reviewItem.querySelector('.review-read-more');
    if (existingReadMore) {
      existingReadMore.remove();
    }

    // Get full text - use data attribute if exists, otherwise get current text
    let fullText = reviewText.getAttribute('data-full-text');
    if (!fullText) {
      fullText = reviewText.textContent.trim();
      reviewText.setAttribute('data-full-text', fullText);
    }

    // Check if content exceeds character limit
    if (fullText.length > MAX_REVIEW_CHARS) {
      const truncatedText = fullText.substring(0, MAX_REVIEW_CHARS) + '...';
      const isExpanded = reviewText.classList.contains('expanded');

      // Only truncate if not already expanded
      if (!isExpanded) {
        reviewText.textContent = truncatedText;
      }
      reviewText.classList.add('truncated');

      // Always create a new "Read More" button
      const readMoreBtn = document.createElement('span');
      readMoreBtn.className = 'review-read-more';
      readMoreBtn.textContent = isExpanded ? 'Hide' : 'Read more';
      readMoreBtn.setAttribute('aria-label', 'Read full review');

      // Store references for the click handler using closure
      readMoreBtn.addEventListener('click', (function (textEl, fullTextVal, truncatedTextVal) {
        return function (e) {
          e.preventDefault();
          e.stopPropagation();

          const isCurrentlyExpanded = textEl.classList.contains('expanded');

          if (isCurrentlyExpanded) {
            textEl.textContent = truncatedTextVal;
            textEl.classList.remove('expanded');
            this.textContent = 'Read more';
          } else {
            textEl.textContent = fullTextVal;
            textEl.classList.add('expanded');
            this.textContent = 'Hide';
          }
        };
      })(reviewText, fullText, truncatedText));

      // Insert "Read More" right after the review text
      reviewText.insertAdjacentElement('afterend', readMoreBtn);
      processedCount++;
    } else {
      reviewText.textContent = fullText;
      reviewText.classList.remove('truncated');
    }
  });

  return processedCount > 0;
}

// Initialize truncation when DOM is ready - ensure it runs after page load
function initializeReviewTruncation() {
  let attempts = 0;
  const maxAttempts = 5;

  const trySetup = () => {
    attempts++;
    const success = setupReviewTruncation();

    // If not successful and we haven't exceeded max attempts, try again
    if (!success && attempts < maxAttempts) {
      setTimeout(trySetup, 200);
    }
  };

  // Start trying immediately
  trySetup();

  // Also try after delays to catch late-loading content
  setTimeout(trySetup, 300);
  setTimeout(trySetup, 600);
}

// Run on DOM ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeReviewTruncation);
} else {
  // DOM already loaded
  initializeReviewTruncation();
}

// Also run on window load to catch any late-loading content
window.addEventListener('load', () => {
  setTimeout(() => {
    setupReviewTruncation();
  }, 100);
});

// Force setup after a delay to ensure it runs
setTimeout(() => {
  setupReviewTruncation();
}, 1000);

// -------- News fetch/render --------
function escapeHtml(str) {
  if (!str) return '';
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Share functionality
function getShareUrl(platform, url, title, text) {
  const encodedUrl = encodeURIComponent(url);
  const encodedTitle = encodeURIComponent(title);
  const shareText = text ? encodeURIComponent(text.substring(0, 100)) : encodedTitle;

  switch (platform) {
    case 'whatsapp':
      return `https://wa.me/?text=${encodedTitle}%20${encodedUrl}`;
    case 'facebook':
      return `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
    case 'twitter':
      return `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedTitle}`;
    case 'linkedin':
      return `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
    case 'copy':
      return url;
    default:
      return url;
  }
}

function shareToPlatform(platform, url, title, text) {
  const shareUrl = getShareUrl(platform, url, title, text);

  if (platform === 'copy') {
    navigator.clipboard.writeText(shareUrl).then(() => {
      // Show a temporary success message
      const message = document.createElement('div');
      message.className = 'share-copy-message';
      message.textContent = 'Link copied to clipboard!';
      document.body.appendChild(message);
      setTimeout(() => {
        message.classList.add('show');
      }, 10);
      setTimeout(() => {
        message.classList.remove('show');
        setTimeout(() => message.remove(), 300);
      }, 2000);
    }).catch(() => {
      alert('Failed to copy link. Please try again.');
    });
  } else {
    window.open(shareUrl, '_blank', 'width=600,height=400,noopener,noreferrer');
  }
}

function createShareButtons(slug, title, summary) {
  if (!slug) return '';

  return `
    <div class="news-share">
      <span class="news-share-label">Share:</span>
      <div class="news-share-buttons">
        <button type="button" class="news-share-btn news-share-whatsapp" data-platform="whatsapp" aria-label="Share on WhatsApp" title="Share on WhatsApp">
          <span class="news-share-icon">💬</span>
        </button>
        <button type="button" class="news-share-btn news-share-facebook" data-platform="facebook" aria-label="Share on Facebook" title="Share on Facebook">
          <span class="news-share-icon">f</span>
        </button>
        <button type="button" class="news-share-btn news-share-twitter" data-platform="twitter" aria-label="Share on Twitter" title="Share on Twitter">
          <span class="news-share-icon">🐦</span>
        </button>
        <button type="button" class="news-share-btn news-share-linkedin" data-platform="linkedin" aria-label="Share on LinkedIn" title="Share on LinkedIn">
          <span class="news-share-icon">in</span>
        </button>
        <button type="button" class="news-share-btn news-share-copy" data-platform="copy" aria-label="Copy link" title="Copy link">
          <span class="news-share-icon">🔗</span>
        </button>
      </div>
    </div>
  `;
}

function renderNews(items) {
  const container = document.getElementById('news-list');
  if (!container) return;

  if (!items || items.length === 0) {
    container.innerHTML = '<div class="news-empty">No news available yet.</div>';
    return;
  }

  const cards = items.map((item) => {
    const dateStr = item.created_at ? new Date(item.created_at).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : '';
    const sourceLink = item.source_url ? `<a class="news-source" href="#" data-source-url="${escapeHtml(item.source_url)}" target="_blank" rel="noopener">Read full article</a>` : '';
    const summary = item.summary || '';
    const title = escapeHtml(item.title || '');
    const image = item.image_url ? `<div class="news-thumb"><img src="${escapeHtml(item.image_url)}" alt="News image"></div>` : '';
    const slug = item.slug ? escapeHtml(item.slug) : '';
    const linkStart = slug ? `<a href="/news/${slug}" class="news-link">` : '';
    const linkEnd = slug ? `</a>` : '';
    const shareButtons = createShareButtons(slug, title, summary);
    return `
      <article class="news-card news-card-home expandable" data-slug="${slug || ''}" data-title="${title}" data-summary="${escapeHtml(summary)}">
        ${linkStart}${image}${linkEnd}
        <div class="news-card-body-home">
          <div class="news-card-date-home">${dateStr}</div>
          ${linkStart}<h3>${title}</h3>${linkEnd}
          <div class="news-card-content">
            <div class="news-summary">${summary}</div>
            <div class="news-meta">
              ${sourceLink}
              ${shareButtons}
            </div>
          </div>
        </div>
        <button class="news-card-toggle" aria-label="Expand news card" aria-expanded="false">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
      </article>
    `;
  }).join('');

  container.innerHTML = cards;

  // Initialize expandable cards for homepage
  initExpandableNewsCardsHome();

  // Add click handlers for source links to redirect to actual source URL
  const sourceLinks = container.querySelectorAll('.news-source[data-source-url]');
  sourceLinks.forEach((link) => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      const sourceUrl = this.getAttribute('data-source-url');
      if (sourceUrl) {
        window.open(sourceUrl, '_blank', 'noopener,noreferrer');
      }
    });
  });

  // Add click handlers for share buttons
  const shareButtons = container.querySelectorAll('.news-share-btn[data-platform]');
  shareButtons.forEach((btn) => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      const platform = this.getAttribute('data-platform');
      const articleCard = this.closest('.news-card');
      if (!articleCard) return;

      const slug = articleCard.getAttribute('data-slug');
      const title = articleCard.getAttribute('data-title') || '';
      const summary = articleCard.getAttribute('data-summary') || '';

      if (!slug) return;

      const baseUrl = window.location.origin;
      const articleUrl = `${baseUrl}/news/${slug}`;

      shareToPlatform(platform, articleUrl, title, summary);
    });
  });
}

function initExpandableNewsCardsHome() {
  const newsCards = document.querySelectorAll('.news-card-home.expandable');

  newsCards.forEach((card) => {
    const toggle = card.querySelector('.news-card-toggle');
    const content = card.querySelector('.news-card-content');

    if (!toggle || !content) {
      return;
    }

    // Set initial state (collapsed by default)
    if (!card.classList.contains('expanded')) {
      toggle.classList.remove('expanded');
      toggle.setAttribute('aria-expanded', 'false');
    } else {
      toggle.classList.add('expanded');
      toggle.setAttribute('aria-expanded', 'true');
    }

    // Toggle on click
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();

      const isExpanded = card.classList.contains('expanded');

      if (isExpanded) {
        card.classList.remove('expanded');
        toggle.classList.remove('expanded');
        toggle.setAttribute('aria-expanded', 'false');
      } else {
        card.classList.add('expanded');
        toggle.classList.add('expanded');
        toggle.setAttribute('aria-expanded', 'true');
      }
    });

    // Prevent card link clicks when clicking toggle
    const cardLinks = card.querySelectorAll('.news-link');
    cardLinks.forEach(link => {
      link.addEventListener('click', function (e) {
        if (e.target.closest('.news-card-toggle')) {
          e.preventDefault();
          e.stopPropagation();
        }
      });
    });
  });
}

function loadNews() {
  const container = document.getElementById('news-list');
  if (!container) return;

  fetch('/api/news.php?limit=3')
    .then((res) => res.json())
    .then((data) => {
      if (data && data.success) {
        renderNews(data.data);
      } else {
        container.innerHTML = '<div class="news-empty">Unable to load news right now.</div>';
      }
    })
    .catch(() => {
      container.innerHTML = '<div class="news-empty">Unable to load news right now.</div>';
    });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', loadNews);
} else {
  loadNews();
}

// Expandable Sections for Mobile
function initExpandableSections() {
  const expandableSections = document.querySelectorAll('.section.expandable');

  if (expandableSections.length === 0) {
    // Retry if sections aren't loaded yet
    setTimeout(initExpandableSections, 100);
    return;
  }

  expandableSections.forEach((section) => {
    const toggle = section.querySelector('.section-toggle');
    const content = section.querySelector('.section-content');

    if (!toggle || !content) {
      console.warn('Missing toggle or content for expandable section:', section);
      return;
    }

    // Check if we're on mobile
    const isMobile = () => window.matchMedia('(max-width: 768px)').matches;

    // Initialize state based on screen size
    const updateSectionState = () => {
      if (isMobile()) {
        // On mobile, start collapsed
        if (!section.classList.contains('expanded')) {
          section.classList.remove('expanded');
          toggle.setAttribute('aria-expanded', 'false');
          toggle.classList.remove('expanded');
        }
      } else {
        // On desktop, always show content
        section.classList.add('expanded');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.classList.add('expanded');
      }
    };

    // Set initial state
    updateSectionState();

    // Toggle on button click
    toggle.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();

      if (isMobile()) {
        const isExpanded = section.classList.contains('expanded');

        if (isExpanded) {
          section.classList.remove('expanded');
          toggle.setAttribute('aria-expanded', 'false');
          toggle.classList.remove('expanded');
        } else {
          section.classList.add('expanded');
          toggle.setAttribute('aria-expanded', 'true');
          toggle.classList.add('expanded');
        }
      }
    });

    // Update on window resize
    let resizeTimeout;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(() => {
        updateSectionState();
      }, 250);
    });
  });
}

// Initialize expandable sections when DOM is ready
function waitForSections() {
  if (document.querySelector('.section.expandable')) {
    initExpandableSections();
  } else {
    setTimeout(waitForSections, 100);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', waitForSections);
} else {
  waitForSections();
}


// --- Self-hosted Math CAPTCHA & Honeypot Integration ---
(function () {
  function getApiBase() {
    const scriptSource = document.querySelector('script[src*="script.js"]')?.src;
    if (scriptSource) return scriptSource.replace('script.js', 'api/');
    return '/api/';
  }

  function ensureCaptchaFields(form) {
    if (!form) return;
    const prefix = form.id === 'modal-contact-form' ? 'modal_' : '';
    const submitBtn = form.querySelector('button[type="submit"]');
    if (!submitBtn) return;

    // Ensure honeypot field exists
    if (!form.querySelector('input[name="website"]')) {
      const hpWrap = document.createElement('div');
      hpWrap.setAttribute('aria-hidden', 'true');
      hpWrap.style.cssText = 'position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;';
      const hpLabel = document.createElement('label');
      hpLabel.htmlFor = prefix + 'website';
      hpLabel.textContent = 'Website';
      const hpInput = document.createElement('input');
      hpInput.type = 'text';
      hpInput.id = prefix + 'website';
      hpInput.name = 'website';
      hpInput.tabIndex = -1;
      hpInput.autocomplete = 'off';
      hpWrap.appendChild(hpLabel);
      hpWrap.appendChild(hpInput);
      form.insertBefore(hpWrap, submitBtn);
    }

    // Ensure math captcha group exists
    if (!form.querySelector('.math-captcha-group')) {
      const group = document.createElement('div');
      group.className = 'form-group math-captcha-group';
      group.style.marginBottom = '20px';

      const label = document.createElement('label');
      label.htmlFor = prefix + 'captcha_answer';
      label.appendChild(document.createTextNode('Security Check: What is '));
      const qSpan = document.createElement('span');
      qSpan.className = 'captcha-question';
      qSpan.textContent = '...';
      label.appendChild(qSpan);
      label.appendChild(document.createTextNode('?'));

      const row = document.createElement('div');
      row.style.cssText = 'display:flex;gap:8px;align-items:center;';

      const input = document.createElement('input');
      input.type = 'number';
      input.id = prefix + 'captcha_answer';
      input.name = 'captcha_answer';
      input.setAttribute('inputmode', 'numeric');
      input.placeholder = 'Answer';
      input.required = true;
      input.style.cssText = 'flex:1;min-width:0;';

      const refreshBtn = document.createElement('button');
      refreshBtn.type = 'button';
      refreshBtn.className = 'captcha-refresh-btn';
      refreshBtn.setAttribute('aria-label', 'Refresh security check');
      refreshBtn.title = 'New question';
      refreshBtn.innerHTML = '&#8635; Refresh';
      refreshBtn.style.cssText = 'padding:10px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#f8fafc;color:#1e293b;cursor:pointer;font-size:14px;white-space:nowrap;';

      row.appendChild(input);
      row.appendChild(refreshBtn);
      group.appendChild(label);
      group.appendChild(row);
      form.insertBefore(group, submitBtn);
    }

    // Wire refresh button once
    const refreshBtn = form.querySelector('.captcha-refresh-btn');
    if (refreshBtn && !refreshBtn.dataset.bound) {
      refreshBtn.dataset.bound = 'true';
      refreshBtn.addEventListener('click', () => window.refreshMathCaptcha());
    }
  }

  window.refreshMathCaptcha = async function () {
    const questionEls = document.querySelectorAll('.captcha-question');
    const answerInputs = document.querySelectorAll('input[name="captcha_answer"]');
    if (!questionEls.length) return;

    answerInputs.forEach(input => { input.value = ''; });

    try {
      const response = await fetch(getApiBase() + 'captcha.php', {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store'
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const data = await response.json();
      questionEls.forEach(el => {
        el.textContent = data.question || '?';
      });
    } catch (e) {
      console.error('Failed to load security check', e);
      questionEls.forEach(el => {
        el.textContent = 'error';
      });
    }
  };

  function initMathCaptcha() {
    ensureCaptchaFields(document.getElementById('contact-form'));
    ensureCaptchaFields(document.getElementById('modal-contact-form'));
    window.refreshMathCaptcha();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMathCaptcha);
  } else {
    initMathCaptcha();
  }
})();
