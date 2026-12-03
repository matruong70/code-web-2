<?php
require __DIR__ . '/config.php';

/* ------------------------------------------------------------------
 * DỮ LIỆU BẢN ĐỒ NÔNG VỤ (dữ liệu tham khảo - SỬA cho đúng thực tế địa phương)
 *   REGIONS : vùng hiển thị trên sơ đồ  [tên, x, y]  (toạ độ trong khung 560x500, vị trí tương đối)
 *   CROPS   : [tên hiển thị, từ khoá tìm tin, mã vùng, nhóm, gieo trồng[], chăm sóc[], thu hoạch[]]
 *             (tháng 1-12; nếu một tháng thuộc nhiều giai đoạn thì ưu tiên: Thu hoạch > Gieo trồng > Chăm sóc)
 *   Nhóm    : rau-cu-qua | trai-cay | lua-gao | dac-san  (trùng slug danh mục của website)
 * ------------------------------------------------------------------ */
$REGIONS = [
    'lb' => ['Lâm Bình',   230,   85],
    'nh' => ['Na Hang',    390,  150],
    'ch' => ['Chiêm Hóa',  250,  240],
    'hy' => ['Hàm Yên',    130,  310],
    'ys' => ['Yên Sơn',    290,  385],
    'sd' => ['Sơn Dương',  395,  475],
];
$LANDMARK = ['TP. Tuyên Quang', 185, 440];

$CROPS = [
    ['Cam sành Hàm Yên',            'Cam sành',      'hy', 'trai-cay',   [2,3],     [4,5,6,7,8,9],     [10,11,12,1]],
    ['Gừng tươi Hàm Yên',           'Gừng',          'hy', 'rau-cu-qua', [2,3],     [4,5,6,7,8,9],     [10,11,12]],
    ['Bưởi da xanh Yên Sơn',        'Bưởi',          'ys', 'trai-cay',   [2,3],     [4,5,6,7,8,12,1], [9,10,11]],
    ['Hồng giòn Yên Sơn',           'Hồng',          'ys', 'trai-cay',   [1,2],     [3,4,5,6,7,8,12], [9,10,11]],
    ['Na dai Lực Hành',             'Na dai',        'ys', 'trai-cay',   [2,3],     [4,5,6,7,10,11],  [8,9]],
    ['Ổi lê Tứ Quận',              'Ổi',            'ys', 'trai-cay',   [3],       [1,2,4,5],         [6,7,8,9,10,11,12]],
    ['Thanh long ruột đỏ Sơn Dương','Thanh long',    'sd', 'trai-cay',   [3],       [12,1,2,4],        [5,6,7,8,9,10,11]],
    ['Lúa xuân Sơn Dương',          'Gạo',           'sd', 'lua-gao',    [1,2],     [3,4,5],           [6]],
    ['Rau cải xanh Sơn Dương',      'Rau cải',       'sd', 'rau-cu-qua', [9,10,11], [10,11,12],        [11,12,1,2]],
    ['Lúa mùa Chiêm Hóa',           'Gạo',           'ch', 'lua-gao',    [6,7],     [8,9],             [10]],
    ['Lạc nhân Chiêm Hóa',          'Lạc',           'ch', 'lua-gao',    [2,3,8],   [4,5,9,10],        [6,7,11]],
    ['Đậu đen xanh lòng Chiêm Hóa', 'Đậu đen',       'ch', 'lua-gao',    [7,8],     [9,10],            [11,12]],
    ['Dong riềng Chiêm Hóa',        'Dong riềng',    'ch', 'rau-cu-qua', [2,3],     [4,5,6,7,8,9,10],  [11,12,1]],
    ['Gạo nếp nương Na Hang',       'Gạo nếp',       'nh', 'lua-gao',    [4,5],     [6,7,8],           [9,10]],
    ['Chè Shan tuyết Na Hang',      'Chè Shan tuyết','nh', 'dac-san',    [],        [11,12,1,2],       [3,4,5,6,7,8,9,10]],
    ['Măng tươi Na Hang',           'Măng',          'nh', 'dac-san',    [],        [10,11,12,1,2,3,4],[5,6,7,8,9]],
    ['Ngô nếp Lâm Bình',            'Ngô nếp',       'lb', 'lua-gao',    [2,3,8],   [4,5,9,10],        [6,7,11,12]],
    ['Su su Lâm Bình',              'Su su',         'lb', 'rau-cu-qua', [2,3],     [4,5,6],           [7,8,9,10,11,12]],
];
$GROUPS = ['all' => 'Tất cả', 'rau-cu-qua' => 'Rau củ quả', 'trai-cay' => 'Trái cây', 'lua-gao' => 'Lúa gạo - Ngũ cốc', 'dac-san' => 'Đặc sản & Thực phẩm khô'];

$cur = (int)date('n');
$m0  = (int)($_GET['m'] ?? $cur);
if ($m0 < 1 || $m0 > 12) $m0 = $cur;

$data = [
    'regions' => array_map(fn($k, $r) => ['id' => $k, 'name' => $r[0], 'x' => $r[1], 'y' => $r[2]], array_keys($REGIONS), $REGIONS),
    'landmark' => ['name' => $LANDMARK[0], 'x' => $LANDMARK[1], 'y' => $LANDMARK[2]],
    'crops' => array_map(fn($c) => ['name' => $c[0], 'q' => $c[1], 'region' => $c[2], 'group' => $c[3], 't' => $c[4], 'c' => $c[5], 'h' => $c[6]], $CROPS),
    'groups' => $GROUPS,
    'cur' => $cur,
    'month' => $m0,
];
$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

header_html('Bản đồ nông vụ', ''); ?>
<section class="info-hero"><div class="wrap">
  <nav class="crumb" aria-label="Đường dẫn"><a href="index.php">Trang chủ</a><span>›</span><b>Bản đồ nông vụ</b></nav>
  <div class="ih-row">
    <span class="ih-ico"><?= icon('map', 30) ?></span>
    <div><h1>Bản đồ nông vụ Tuyên Quang</h1><p>Xem vùng nào đang gieo trồng, chăm sóc hay vào mùa thu hoạch theo từng tháng để chủ động mua - bán đúng thời điểm.</p>
      <div class="ih-meta"><span><?= icon('clock', 14) ?>Hôm nay: tháng <?= $cur ?>/<?= date('Y') ?></span><span><?= icon('pin', 14) ?><?= count($REGIONS) ?> vùng sản xuất</span><span><?= icon('sprout', 14) ?><?= count($CROPS) ?> cây trồng / sản phẩm</span></div>
    </div>
  </div>
</div></section>

<div class="wrap mk" id="nv-app">
  <section class="isec nv-ctl" aria-label="Bộ lọc">
    <div><div class="nv-lb">Chọn tháng</div><div class="nv-months" id="nv-months" role="group" aria-label="Chọn tháng"></div></div>
    <div><div class="nv-lb">Nhóm nông sản</div><div class="nv-groups" id="nv-groups" role="group" aria-label="Nhóm nông sản"></div></div>
    <div class="nv-legend" aria-label="Chú giải">
      <span><i class="lg h"></i>Thu hoạch</span><span><i class="lg t"></i>Gieo trồng</span><span><i class="lg c"></i>Chăm sóc</span><span><i class="lg n"></i>Nghỉ vụ</span>
    </div>
  </section>

  <div class="statband" id="nv-stats" aria-live="polite"></div>

  <div class="nv-main">
    <section class="isec nv-mapbox" aria-label="Sơ đồ các vùng">
      <h2><i><?= icon('map', 18) ?></i>Sơ đồ vùng sản xuất</h2>
      <p class="sub2">Bấm vào một vùng để xem chi tiết. Màu vòng theo giai đoạn nổi bật của tháng đang chọn.</p>
      <svg id="nv-svg" viewBox="0 0 560 560" role="group" aria-label="Sơ đồ minh họa các vùng nông nghiệp Tuyên Quang"></svg>
      <p class="note">Sơ đồ minh họa vị trí tương đối giữa các vùng, không theo tỷ lệ bản đồ.</p>
    </section>
    <section class="isec nv-panel" id="nv-panel" aria-live="polite"></section>
  </div>

  <section class="isec" id="lich-thoi-vu">
    <h2><i><?= icon('clock', 18) ?></i>Lịch thời vụ cả năm</h2>
    <p class="sub2">Bấm tiêu đề tháng để chuyển tháng, bấm một dòng để xem vùng sản xuất tương ứng.</p>
    <div class="tbl-wrap"><table class="nv-cal" id="nv-cal"></table></div>
    <p class="note">Lịch thời vụ là dữ liệu tham khảo theo tập quán canh tác phổ biến, có thể lệch 2 - 4 tuần tùy thời tiết, giống và độ cao. Hãy đối chiếu với cán bộ khuyến nông địa phương trước khi xuống giống hoặc chốt đơn số lượng lớn.</p>
  </section>

  <div class="cta-band"><div><b>Sắp đến mùa thu hoạch?</b><span>Đăng tin sớm để người mua biết và đặt trước nông sản của bạn.</span></div>
    <a class="btn-primary" href="dang-tin.php">Đăng tin ngay</a></div>
</div>

<script>
(function () {
  var D = <?= $json ?>;
  var NOW = D.cur, state = { m: D.month, g: 'all', r: null };
  var STAGE = { h: 'Thu hoạch', t: 'Gieo trồng', c: 'Chăm sóc', n: 'Nghỉ vụ' };
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function stageOf(c, m) { return c.h.indexOf(m) > -1 ? 'h' : c.t.indexOf(m) > -1 ? 't' : c.c.indexOf(m) > -1 ? 'c' : 'n'; }
  function regionName(id) { for (var i = 0; i < D.regions.length; i++) if (D.regions[i].id === id) return D.regions[i].name; return ''; }
  function list() { return D.crops.filter(function (c) { return state.g === 'all' || c.group === state.g; }); }
  // 10,11,12,1 -> "T10 - T1"
  function range(arr) {
    if (!arr.length) return '-';
    var set = {}, i, m; arr.forEach(function (x) { set[x] = 1; });
    var out = [];
    for (m = 1; m <= 12; m++) {
      var prev = m === 1 ? 12 : m - 1;
      if (set[m] && !set[prev]) { var e = m; while (set[e === 12 ? 1 : e + 1] && (e === 12 ? 1 : e + 1) !== m) e = e === 12 ? 1 : e + 1; out.push(m === e ? 'T' + m : 'T' + m + ' - T' + e); }
    }
    return out.length ? out.join(', ') : 'Quanh năm';
  }
  function link(c) { return 'index.php?q=' + encodeURIComponent(c.q) + '#tin-rao'; }

  /* ---- Bộ lọc ---- */
  function renderControls() {
    var h = '';
    for (var m = 1; m <= 12; m++) h += '<button type="button" class="nv-m' + (m === state.m ? ' on' : '') + (m === NOW ? ' now' : '') + '" data-m="' + m + '" aria-pressed="' + (m === state.m) + '"' + (m === NOW ? ' title="Tháng hiện tại"' : '') + '>T' + m + '</button>';
    $('nv-months').innerHTML = h;
    var g = '';
    Object.keys(D.groups).forEach(function (k) { g += '<button type="button" class="nv-chip' + (k === state.g ? ' on' : '') + '" data-g="' + esc(k) + '" aria-pressed="' + (k === state.g) + '">' + esc(D.groups[k]) + '</button>'; });
    $('nv-groups').innerHTML = g;
  }

  /* ---- Số liệu tổng quan ---- */
  function renderStats() {
    var n = { h: 0, t: 0, c: 0 };
    list().forEach(function (c) { var s = stageOf(c, state.m); if (n[s] !== undefined) n[s]++; });
    $('nv-stats').innerHTML =
      '<div><b>' + n.h + '</b><span>Đang thu hoạch (T' + state.m + ')</span></div>' +
      '<div><b>' + n.t + '</b><span>Đang gieo trồng</span></div>' +
      '<div><b>' + n.c + '</b><span>Đang chăm sóc</span></div>' +
      '<div><b>' + list().length + '</b><span>Cây trồng đang theo dõi</span></div>';
  }

  /* ---- Bản đồ SVG ---- */
  function renderMap() {
    var R = 32, s = '';
    s += '<defs><pattern id="nvdots" width="14" height="14" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#2e7d32" opacity=".12"/></pattern></defs>';
    s += '<g transform="scale(1 1.1)">';
    s += '<path d="M120 150C130 90 200 40 270 30C340 20 410 70 430 130C455 190 440 260 450 330C460 400 420 470 340 490C260 505 180 470 150 410C120 350 70 330 70 270C70 220 100 190 120 150Z" fill="#eaf5ea" stroke="#bcdcbf" stroke-width="2"/>';
    s += '<path d="M120 150C130 90 200 40 270 30C340 20 410 70 430 130C455 190 440 260 450 330C460 400 420 470 340 490C260 505 180 470 150 410C120 350 70 330 70 270C70 220 100 190 120 150Z" fill="url(#nvdots)"/>';
    // núi minh họa
    [[110,170],[420,110],[400,300],[110,350],[300,470],[190,60]].forEach(function (p) {
      s += '<path d="M' + (p[0] - 16) + ' ' + (p[1] + 10) + 'l12-20 8 12 6-8 10 16z" fill="#c9e3cb" opacity=".8"/>';
    });
    s += '</g>';
    // vùng
    var byReg = {};
    list().forEach(function (c) { (byReg[c.region] = byReg[c.region] || []).push(c); });
    D.regions.forEach(function (r) {
      var cs = byReg[r.id] || [], n = { h: 0, t: 0, c: 0 };
      cs.forEach(function (c) { var st = stageOf(c, state.m); if (n[st] !== undefined) n[st]++; });
      var dom = n.h ? 'h' : n.t ? 't' : n.c ? 'c' : 'n', active = n.h + n.t + n.c;
      s += '<g class="nv-reg st-' + dom + (state.r === r.id ? ' sel' : '') + '" data-r="' + r.id + '" tabindex="0" role="button" aria-pressed="' + (state.r === r.id) + '" aria-label="' + esc(r.name) + ': ' + n.h + ' thu hoạch, ' + n.t + ' gieo trồng, ' + n.c + ' chăm sóc">';
      s += '<circle cx="' + r.x + '" cy="' + r.y + '" r="' + (R + 6) + '" class="halo"/>';
      s += '<circle cx="' + r.x + '" cy="' + r.y + '" r="' + R + '" class="dot"/>';
      s += '<text x="' + r.x + '" y="' + (r.y + 8) + '" text-anchor="middle" class="num">' + active + '</text>';
      s += '<text x="' + r.x + '" y="' + (r.y + R + 20) + '" text-anchor="middle" class="nm">' + esc(r.name) + '</text>';
      // 3 chấm đếm theo giai đoạn
      var dx = r.x - 30;
      ['h', 't', 'c'].forEach(function (k, i) {
        s += '<circle cx="' + (dx + i * 30) + '" cy="' + (r.y + R + 34) + '" r="4.5" class="mk ' + k + '"/><text x="' + (dx + i * 30 + 9) + '" y="' + (r.y + R + 38) + '" class="mt">' + n[k] + '</text>';
      });
      s += '</g>';
    });
    var L = D.landmark;
    s += '<g class="nv-land"><path d="M' + L.x + ' ' + (L.y - 9) + 'l3 6.5 7 .8-5.2 4.7 1.5 7-6.3-3.7-6.3 3.7 1.5-7-5.2-4.7 7-.8z" fill="#d9a82f"/><text x="' + L.x + '" y="' + (L.y + 26) + '" text-anchor="middle">' + esc(L.name) + '</text></g>';
    // la bàn
    s += '<g transform="translate(510 52)" fill="none" stroke="#5f7366" stroke-width="1.6"><circle r="20" fill="#fff"/><path d="M0 -14L6 4H-6z" fill="#2e7d32" stroke="none"/><text y="-24" text-anchor="middle" fill="#5f7366" stroke="none" font-size="12" font-weight="700">B</text></g>';
    $('nv-svg').innerHTML = s;
  }

  /* ---- Bảng chi tiết bên phải ---- */
  function badge(st) { return '<span class="nv-bd ' + st + '">' + STAGE[st] + '</span>'; }
  function renderPanel() {
    var cs = list(), h = '';
    if (state.r) {
      var rc = cs.filter(function (c) { return c.region === state.r; });
      h += '<h2><i>' + '<svg class="i" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>' + '</i>' + esc(regionName(state.r)) + ' - tháng ' + state.m + '</h2>';
      h += '<button type="button" class="nv-clear" id="nv-clear">← Xem tất cả các vùng</button>';
      if (!rc.length) h += '<p class="sub2">Chưa có dữ liệu cho nhóm đã chọn ở vùng này.</p>';
      rc.sort(function (a, b) { return 'htcn'.indexOf(stageOf(a, state.m)) - 'htcn'.indexOf(stageOf(b, state.m)); });
      h += '<ul class="nv-list">';
      rc.forEach(function (c) {
        var st = stageOf(c, state.m);
        h += '<li><div><b>' + esc(c.name) + '</b><small>Thu hoạch: ' + range(c.h) + (c.t.length ? ' · Gieo trồng: ' + range(c.t) : '') + '</small></div><div class="nv-r">' + badge(st) + '<a class="lk" href="' + link(c) + '">Xem tin →</a></div></li>';
      });
      h += '</ul>';
    } else {
      var act = cs.filter(function (c) { var s = stageOf(c, state.m); return s === 'h' || s === 't'; });
      act.sort(function (a, b) { return (stageOf(a, state.m) === 'h' ? 0 : 1) - (stageOf(b, state.m) === 'h' ? 0 : 1); });
      h += '<h2><i><svg class="i" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21v-9"/><path d="M12 12c0-4-3-6-7-6 0 4 3 6 7 6z"/><path d="M12 14c0-3 2-5 6-5 0 3-2 5-6 5z"/></svg></i>Vào vụ tháng ' + state.m + '</h2>';
      h += '<p class="sub2">Các sản phẩm đang thu hoạch hoặc gieo trồng trong tháng. Bấm một vùng trên sơ đồ để lọc theo vùng.</p>';
      if (!act.length) h += '<p class="sub2">Tháng này chưa có sản phẩm nào thu hoạch hoặc gieo trồng trong nhóm đã chọn.</p>';
      h += '<ul class="nv-list">';
      act.forEach(function (c) {
        var st = stageOf(c, state.m);
        h += '<li><div><b>' + esc(c.name) + '</b><small>' + esc(regionName(c.region)) + ' · Thu hoạch: ' + range(c.h) + '</small></div><div class="nv-r">' + badge(st) + '<a class="lk" href="' + link(c) + '">Xem tin →</a></div></li>';
      });
      h += '</ul>';
    }
    $('nv-panel').innerHTML = h;
  }

  /* ---- Lịch thời vụ ---- */
  function renderCal() {
    var cs = list().slice().sort(function (a, b) { return regionName(a.region).localeCompare(regionName(b.region), 'vi') || a.name.localeCompare(b.name, 'vi'); });
    var h = '<thead><tr><th class="nm">Sản phẩm</th>';
    for (var m = 1; m <= 12; m++) h += '<th class="mo' + (m === NOW ? ' now' : '') + (m === state.m ? ' sel' : '') + '" data-m="' + m + '" tabindex="0" role="button" title="Chọn tháng ' + m + '">T' + m + '</th>';
    h += '</tr></thead><tbody>';
    cs.forEach(function (c) {
      h += '<tr data-r="' + c.region + '" class="' + (state.r === c.region ? 'selr' : '') + '"><th class="nm" scope="row"><b>' + esc(c.name) + '</b><small>' + esc(regionName(c.region)) + '</small></th>';
      for (var m = 1; m <= 12; m++) {
        var st = stageOf(c, m);
        h += '<td class="cell ' + st + (m === NOW ? ' now' : '') + (m === state.m ? ' sel' : '') + '" title="' + esc(c.name) + ' - T' + m + ': ' + STAGE[st] + '">' + (st === 'h' ? 'Thu' : st === 't' ? 'Gieo' : '') + '</td>';
      }
      h += '</tr>';
    });
    if (!cs.length) h += '<tr><td colspan="13" class="mute" style="padding:18px;text-align:center">Chưa có dữ liệu cho nhóm này.</td></tr>';
    $('nv-cal').innerHTML = h + '</tbody>';
  }

  function renderAll() { renderControls(); renderStats(); renderMap(); renderPanel(); renderCal(); }

  /* ---- Sự kiện ---- */
  document.addEventListener('click', function (e) {
    var t = e.target, el;
    if ((el = t.closest('[data-m]'))) { state.m = +el.getAttribute('data-m'); renderAll(); return; }
    if ((el = t.closest('[data-g]'))) { state.g = el.getAttribute('data-g'); renderAll(); return; }
    if ((el = t.closest('#nv-svg .nv-reg'))) { var r = el.getAttribute('data-r'); state.r = state.r === r ? null : r; renderAll(); return; }
    if (t.closest('#nv-clear')) { state.r = null; renderAll(); return; }
    if ((el = t.closest('#nv-cal tbody tr'))) { var rr = el.getAttribute('data-r'); state.r = state.r === rr ? null : rr; renderAll(); var s = $('nv-svg'); if (s && state.r && window.innerWidth < 900) s.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var el = e.target.closest ? e.target.closest('#nv-svg .nv-reg, #nv-cal th.mo') : null;
    if (el) { e.preventDefault(); el.dispatchEvent(new MouseEvent('click', { bubbles: true })); }
  });
  renderAll();
})();
</script>
<?php footer_html();
