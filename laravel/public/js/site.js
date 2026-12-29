/* Vaishali Book Centre additions to the theme: account popup, lazy loading lists, product tabs. */
(function () {
  'use strict';

  /* ---- Login / register popup ---- */
  var popup = document.getElementById('account-popup');
  var opener = null;

  function openAccount(panel) {
    popup.querySelectorAll('[data-account-panel]').forEach(function (form) {
      form.hidden = form.dataset.accountPanel !== panel;
    });
    document.body.classList.add('vbc-account-open');
    var field = popup.querySelector('form:not([hidden]) input:not([type=hidden])');
    (window.innerWidth > 767 && field ? field : popup).focus();
  }

  function closeAccount() {
    if (!document.body.classList.contains('vbc-account-open')) return;
    document.body.classList.remove('vbc-account-open');
    if (opener) opener.focus();
  }

  document.addEventListener('click', function (event) {
    var open = event.target.closest('[data-account-open]');
    if (open && popup && !event.metaKey && !event.ctrlKey) {
      event.preventDefault();
      if (!popup.contains(open)) opener = open;
      openAccount(open.dataset.accountOpen);
    } else if (event.target.closest('[data-account-close]')) {
      closeAccount();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (!document.body.classList.contains('vbc-account-open')) return;
    if (event.key === 'Escape') closeAccount();
    if (event.key === 'Tab') { // keep the keyboard inside the popup
      var items = Array.prototype.filter.call(popup.querySelectorAll('a, button, input:not([type=hidden])'), function (el) { return el.offsetParent; });
      var first = items[0], last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });

  if (popup) popup.querySelectorAll('[data-account-panel]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var error = form.querySelector('.vbc-account-error');
      var button = form.querySelector('[type=submit]');
      error.hidden = true;
      button.disabled = true;

      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (response) {
          return response.json().catch(function () { return {}; }).then(function (data) {
            if (response.ok) {
              if (data.redirect) window.location.href = data.redirect; else window.location.reload();
              return;
            }
            var messages = data.errors ? Object.keys(data.errors).map(function (key) { return data.errors[key][0]; }) : [];
            throw new Error(response.status === 419 ? 'This page was open for too long. Please refresh it and try again.'
              : messages.join(' ') || 'Something went wrong. Please try again.');
          });
        })
        .catch(function (problem) {
          error.textContent = problem instanceof TypeError ? 'No connection. Please check your internet and try again.' : problem.message;
          error.hidden = false;
          button.disabled = false;
        });
    });
  });

  /* ---- Lists that load more as you scroll. Without JavaScript the "Load more" link still works. ---- */
  document.querySelectorAll('[data-infinite]').forEach(function (list) {
    var more = document.querySelector('[data-infinite-next]');
    if (!more || !('IntersectionObserver' in window)) return;
    var loading = false;

    function load() {
      if (loading) return;
      loading = true;
      more.textContent = 'Loading…';
      fetch(more.href, { credentials: 'same-origin' })
        .then(function (response) { if (!response.ok) throw new Error(); return response.text(); })
        .then(function (html) {
          var page = new DOMParser().parseFromString(html, 'text/html');
          var next = page.querySelector('[data-infinite-next]');
          page.querySelectorAll('[data-infinite] > *').forEach(function (item) { list.appendChild(document.adoptNode(item)); });
          loading = false;
          if (!next) { observer.disconnect(); more.remove(); return; }
          more.href = next.href;
          more.textContent = 'Load more';
          // Observe again so a tall screen that still shows the link keeps loading.
          observer.unobserve(more);
          observer.observe(more);
        })
        .catch(function () {
          loading = false;
          observer.disconnect();
          more.textContent = 'Could not load more. Try again';
        });
    }

    var observer = new IntersectionObserver(function (entries) { if (entries[0].isIntersecting) load(); }, { rootMargin: '500px' });
    observer.observe(more);
    more.addEventListener('click', function (event) { event.preventDefault(); load(); });
  });

  /* ---- Product page: links such as /designs/x#reviews open that tab ---- */
  function showTab(scroll) {
    if (!/^#[\w-]+$/.test(window.location.hash)) return;
    var tab = document.querySelector('.product-tabs a[data-toggle="tab"][href="' + window.location.hash + '"]');
    if (!tab) return;
    window.jQuery(tab).tab('show');
    if (scroll) tab.scrollIntoView({ block: 'center' });
  }
  window.addEventListener('hashchange', function () { showTab(true); });
  showTab(true);
})();
