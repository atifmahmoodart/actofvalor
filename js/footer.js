// Shared footer component - loads dynamically to reduce code duplication
(function() {
  'use strict';
  
  // Determine the base path based on current page location
  function getBasePath() {
    const path = window.location.pathname;
    // Check if we're on the root index.html
    if (path === '/' || path === '/index.html' || path.endsWith('/index.html') && path.split('/').filter(Boolean).length <= 1) {
      return '';
    }
    // Count directory depth (excluding filename)
    const segments = path.split('/').filter(Boolean);
    // Remove the filename (index.html) from depth calculation
    const depth = segments.length - (segments[segments.length - 1] === 'index.html' ? 1 : 0);
    return depth > 0 ? '../'.repeat(depth) : '';
  }
  
  const basePath = getBasePath();
  const path = window.location.pathname;
  const isHomePage = path === '/' || path === '/index.html' || (path.endsWith('/index.html') && path.split('/').filter(Boolean).length <= 1);
  const homeLink = '/';
  
  const footerHTML = `
    <footer class="footer">
      <div class="footer-top">
        <div class="container footer-inner">
          <div class="footer-brand">
            <div class="footer-logo">
              <a href="${homeLink}" class="footer-logo-link">
                <div class="brand-mark"><img src="${basePath}assets/images/logo.png" alt="Act of Valor logo" class="logo-img"></div>
                <div class="brand-text">
                  <span class="brand-name">Act of Valor</span>
                  <span class="brand-tagline">Restoration Services</span>
                </div>
              </a>
            </div>
            <p class="footer-desc">Expert restoration for water, fire, mold, and trauma damage, restoring your property quickly and safely. Professional 24/7 restoration services in Smyrna, GA.</p>
            <div class="footer-social">
              <a href="https://www.facebook.com/ActofValorLLCBiohazardMoldWaterRestoration" aria-label="Facebook" class="social-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M22 12a10 10 0 1 0-11.56 9.9v-7h-2.1V12h2.1V9.8c0-2.07 1.23-3.22 3.12-3.22.9 0 1.85.16 1.85.16v2.03h-1.04c-1.02 0-1.34.63-1.34 1.28V12h2.28l-.37 2.9h-1.9v7A10 10 0 0 0 22 12"/></svg>
              </a>
              <a href="https://www.instagram.com/actofvalorbiohazardmoldwater/" aria-label="Instagram" class="social-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm11 1.5a1 1 0 1 1 0 2 1 1 0 0 1 0-2zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>
              </a>
              <a href="https://www.linkedin.com/in/biohazardmoldwaterrestoration/" aria-label="LinkedIn" class="social-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.5 2h-17A1.5 1.5 0 0 0 2 3.5v17A1.5 1.5 0 0 0 3.5 22h17a1.5 1.5 0 0 0 1.5-1.5v-17A1.5 1.5 0 0 0 20.5 2zM8 19H5v-9h3zM6.5 8.25A1.75 1.75 0 1 1 8.3 6.5a1.78 1.78 0 0 1-1.8 1.75zM19 19h-3v-4.74c0-1.42-.6-1.93-1.38-1.93A1.74 1.74 0 0 0 13 14.19a.66.66 0 0 0 0 .14V19h-3v-9h2.9v1.3a3.11 3.11 0 0 1 2.7-1.4c1.55 0 3.36.86 3.36 3.66z"/></svg>
              </a>
              <a href="https://nextdoor.com/pages/act-of-valor-atlanta-ga/" aria-label="Nextdoor" class="social-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 6.5a1.5 1.5 0 0 1 2.25-1.3l13 7.5a1.5 1.5 0 0 1 0 2.6l-13 7.5A1.5 1.5 0 0 1 3 21.5V6.5z"/></svg>
              </a>
              <a href="https://www.yelp.com/biz/act-of-valor-atlanta-9?osq=Damage+restoration&override_cta=Request+pricing+%26+availability" aria-label="Yelp" class="social-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.3 2.2c.2-.8-.6-1.5-1.4-1.2L9 2.1c-.6.2-.9.9-.7 1.5l1.8 5c.2.7 1.1 1 1.7.6.5-.3.8-.9.7-1.4l.8-5.6zM7.4 7.6 3 5.2c-.7-.4-1.6.2-1.5 1l.4 5.5c.1.7.7 1.2 1.4 1.1.6-.1 1-.6 1.1-1.2l.8-3.8c.1-.6-.1-1.2-.6-1.5zM8 13.6l-4.6.6c-.8.1-1.1 1.2-.4 1.7l4 2.5c.6.4 1.5.2 1.8-.5.3-.6.1-1.3-.4-1.7l-1.8-1.3c-.4-.3-.7-.8-.6-1.3zm3.3 1.9-.8 5.4c-.1.8.7 1.4 1.5 1.1l3.1-1.4c.6-.3.9-1 .6-1.6l-2.1-4.2c-.3-.7-1.2-.9-1.7-.4-.4.3-.7.7-.6 1.1zM19.3 9l-4.9-.2c-.7 0-1.3.6-1.2 1.3.1.5.4 1 .9 1.1l4.8 1.6c.8.3 1.6-.4 1.5-1.3l-.5-2.7c-.1-.8-.8-1.4-1.6-1.3z"/></svg>
              </a>
            </div>
          </div>

          <div class="footer-links">
            <h4 class="footer-heading">Quick Links</h4>
            <ul class="footer-link-list">
              <li><a href="${homeLink}">Home</a></li>
              <li><a href="/about-us/">About Us</a></li>
              <li><a href="/our-mission/">Our Mission</a></li>
              <li><a href="/category/services/">Services</a></li>
              <li><a href="/why-choose-us/">Why Choose Us</a></li>
              <li><a href="/contact-us/">Contact Us</a></li>
              <li><a href="/privacy-policy/">Privacy Policy</a></li>
            </ul>
          </div>

          <div class="footer-contact">
            <h4 class="footer-heading">Contact</h4>
            <ul class="footer-contact-list">
              <li>
                <a href="tel:+14708819911" class="contact-item">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                  <span>(470) 881-9911</span>
                </a>
              </li>
              <li>
                <a href="mailto:info@actofvalorllc.com" class="contact-item">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                  <span>info@actofvalorllc.com</span>
                </a>
              </li>
              <li class="contact-info">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                <span>Smyrna, GA & Surrounding Areas</span>
              </li>
              <li class="contact-info">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                <span>24/7 Emergency Service</span>
              </li>
              <li class="contact-info">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
                <span>Licensed & Insured</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <div class="container">
          <div class="footer-meta">
            <p class="copyright">© <span id="year"></span> Act of Valor LLC. All Rights Reserved.</p>
            <div class="footer-legal">
              <a href="/privacy-policy/">Privacy Policy</a>
              <span class="separator">•</span>
              <a href="/contact-us/">Terms of Service</a>
            </div>
          </div>
        </div>
      </div>
    </footer>
  `;
  
  // Insert footer at the end of body (after all content including modals)
  function loadFooter() {
    const existingFooter = document.querySelector('footer.footer');
    if (existingFooter) {
      // Footer already exists, just update the year if needed
      const yearSpan = document.getElementById('year');
      if (yearSpan && !yearSpan.textContent) {
        yearSpan.textContent = new Date().getFullYear();
      }
      return;
    }
    
    // Always insert at the end of body to ensure it comes after modals and all content
    const body = document.body;
    if (body) {
      body.insertAdjacentHTML('beforeend', footerHTML);
      
      // Set current year after a brief delay to ensure the element exists
      setTimeout(function() {
        const yearSpan = document.getElementById('year');
        if (yearSpan) {
          yearSpan.textContent = new Date().getFullYear();
        }
      }, 10);
    }
  }
  
  // Load footer - try multiple times to ensure it loads
  function initFooter() {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function() {
        loadFooter();
        // Also try after a short delay to ensure all content is loaded
        setTimeout(loadFooter, 100);
      });
    } else {
      loadFooter();
      // Also try after a short delay to ensure all content is loaded
      setTimeout(loadFooter, 100);
    }
  }
  
  initFooter();
})();
