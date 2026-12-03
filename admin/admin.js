(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  // Menu trên điện thoại
  var side = $('#side'), burger = $('#burger');
  if (burger && side) {
    burger.addEventListener('click', function () { side.classList.toggle('open'); });
    document.addEventListener('click', function (e) {
      if (side.classList.contains('open') && !side.contains(e.target) && !burger.contains(e.target)) side.classList.remove('open');
    });
  }

  // Xác nhận trước thao tác nguy hiểm (nút có data-confirm)
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (b && !window.confirm(b.getAttribute('data-confirm'))) e.preventDefault();
  });
  // Xác nhận khi thao tác hàng loạt là "delete"
  $$('[data-confirm-if]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      var sel = b.form && b.form.querySelector('select[name=op]');
      if (sel && sel.value === b.getAttribute('data-confirm-if') && !window.confirm(b.getAttribute('data-confirm-text'))) e.preventDefault();
    });
  });

  // Chọn tất cả + thanh thao tác hàng loạt
  $$('form').forEach(function (f) {
    var all = $('[data-all]', f), boxes = $$('input[type=checkbox][name="ids[]"]', f), bar = $('[data-bulk]', f), cnt = $('[data-count]', f);
    if (!boxes.length) return;
    function sync() {
      var n = boxes.filter(function (c) { return c.checked; }).length;
      if (cnt) cnt.textContent = n;
      if (bar && !bar.classList.contains('always')) bar.hidden = n === 0;
      if (all) { all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    }
    if (all) all.addEventListener('change', function () { boxes.forEach(function (c) { c.checked = all.checked; }); sync(); });
    boxes.forEach(function (c) { c.addEventListener('change', sync); });
    sync();
  });
  // Nếu bấm "Áp dụng" mà chưa chọn gì thì báo ngay thay vì tải lại trang
  $$('.bulkbar button:not([name])').forEach(function (b) {
    b.addEventListener('click', function (e) {
      var f = b.form; if (!f) return;
      if (!f.querySelector('input[name="ids[]"]:checked')) { e.preventDefault(); window.alert('Hãy tích chọn ít nhất một mục.'); }
    });
  });

  // Xem trước ảnh trước khi tải lên
  $$('input[type=file][data-preview]').forEach(function (inp) {
    var box = document.createElement('div'); box.className = 'gal'; inp.parentNode.insertBefore(box, inp.nextSibling);
    inp.addEventListener('change', function () {
      box.innerHTML = '';
      [].slice.call(inp.files).slice(0, 12).forEach(function (f) {
        if (!/^image\//.test(f.type)) return;
        var im = document.createElement('img'); im.className = 'prev'; im.alt = ''; im.src = URL.createObjectURL(f);
        im.onload = function () { URL.revokeObjectURL(im.src); }; box.appendChild(im);
      });
    });
  });

  // Tự ẩn thông báo thành công
  $$('.flash.ok').forEach(function (n) { setTimeout(function () { n.style.transition = 'opacity .4s'; n.style.opacity = '0'; setTimeout(function () { n.remove(); }, 450); }, 4500); });
})();
