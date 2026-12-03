/* Danh sách cuộn độc lập (v17) - dùng cho "Chợ nông sản" và "Bài viết"
 * - Màn hình rộng (>= 1000px): cột giữa có THANH CUỘN RIÊNG, luôn hiện; 2 cột bên cũng cuộn riêng.
 * - Tự tải thêm khi cuộn gần cuối (không cần bấm "Xem thêm"); nút "Cuối" tải hết rồi nhảy tới mục cuối cùng.
 * - Cuộn chuột trên khung: trang tự trượt lên trước để khung chiếm đủ màn hình, sau đó mới cuộn trong khung.
 * - Màn hình hẹp: cuộn theo trang như bình thường, vẫn tự tải thêm.
 */
(function () {
  'use strict';
  var feed = document.querySelector('[data-feed]');
  // Bấm vào bất kỳ chỗ nào trên thẻ sản phẩm để xem chi tiết (trừ liên kết/nút bên trong)
  document.addEventListener('click', function (e) {
    var c = e.target.closest ? e.target.closest('.grid > .card') : null;
    if (!c || e.target.closest('a,button,input,select,textarea,label')) return;
    var a = c.querySelector('h3 a') || c.querySelector('a.img');
    if (a && a.href) location.href = a.href;
  });
  if (!feed) return;

  // ---- Nhớ vị trí khi bấm vào tin rồi quay lại (nút Back) ----
  var KEY = 'sn-feed:' + location.pathname + location.search, lastHref = '', restoring = false;
  var navEntry = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || null;
  var isBack = !!(navEntry && navEntry.type === 'back_forward');
  var saved = null;
  try { saved = JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch (x) { saved = null; }
  if (isBack && saved) { try { history.scrollRestoration = 'manual'; } catch (x) {} }
  document.addEventListener('click', function (e) {          // ghi lại tin vừa bấm
    var it = e.target.closest ? e.target.closest('[data-items] > *') : null, a = it && it.querySelector('a[href]');
    if (a) lastHref = a.getAttribute('href');
  }, true);
  function saveState() {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ win: window.pageYOffset, feed: feed.scrollTop, href: lastHref }));
    } catch (x) {}
  }
  window.addEventListener('pagehide', saveState);

  var mq = window.matchMedia('(min-width:1000px)');
  var unit = feed.getAttribute('data-unit') || 'tin';
  var wrap = document.createElement('div');
  wrap.className = 'feed-wrap';
  feed.parentNode.insertBefore(wrap, feed);
  wrap.appendChild(feed);

  var ctl = document.createElement('div');
  ctl.className = 'feed-ctl';
  ctl.innerHTML =
    '<button type="button" class="fc-top" aria-label="Về đầu danh sách" title="Về đầu danh sách">' +
    '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 15l6-6 6 6"/></svg><span>Đầu</span></button>' +
    '<span class="fc-info" aria-live="polite"></span>' +
    '<button type="button" class="fc-end" aria-label="Xuống cuối danh sách" title="Tải hết và xuống cuối danh sách">' +
    '<span>Cuối</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></button>';
  wrap.appendChild(ctl);
  var info = ctl.querySelector('.fc-info'), btnTop = ctl.querySelector('.fc-top'), btnEnd = ctl.querySelector('.fc-end');

  var busy = false, allLoading = false, ticking = false, origLabel = '';
  function inner() { return mq.matches; }
  function box() { return feed.querySelector('[data-items]'); }
  function pagerA() { return feed.querySelector('.pager a'); }
  function total() { var b = box(); return b ? b.children.length : 0; }
  function sTop() { return inner() ? feed.scrollTop : window.pageYOffset; }
  function sMax() { return inner() ? Math.max(1, feed.scrollHeight - feed.clientHeight) : Math.max(1, document.documentElement.scrollHeight - window.innerHeight); }
  function hh() { return parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--hh')) || 130; }

  function updateCount(more) {
    var c = document.querySelector('.head .count');
    if (c) c.textContent = c.textContent.replace(/^\d+\+?/, total() + (more ? '+' : ''));
  }
  function updateInfo() {
    ticking = false;
    var pct = Math.round(Math.min(1, sTop() / sMax()) * 100);
    var more = !!pagerA();
    info.textContent = allLoading ? 'Đang tải…' : (total() + ' ' + unit + (more ? '+' : '') + ' · ' + pct + '%');
    ctl.classList.toggle('at-top', sTop() < 24);
    ctl.classList.toggle('at-end', !more && sTop() > sMax() - 24);
  }
  function req() { if (!ticking) { ticking = true; requestAnimationFrame(updateInfo); } }

  function showEnd() {
    if (feed.querySelector('.feed-end')) return;
    var d = document.createElement('p'); d.className = 'feed-end';
    d.textContent = 'Đã hiển thị hết ' + total() + ' ' + unit + '.';
    feed.appendChild(d);
  }

  function loadMore() {
    var a = pagerA();
    if (busy || !a) return Promise.resolve(false);
    busy = true;
    var pg = a.closest('.pager'); if (!origLabel) origLabel = a.textContent;
    pg.classList.add('loading'); a.textContent = 'Đang tải…';
    return fetch(a.href, { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('http'); return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nf = doc.querySelector('[data-feed]'), nb = nf && nf.querySelector('[data-items]'), b = box();
        if (!nb || !b) throw new Error('parse');
        var n = 0;
        [].slice.call(nb.children).forEach(function (el) { b.appendChild(document.importNode(el, true)); n++; });
        var np = nf.querySelector('.pager a');
        if (np) { a.setAttribute('href', np.getAttribute('href')); a.textContent = origLabel; }
        else { pg.parentNode.removeChild(pg); showEnd(); }
        updateCount(!!np);
        return n > 0;
      })
      .catch(function () { a.textContent = origLabel + ' (bấm để thử lại)'; return false; })
      .then(function (ok) { busy = false; pg.classList.remove('loading'); req(); return ok; });
  }

  // Tự tải thêm khi gần cuối
  function check() {
    var a = pagerA(); if (!a || busy || allLoading || restoring) return;
    var p = a.closest('.pager').getBoundingClientRect();
    var lim = (inner() ? feed.getBoundingClientRect().bottom : window.innerHeight) + 500;
    if (p.top < lim) loadMore().then(function (ok) { if (ok) setTimeout(check, 60); });
  }

  function scrollEndNow() {
    if (inner()) feed.scrollTo({ top: feed.scrollHeight, behavior: 'smooth' });
    else window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
  }
  btnEnd.addEventListener('click', function () {
    if (allLoading) return;
    allLoading = true; ctl.classList.add('busy'); req();
    if (inner()) window.scrollTo({ top: wrap.getBoundingClientRect().top + window.pageYOffset - hh() - 12, behavior: 'smooth' });
    (function loop(i) {
      if (i > 60 || !pagerA()) { allLoading = false; ctl.classList.remove('busy'); req(); setTimeout(scrollEndNow, 80); return; }
      loadMore().then(function (ok) { if (ok) loop(i + 1); else { allLoading = false; ctl.classList.remove('busy'); req(); } });
    })(0);
  });
  btnTop.addEventListener('click', function () {
    if (inner()) feed.scrollTo({ top: 0, behavior: 'smooth' }); else window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  // Nút "Xem thêm" vẫn dùng được: tải tại chỗ, không tải lại trang
  feed.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.pager a') : null;
    if (a && a.closest('[data-feed]') === feed) { e.preventDefault(); loadMore(); }
  });
  // Cuộn chuột trên khung: trượt trang trước cho tới khi khung chiếm đủ màn hình, rồi mới cuộn trong khung
  feed.addEventListener('wheel', function (e) {
    if (!inner() || e.ctrlKey || e.deltaY <= 0) return;
    var gap = wrap.getBoundingClientRect().top - (hh() + 12);
    if (gap > 2) {
      var d = e.deltaMode === 1 ? e.deltaY * 33 : e.deltaY;
      e.preventDefault(); window.scrollBy(0, Math.min(d, gap));
    }
  }, { passive: false });

  feed.addEventListener('scroll', function () { req(); check(); }, { passive: true });
  window.addEventListener('scroll', function () { req(); check(); }, { passive: true });
  window.addEventListener('resize', function () { req(); check(); });
  window.addEventListener('load', function () { req(); check(); });
  if (mq.addEventListener) mq.addEventListener('change', req);
  if (!pagerA()) { if (total() > 0) showEnd(); }
  updateInfo();

  // Quay lại từ trang chi tiết: tải đủ số tin đã xem, rồi trả cuộn về đúng chỗ
  function findItem() {
    if (!saved || !saved.href) return null;
    var as = feed.querySelectorAll('[data-items] a[href]');
    for (var i = 0; i < as.length; i++) if (as[i].getAttribute('href') === saved.href) return as[i].closest('[data-items] > *');
    return null;
  }
  function applyPos() {
    if (inner()) feed.scrollTop = saved.feed || 0;
    window.scrollTo(0, saved.win || 0);
    var it = findItem();
    if (it) {                                   // dự phòng: tin vừa bấm phải nằm trong khung nhìn
      var r = it.getBoundingClientRect(), c = inner() ? feed.getBoundingClientRect() : { top: 0, bottom: window.innerHeight };
      if (r.bottom < c.top || r.top > c.bottom) it.scrollIntoView({ block: 'center' });
    }
  }
  if (isBack && saved) {
    restoring = true;
    (function step(i) {
      if (findItem() || !pagerA() || i > 60) {
        applyPos(); setTimeout(applyPos, 250);
        setTimeout(function () { restoring = false; req(); }, 500);
        return;
      }
      loadMore().then(function (ok) { if (ok) step(i + 1); else { applyPos(); restoring = false; } });
    })(0);
  }
})();
