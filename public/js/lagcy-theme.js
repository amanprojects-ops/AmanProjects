/**
 * AmanProjects - Integrated _lagcy Interactive Scripts
 */
(function () {
  'use strict';

  /* ========== Preloader ========== */
  function hidePreloader() {
    var preloader = document.getElementById('preloader');
    if (preloader) {
      preloader.classList.add('hidden');
    }
  }
  if (document.readyState === 'complete') {
    hidePreloader();
  } else {
    window.addEventListener('load', function () {
      setTimeout(hidePreloader, 150);
    });
    setTimeout(hidePreloader, 1500);
  }

  /* ========== Navbar Scroll ========== */
  var navbar = document.getElementById('mainNav');
  if (navbar) {
    window.addEventListener('scroll', function () {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    }, { passive: true });
  }

  /* ========== Back to Top ========== */
  var backToTop = document.getElementById('backToTop');
  if (backToTop) {
    window.addEventListener('scroll', function () {
      backToTop.classList.toggle('visible', window.scrollY > 300);
    }, { passive: true });
    backToTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ========== Counter Animation ========== */
  function animateCounter(el) {
    var target = parseInt(el.getAttribute('data-count') || '0', 10);
    var suffix = el.getAttribute('data-suffix') || '';
    if (!target || target <= 0) {
      el.textContent = '0' + suffix;
      return;
    }

    var duration = 1400;
    var step = Math.max(1, target / (duration / 16));
    var current = 0;

    var timer = setInterval(function () {
      current += step;
      if (current >= target) {
        clearInterval(timer);
        if (suffix) {
          el.textContent = target.toLocaleString('en-IN') + suffix;
        } else if (target >= 10000000) {
          el.textContent = '1 Cr+';
        } else if (target >= 100000) {
          el.textContent = Math.round(target / 100000) + 'L+';
        } else {
          el.textContent = target.toLocaleString('en-IN') + '+';
        }
      } else {
        el.textContent = Math.round(current).toLocaleString('en-IN');
      }
    }, 16);
  }

  var statNumbers = document.querySelectorAll('.tb-stat-number[data-count]');
  if (statNumbers.length && 'IntersectionObserver' in window) {
    var statsObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting && !entry.target.dataset.counted) {
          entry.target.dataset.counted = 'true';
          animateCounter(entry.target);
          statsObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.35 });
    statNumbers.forEach(function (el) { statsObs.observe(el); });
  }

  /* ========== Video Modal ========== */
  var videoModal = document.getElementById('videoModal');
  if (videoModal && typeof bootstrap !== 'undefined') {
    var iframe = document.getElementById('videoIframe');
    var modalTitle = document.getElementById('videoModalTitle');

    document.querySelectorAll('.tb-video-thumb[data-yt-id]').forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        var ytId = this.getAttribute('data-yt-id');
        var title = this.getAttribute('data-video-title') || 'Video Player';
        if (iframe && ytId) {
          iframe.src = 'https://www.youtube.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&rel=0';
        }
        if (modalTitle) {
          modalTitle.textContent = title;
        }
        bootstrap.Modal.getOrCreateInstance(videoModal).show();
      });
    });

    videoModal.addEventListener('hidden.bs.modal', function () {
      if (iframe) iframe.src = '';
    });
  }

  /* ========== Contact Form AJAX (Progressive Enhancement) ========== */
  var contactForm = document.getElementById('contactForm');
  if (contactForm) {
    var msgField = document.getElementById('message');
    var msgCount = document.getElementById('msgCount');
    if (msgField && msgCount) {
      var updateCount = function () {
        msgCount.textContent = msgField.value.length + ' / 2000';
        msgCount.style.color = msgField.value.length > 1800 ? '#dc3545' : '';
      };
      msgField.addEventListener('input', updateCount);
      updateCount();
    }

    contactForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = contactForm.querySelector('[type="submit"]');
      var alertDiv = document.getElementById('contactAlert');
      var originalText = btn ? btn.innerHTML : '';

      if (btn) {
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Sending...';
        btn.disabled = true;
      }

      var formData = new FormData(contactForm);

      fetch(contactForm.getAttribute('action'), {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (resp) {
        if (!alertDiv) return;
        if (resp.ok && resp.data.success) {
          alertDiv.className = 'tb-alert tb-alert-success';
          alertDiv.textContent = resp.data.message || 'Thank you! Your message has been received.';
          alertDiv.style.display = 'block';
          contactForm.reset();
          if (msgCount) msgCount.textContent = '0 / 2000';
        } else {
          var errMsg = resp.data.message || 'Please check the form fields and try again.';
          if (resp.data.errors) {
            errMsg = Object.values(resp.data.errors).flat().join(' ');
          }
          alertDiv.className = 'tb-alert tb-alert-error';
          alertDiv.textContent = errMsg;
          alertDiv.style.display = 'block';
        }
      })
      .catch(function () {
        if (alertDiv) {
          alertDiv.className = 'tb-alert tb-alert-error';
          alertDiv.textContent = 'Unable to send right now. Please try again shortly.';
          alertDiv.style.display = 'block';
        }
      })
      .finally(function () {
        if (btn) {
          btn.innerHTML = originalText;
          btn.disabled = false;
        }
      });
    });
  }

  /* ========== Newsletter UX ========== */
  var newsletterBtn = document.getElementById('newsletter-submit-btn');
  if (newsletterBtn) {
    newsletterBtn.addEventListener('click', function () {
      var emailInput = document.getElementById('newsletter-email');
      var email = emailInput ? emailInput.value.trim() : '';
      if (!email || email.indexOf('@') === -1) {
        if (emailInput) emailInput.style.borderColor = '#dc3545';
        return;
      }
      newsletterBtn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Subscribed!';
      newsletterBtn.disabled = true;
    });
  }
})();
