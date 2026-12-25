/**
 * Skillam — Public Website Interactive Controller
 * Handles hero track switcher, stat counters, course filters, accordions,
 * testimonial carousel, batch countdown, gallery filter + lightbox, and
 * Admission Enquiry submission (DB API + Google Apps Script sync).
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    initHeroTracks();
    initStatCounters();
    initCourseTabs();
    initAccordions();
    initTestimonials();
    initCountdown();
    initGallery();
    initEnquiryForms();
    initEnquireButtons();
    initScrollReveal();
  });

  function initStatCounters() {
    const statEls = document.querySelectorAll('.pub-stat-value');
    if (!statEls.length) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) return;

    function animateValue(el) {
      if (el.dataset.counted === '1') return;
      el.dataset.counted = '1';
      const raw = el.textContent.trim();
      const match = raw.match(/^([^\d]*)(\d[\d,]*)(.*)$/);
      if (!match) return;

      const prefix = match[1];
      const target = parseInt(match[2].replace(/,/g, ''), 10);
      const suffix = match[3];
      if (!target || target <= 1) return;

      const hasComma = match[2].includes(',');
      const duration = 900;
      const start = performance.now();

      function frame(now) {
        const elapsed = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        const val = Math.round(target * eased);
        el.textContent = prefix + (hasComma ? val.toLocaleString('en-IN') : String(val)) + suffix;
        if (elapsed < 1) {
          requestAnimationFrame(frame);
        } else {
          el.textContent = raw;
        }
      }
      requestAnimationFrame(frame);
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          animateValue(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.35 });

    statEls.forEach(function (el) { observer.observe(el); });
  }

  function initHeroTracks() {
    const buttons = document.querySelectorAll('.pub-track-btn[data-track]');
    const rotator = document.getElementById('heroRotator');
    const previewImg = document.getElementById('heroPreviewImg');
    const floatTitle = document.getElementById('heroFloatTitle');
    const floatDesc = document.getElementById('heroFloatDesc');
    const floatLink = document.getElementById('heroFloatLink');

    if (!buttons.length || !rotator) return;

    const tracks = {
      cabin: {
        label: 'Cabin Crew & Air Hostess',
        img: previewImg ? previewImg.getAttribute('data-img-cabin') : '',
        title: 'Pay After Placement Available',
        desc: 'Cabin Crew, Ground Staff & AO/CS Programs',
        href: floatLink ? (floatLink.getAttribute('data-url-cabin') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      ground: {
        label: 'Airport Ground Staff & AO/CS',
        img: previewImg ? previewImg.getAttribute('data-img-ground') : '',
        title: 'Airport Operations & Customer Service',
        desc: 'Check-in, Boarding, Security & Hospitality',
        href: floatLink ? (floatLink.getAttribute('data-url-ground') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      aocs: {
        label: 'AO/CS & Airline Hospitality',
        img: previewImg ? previewImg.getAttribute('data-img-aocs') : '',
        title: 'Airport Operations & Customer Service',
        desc: 'Ticketing, Security & Passenger Assistance',
        href: floatLink ? (floatLink.getAttribute('data-url-aocs') || floatLink.getAttribute('data-url-aviation')) : '#'
      },
      aviation: {
        label: 'Complete Aviation Training',
        img: previewImg ? previewImg.getAttribute('data-img-aviation') : '',
        title: 'Flagship Aviation Program',
        desc: 'In-flight Safety, Grooming & Placement Support',
        href: floatLink ? floatLink.getAttribute('data-url-aviation') : '#'
      },
      english: {
        label: 'Spoken English & Personality',
        img: previewImg ? previewImg.getAttribute('data-img-english') : '',
        title: 'Fluent Communication & Confidence',
        desc: 'Spoken English, GD & Interview Readiness',
        href: floatLink ? floatLink.getAttribute('data-url-english') : '#'
      },
      computer: {
        label: 'Basic & Advanced Computer',
        img: previewImg ? previewImg.getAttribute('data-img-computer') : '',
        title: '100% Practical Computer Lab',
        desc: 'MS Office, Advanced Excel & IT Skills',
        href: floatLink ? floatLink.getAttribute('data-url-computer') : '#'
      }
    };

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const key = btn.getAttribute('data-track');
        const info = tracks[key];
        if (!info) return;

        buttons.forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');

        rotator.textContent = info.label;
        if (previewImg && info.img) {
          previewImg.classList.add('is-switching');
          setTimeout(function () {
            previewImg.src = info.img;
            previewImg.classList.remove('is-switching');
          }, 120);
        }
        if (floatTitle) floatTitle.textContent = info.title;
        if (floatDesc) floatDesc.textContent = info.desc;
        if (floatLink && info.href) floatLink.href = info.href;
      });
    });
  }

  function initCourseTabs() {
    const tabGroups = document.querySelectorAll('[data-filter-group="courses"]');
    tabGroups.forEach(function (group) {
      const buttons = group.querySelectorAll('[data-course-cat]');
      const targetSelector = group.getAttribute('data-target') || '.pub-course-card';
      const cards = document.querySelectorAll(targetSelector);

      buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          const cat = btn.getAttribute('data-course-cat');
          buttons.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');

          cards.forEach(function (card) {
            const cardCat = card.getAttribute('data-course-cat');
            const show = cat === 'all' || cardCat === cat;
            card.style.display = show ? '' : 'none';
            if (show) {
              card.classList.remove('is-tab-entering');
              void card.offsetWidth;
              card.classList.add('is-tab-entering');
            }
          });
        });
      });
    });
  }

  function initAccordions() {
    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.pub-accordion-btn');
      if (!btn) return;
      const item = btn.closest('.pub-accordion-item');
      if (!item) return;

      const isOpen = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  function initTestimonials() {
    const card = document.getElementById('testimonialCard');
    if (!card || !Array.isArray(window.SKILLAM_TESTIMONIALS) || !window.SKILLAM_TESTIMONIALS.length) return;

    const list = window.SKILLAM_TESTIMONIALS;
    let idx = 0;

    const avatar = document.getElementById('testiAvatar');
    const name = document.getElementById('testiName');
    const role = document.getElementById('testiRole');
    const quote = document.getElementById('testiQuote');
    const indicator = document.getElementById('testiIndicator');
    const prevBtn = document.getElementById('testiPrev');
    const nextBtn = document.getElementById('testiNext');

    function render() {
      const item = list[idx];
      if (avatar && item.image) avatar.src = item.image;
      if (name) name.textContent = item.name;
      if (role) role.textContent = item.role;
      if (quote) quote.textContent = '"' + item.quote + '"';
      if (indicator) indicator.textContent = (idx + 1) + ' / ' + list.length;
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        idx = (idx - 1 + list.length) % list.length;
        render();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        idx = (idx + 1) % list.length;
        render();
      });
    }
  }

  function initCountdown() {
    const cdDays = document.getElementById('cdDays');
    const cdHours = document.getElementById('cdHours');
    const cdMins = document.getElementById('cdMinutes');
    const cdSecs = document.getElementById('cdSeconds');
    if (!cdDays || !cdHours || !cdMins || !cdSecs) return;

    const targetAttr = cdDays.getAttribute('data-target-date');
    let targetDate = targetAttr ? new Date(targetAttr) : null;
    if (!targetDate || isNaN(targetDate.getTime()) || targetDate <= new Date()) {
      const now = new Date();
      targetDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 10, 10, 0, 0);
    }

    function tick() {
      const diff = Math.max(0, targetDate.getTime() - Date.now());
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);

      cdDays.textContent = String(d).padStart(2, '0');
      cdHours.textContent = String(h).padStart(2, '0');
      cdMins.textContent = String(m).padStart(2, '0');
      cdSecs.textContent = String(s).padStart(2, '0');
    }

    tick();
    setInterval(tick, 1000);
  }

  function initGallery() {
    const filterBtns = document.querySelectorAll('[data-gallery-filter]');
    const items = Array.from(document.querySelectorAll('.pub-gallery-item'));
    const lightbox = document.getElementById('pubLightbox');
    const lbImg = document.getElementById('pubLightboxImg');
    const lbClose = document.getElementById('pubLightboxClose');
    const lbPrev = document.getElementById('pubLightboxPrev');
    const lbNext = document.getElementById('pubLightboxNext');

    if (filterBtns.length && items.length) {
      filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          const cat = btn.getAttribute('data-gallery-filter');
          filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');

          items.forEach(function (item) {
            const itemCat = item.getAttribute('data-category');
            const show = cat === 'all' || itemCat === cat;
            item.style.display = show ? '' : 'none';
            if (show) {
              item.classList.remove('is-tab-entering');
              void item.offsetWidth;
              item.classList.add('is-tab-entering');
            }
          });
        });
      });
    }

    if (!lightbox || !lbImg || !items.length) return;

    let currentIdx = 0;

    function visibleItems() {
      return items.filter(function (el) { return el.style.display !== 'none'; });
    }

    function openAt(index) {
      const vis = visibleItems();
      if (!vis.length) return;
      currentIdx = (index + vis.length) % vis.length;
      const img = vis[currentIdx].querySelector('img');
      if (img) {
        lbImg.src = img.src;
        lbImg.alt = img.alt || 'Skillam Gallery';
      }
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
    }

    function closeLb() {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
    }

    items.forEach(function (item) {
      item.addEventListener('click', function () {
        const vis = visibleItems();
        const idx = vis.indexOf(item);
        openAt(idx >= 0 ? idx : 0);
      });
    });

    if (lbClose) lbClose.addEventListener('click', closeLb);
    if (lbPrev) lbPrev.addEventListener('click', function () { openAt(currentIdx - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { openAt(currentIdx + 1); });

    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) closeLb();
    });

    document.addEventListener('keydown', function (e) {
      if (!lightbox.classList.contains('is-open')) return;
      if (e.key === 'Escape') closeLb();
      if (e.key === 'ArrowLeft') openAt(currentIdx - 1);
      if (e.key === 'ArrowRight') openAt(currentIdx + 1);
    });
  }

  function initEnquireButtons() {
    const categorySelect = document.getElementById('enquiryCategory');
    const courseSelect = document.getElementById('enquiryCourse');

    if (categorySelect && courseSelect) {
      categorySelect.addEventListener('change', function () {
        const chosenCat = categorySelect.value;
        const options = Array.from(courseSelect.options);
        options.forEach(function (opt) {
          if (!opt.value) return;
          const optCat = opt.getAttribute('data-category') || '';
          opt.hidden = Boolean(chosenCat && optCat !== chosenCat);
        });
        if (courseSelect.selectedOptions[0] && courseSelect.selectedOptions[0].hidden) {
          courseSelect.value = '';
        }
      });

      courseSelect.addEventListener('change', function () {
        const selectedOpt = courseSelect.selectedOptions[0];
        const optCat = selectedOpt ? selectedOpt.getAttribute('data-category') : '';
        if (optCat && categorySelect.value !== optCat) {
          categorySelect.value = optCat;
        }
      });
    }

    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.js-enquire-course');
      if (!btn) return;
      const courseName = btn.getAttribute('data-course');
      const categoryName = btn.getAttribute('data-category');
      const select = document.getElementById('enquiryCourse');
      const catSelect = document.getElementById('enquiryCategory');

      if (catSelect && categoryName) {
        catSelect.value = categoryName;
        Array.from(select ? select.options : []).forEach(function (opt) {
          if (!opt.value) return;
          opt.hidden = (opt.getAttribute('data-category') || '') !== categoryName;
        });
      }

      if (select && courseName) {
        select.value = courseName;
        select.classList.add('is-preselected-pulse');
        setTimeout(function () { select.classList.remove('is-preselected-pulse'); }, 1800);
      }

      const contactSection = document.getElementById('contact');
      if (contactSection) {
        contactSection.scrollIntoView({ behavior: 'smooth' });
        const nameInput = document.getElementById('enquiryName');
        if (nameInput) {
          setTimeout(function () { nameInput.focus({ preventScroll: true }); }, 450);
        }
      }
    });
  }

  function initScrollReveal() {
    const els = document.querySelectorAll('.cat-reveal');
    if (!els.length) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
      els.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });

    els.forEach(function (el) { observer.observe(el); });
  }

  function initEnquiryForms() {
    const forms = document.querySelectorAll('.js-enquiry-form');
    forms.forEach(function (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const statusBox = form.querySelector('.js-form-status');
        const submitBtn = form.querySelector('button[type="submit"]');

        const name = (form.querySelector('[name="name"]') || {}).value || '';
        const email = (form.querySelector('[name="email"]') || {}).value || '';
        const phone = (form.querySelector('[name="phone"]') || {}).value || '';
        const course = (form.querySelector('[name="course"]') || {}).value || '';

        if (name.trim().length < 2) {
          showStatus(statusBox, 'Please enter your full name.', 'error');
          return;
        }
        if (email.trim() !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
          showStatus(statusBox, 'Please enter a valid email address.', 'error');
          return;
        }
        if (phone.replace(/\D/g, '').length < 10) {
          showStatus(statusBox, 'Please enter a valid 10-digit mobile number.', 'error');
          return;
        }
        if (!course) {
          showStatus(statusBox, 'Please select a course.', 'error');
          return;
        }

        const cfg = window.SKILLAM_CONFIG || {};
        const formData = new FormData(form);
        if (cfg.csrfToken && !formData.has('csrf_token')) {
          formData.append('csrf_token', cfg.csrfToken);
        }

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = 'Submitting Enquiry...';
        }
        showStatus(statusBox, 'Sending your admission enquiry...', 'loading');

        try {
          const resp = await fetch(cfg.enquiryApiUrl || '/Skillam/api/enquiries.php', {
            method: 'POST',
            body: formData
          });
          const data = await resp.json();

          if (!resp.ok || !data.ok) {
            throw new Error(data.message || 'Unable to submit enquiry.');
          }

          // Preserve Google Apps Script sync (non-blocking)
          if (cfg.googleScriptUrl) {
            fetch(cfg.googleScriptUrl, {
              method: 'POST',
              mode: 'no-cors',
              body: formData
            }).catch(function () {});
          }

          showStatus(statusBox, data.message || 'Thank you! Your admission enquiry has been received.', 'success');
          if (window.SkillamUI && window.SkillamUI.toast) {
            window.SkillamUI.toast('Admission enquiry submitted successfully!', 'success');
          }
          form.reset();
        } catch (err) {
          showStatus(statusBox, err.message || 'Unable to submit right now. Please call +91 81308 46706.', 'error');
        } finally {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Admission Enquiry';
          }
        }
      });
    });
  }

  function showStatus(box, msg, state) {
    if (!box) return;
    box.textContent = msg;
    box.className = 'js-form-status form-hint';
    if (state === 'error') box.className = 'js-form-status form-error';
    if (state === 'success') box.style.color = 'var(--color-success)';
    else if (state === 'loading') box.style.color = 'var(--color-text-muted)';
    else box.style.color = '';
  }
})();
