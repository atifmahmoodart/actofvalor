// Shared header component - loads dynamically to reduce code duplication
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
  
  const headerHTML = `
    <header class="topbar">
      <div class="container">
        <div class="brand">
          <a href="/" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
            <div class="brand-mark"><img src="${basePath}assets/images/logo.png" alt="Act of Valor logo" class="logo-img"></div>
            <div class="brand-text">
              <span class="brand-name">Act of Valor</span>
              <span class="brand-tagline">Restoration Services</span>
            </div>
          </a>
        </div>
        <nav class="nav">
          <button class="nav-toggle" aria-label="Toggle navigation">
            <span></span><span></span><span></span>
          </button>
          <ul class="nav-links">
            <li><a href="${homeLink}">Home</a></li>
            <li class="has-dropdown">
              <a href="/category/services/">Services</a>
              <div class="dropdown">
                <a href="/category/services/mold-remediation/">Mold Remediation</a>
                <a href="/category/services/water-remediation/">Water Remediation</a>
                <a href="/category/services/water-damage-restoration/">Water Damage Restoration</a>
                <a href="/category/services/trauma-crime-scene-cleanup/">Trauma & Crime Scene Clean Up</a>
                <a href="/category/services/fire-remediation/">Fire Remediation</a>
                <a href="/category/services/sewer-remediation/">Sewer Remediation</a>
                <a href="/category/services/damage-restoration/">Damage Restoration</a>
              </div>
            </li>
            <li><a href="/about-us/">About Us</a></li>
            <li><a href="/our-mission/">Our Mission</a></li>
            <li><a href="/news/">News</a></li>
            <li><a href="/contact-us/">Contact Us</a></li>
          </ul>
          <button class="btn btn-secondary" id="open-estimate-modal" type="button">Get Free Estimate</button>
        </nav>
      </div>
    </header>
  `;
  
  // Insert header before the main element or at the start of body
  function loadHeader() {
    const existingHeader = document.querySelector('header.topbar');
    if (existingHeader) {
      return; // Header already exists
    }
    
    const main = document.querySelector('main');
    const body = document.body;
    
    if (main) {
      main.insertAdjacentHTML('beforebegin', headerHTML);
    } else {
      body.insertAdjacentHTML('afterbegin', headerHTML);
    }
  }
  
  // Initialize navigation after header is loaded
  function initNavigation() {
    // Use a global flag to prevent duplicate initialization
    if (window.__navigationInitialized) {
      return;
    }
    
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (!navToggle || !navLinks) {
      return;
    }
    
    // Mark as initialized
    window.__navigationInitialized = true;
    
    // Remove any existing listeners by cloning (like script.js does)
    const newToggle = navToggle.cloneNode(true);
    navToggle.parentNode.replaceChild(newToggle, navToggle);
    
    newToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      e.preventDefault();
      navLinks.classList.toggle('open');
    });

    // Close menu when clicking outside (only add once)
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

    // Initialize dropdowns - remove old listeners first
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

    // Initialize nav links (non-dropdown links only)
    const navLinkItems = document.querySelectorAll('.nav-links > li:not(.has-dropdown) > a');
    navLinkItems.forEach((link) => {
      // Clone to remove old listeners
      const newLink = link.cloneNode(true);
      link.parentNode.replaceChild(newLink, link);
      
      newLink.addEventListener('click', () => {
        const isMobile = window.matchMedia('(max-width: 900px)').matches;
        const currentNavLinks = document.querySelector('.nav-links');
        if (isMobile && currentNavLinks?.classList.contains('open')) {
          currentNavLinks.classList.remove('open');
        }
      });
    });
  }

  // Wait for header to load, then initialize navigation
  function waitForHeaderAndInit() {
    if (document.querySelector('.nav-toggle') && document.querySelector('.nav-links')) {
      initNavigation();
    } else {
      // Retry after a short delay
      setTimeout(waitForHeaderAndInit, 100);
    }
  }
  
  // Load header immediately if DOM is ready, otherwise wait
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      loadHeader();
      // Initialize after header loads
      setTimeout(waitForHeaderAndInit, 100);
    });
  } else {
    loadHeader();
    // Initialize after header loads
    setTimeout(waitForHeaderAndInit, 100);
  }
})();

