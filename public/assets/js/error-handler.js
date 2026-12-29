/**
 * Skillam — Global Frontend Error Handler
 *
 * Provides:
 *  - Global uncaught JS error & unhandled promise rejection reporting to UI
 *  - Standardized API / HTTP / Network / Validation error parsing
 *  - Automatic toast/alert rendering across all portals & public pages
 */
(function (global) {
  'use strict';

  if (global.SkillamError) {
    return;
  }

  const RECENT_ERRORS = new Map();
  const DEDUPE_MS = 2500;

  function shouldDedupe(msg) {
    const now = Date.now();
    const prev = RECENT_ERRORS.get(msg);
    if (prev && (now - prev) < DEDUPE_MS) {
      return true;
    }
    RECENT_ERRORS.set(msg, now);
    if (RECENT_ERRORS.size > 30) {
      const oldestKey = RECENT_ERRORS.keys().next().value;
      if (oldestKey !== undefined) RECENT_ERRORS.delete(oldestKey);
    }
    return false;
  }

  function showFallbackToast(message) {
    if (!document.body) return;
    let wrap = document.getElementById('skGlobalErrWrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'skGlobalErrWrap';
      wrap.setAttribute('aria-live', 'assertive');
      wrap.setAttribute('aria-atomic', 'true');
      wrap.style.cssText = [
        'position:fixed',
        'bottom:1.25rem',
        'right:1.25rem',
        'z-index:99999',
        'display:flex',
        'flex-direction:column',
        'gap:0.5rem',
        'max-width:min(420px, calc(100vw - 2rem))',
        'pointer-events:none'
      ].join(';');
      document.body.appendChild(wrap);
    }

    const toast = document.createElement('div');
    toast.setAttribute('role', 'alert');
    toast.style.cssText = [
      'pointer-events:auto',
      'display:flex',
      'align-items:flex-start',
      'justify-content:space-between',
      'gap:0.75rem',
      'padding:0.8rem 1rem',
      'border-radius:10px',
      'background:#B83A4B',
      'color:#FFFFFF',
      'font-family:Inter,system-ui,-apple-system,sans-serif',
      'font-size:0.875rem',
      'font-weight:500',
      'line-height:1.4',
      'box-shadow:0 10px 25px rgba(43,37,40,0.22)'
    ].join(';');

    const text = document.createElement('span');
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Dismiss error');
    closeBtn.innerHTML = '&times;';
    closeBtn.style.cssText = [
      'background:transparent',
      'border:none',
      'color:#FFFFFF',
      'font-size:1.2rem',
      'line-height:1',
      'cursor:pointer',
      'padding:0 0.15rem',
      'opacity:0.85'
    ].join(';');
    closeBtn.addEventListener('click', () => {
      if (toast.parentNode) toast.remove();
    });

    toast.appendChild(text);
    toast.appendChild(closeBtn);
    wrap.appendChild(toast);

    setTimeout(() => {
      if (toast.parentNode) toast.remove();
    }, 6000);
  }

  function show(message) {
    const msg = String(message || 'An unexpected error occurred.').trim();
    if (!msg || shouldDedupe(msg)) return;

    if (global.AdminEMS && typeof global.AdminEMS.toast === 'function') {
      global.AdminEMS.toast(msg, 'error');
      return;
    }
    if (typeof global.stToast === 'function') {
      global.stToast(msg, true);
      return;
    }
    if (typeof global.trToast === 'function') {
      global.trToast(msg, true);
      return;
    }
    if (global.SkillamUI && typeof global.SkillamUI.toast === 'function') {
      global.SkillamUI.toast(msg, 'error', 6000);
      return;
    }
    showFallbackToast(msg);
  }

  function formatApiError(res, data) {
    const status = res ? res.status : 0;

    if (data && typeof data === 'object') {
      let msg = typeof data.message === 'string' && data.message.trim()
        ? data.message.trim()
        : (status ? `Request failed (HTTP ${status})` : 'Request failed.');

      if (data.errors && typeof data.errors === 'object') {
        const details = [];
        const entries = Array.isArray(data.errors)
          ? data.errors.map((v, i) => [String(i), v])
          : Object.entries(data.errors);

        for (const [key, val] of entries) {
          if (key === 'reference' || key === 'exception' || key === 'file') continue;
          if (val != null && String(val).trim() !== '') {
            details.push(String(val).trim());
          }
        }
        if (details.length > 0 && !msg.includes(details[0])) {
          msg += ' — ' + details.slice(0, 3).join('; ');
        }
        if (data.errors.reference && !msg.includes(data.errors.reference)) {
          msg += ` (Ref: ${data.errors.reference})`;
        }
      }
      return msg;
    }

    if (status === 401) {
      return 'Your session has expired. Please sign in again.';
    }
    if (status === 403) {
      return 'You do not have permission to perform this action.';
    }
    if (status === 404) {
      return 'Requested resource was not found (HTTP 404).';
    }
    if (status === 413) {
      return 'Uploaded file is too large (HTTP 413).';
    }
    if (status === 419) {
      return 'Security token expired. Please refresh the page and try again.';
    }
    if (status >= 500) {
      return `Server error (HTTP ${status}). Please try again later.`;
    }
    return status ? `Unexpected server response (HTTP ${status}).` : 'Unable to reach the server.';
  }

  async function parseResponse(res) {
    let data = null;
    const text = await res.text();
    if (text) {
      try {
        data = JSON.parse(text);
      } catch (_) {
        data = null;
      }
    }

    if (!res.ok || !data || data.ok === false) {
      const err = new Error(formatApiError(res, data));
      err.status = res.status;
      err.data = data;
      err.errors = data && data.errors ? data.errors : null;
      throw err;
    }

    return data;
  }

  async function request(url, options) {
    let res;
    try {
      res = await fetch(url, options);
    } catch (_) {
      throw new Error('Network error: Unable to reach the server. Please check your connection.');
    }
    return parseResponse(res);
  }

  function extractReasonMessage(reason) {
    if (!reason) return 'An unexpected error occurred.';
    if (typeof reason === 'string') return reason;
    if (reason instanceof Error && reason.message) return reason.message;
    if (typeof reason === 'object' && typeof reason.message === 'string') return reason.message;
    return String(reason);
  }

  global.addEventListener('error', function (event) {
    if (!event) return;
    const msg = event.message || '';
    if (!msg || msg === 'Script error.' || msg.indexOf('ResizeObserver loop') !== -1) {
      return;
    }
    show(msg);
  });

  global.addEventListener('unhandledrejection', function (event) {
    if (!event) return;
    const msg = extractReasonMessage(event.reason);
    if (!msg || msg === 'AbortError' || msg.indexOf('aborted') !== -1) {
      return;
    }
    show(msg);
  });

  global.SkillamError = {
    show,
    formatApiError,
    parseResponse,
    request,
  };
})(window);
