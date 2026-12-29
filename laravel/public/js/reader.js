/* Reads a digital catalogue page by page. The server checks and marks every page it sends. */
(function () {
  var reader = document.getElementById('reader');
  var picture = document.getElementById('page');
  var message = document.getElementById('message');
  var number = document.getElementById('number');
  var previous = document.getElementById('previous');
  var next = document.getElementById('next');
  var end = document.getElementById('end');
  var pages = JSON.parse(reader.dataset.pages);
  var zoom = 1;
  var loaded = {};
  var at = Math.max(0, pages.indexOf(remembered()));

  function remembered() {
    try { return parseInt(localStorage.getItem(reader.dataset.key), 10); } catch (e) { return 0; }
  }

  // Kept only while the page is open, so nothing stays in the browser's cache.
  function load(page) {
    loaded[page] = loaded[page] || fetch(reader.dataset.url.replace(/0$/, page), { credentials: 'same-origin' }).then(function (response) {
      if (!response.ok) throw response.status;
      return response.blob();
    }).then(function (blob) { return URL.createObjectURL(blob); });
    loaded[page].catch(function () { delete loaded[page]; });
    return loaded[page];
  }

  function forgetFarPages() {
    Object.keys(loaded).forEach(function (page) {
      if (Math.abs(pages.indexOf(+page) - at) > 3) {
        loaded[page].then(URL.revokeObjectURL, function () {});
        delete loaded[page];
      }
    });
  }

  function say(text) {
    message.textContent = text;
    message.hidden = !text;
    picture.hidden = !!text;
  }

  function show() {
    var page = pages[at];
    if (end) end.hidden = true;
    number.value = page;
    previous.disabled = at === 0;
    next.disabled = at === pages.length - 1 && !end;
    reader.setAttribute('aria-busy', 'true');
    load(page).then(function (url) {
      if (pages[at] !== page) return;
      say('');
      picture.src = url;
      picture.alt = 'Page ' + page + ' of ' + reader.dataset.total;
      reader.scrollTo(0, 0);
      reader.removeAttribute('aria-busy');
      try { localStorage.setItem(reader.dataset.key, page); } catch (e) { /* private window */ }
      if (pages[at + 1]) load(pages[at + 1]).catch(function () {});
      forgetFarPages();
    }, function (status) {
      if (pages[at] !== page) return;
      reader.removeAttribute('aria-busy');
      say(status === 429 ? 'You have opened many pages in a short time. Please wait a little and try again.'
        : status === 401 || status === 403 || status === 404 ? 'You cannot read this page any more. Please log in again or check your access under My Account.'
          : 'This page did not load. Check your connection and try again.');
    });
  }

  function move(step) {
    if (step > 0 && at === pages.length - 1) {
      if (end) end.hidden = false;
      return;
    }
    if (end && !end.hidden) { end.hidden = true; return; }
    if (!pages[at + step]) return;
    at += step;
    show();
  }

  previous.addEventListener('click', function () { move(-1); });
  next.addEventListener('click', function () { move(1); });
  document.getElementById('go').addEventListener('submit', function (event) { event.preventDefault(); number.blur(); });
  number.addEventListener('change', function () {
    var wanted = pages.indexOf(parseInt(number.value, 10));
    if (wanted < 0) {
      number.value = pages[at];
      if (end) end.hidden = false;
      return;
    }
    at = wanted;
    show();
  });
  document.querySelectorAll('[data-zoom]').forEach(function (button) {
    button.addEventListener('click', function () {
      zoom = Math.min(3, Math.max(1, zoom + 0.5 * +button.dataset.zoom));
      picture.style.setProperty('--zoom', zoom);
      reader.classList.toggle('zoomed', zoom > 1);
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.target === number) return;
    if (event.key === 'ArrowRight' || event.key === 'PageDown') move(1);
    if (event.key === 'ArrowLeft' || event.key === 'PageUp') move(-1);
  });

  var startX = null;
  reader.addEventListener('touchstart', function (event) { startX = event.touches.length === 1 && zoom === 1 ? event.touches[0].clientX : null; }, { passive: true });
  reader.addEventListener('touchend', function (event) {
    var moved = startX === null ? 0 : event.changedTouches[0].clientX - startX;
    if (Math.abs(moved) > 60) move(moved < 0 ? 1 : -1);
    startX = null;
  });

  // Only makes casual copying harder; the mark on the page is what protects it.
  reader.addEventListener('contextmenu', function (event) { event.preventDefault(); });
  show();
})();
