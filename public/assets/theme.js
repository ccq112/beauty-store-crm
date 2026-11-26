/* 门店管理系统 · 主题换肤（纯原生 JS，无依赖、可离线）
   ---------------------------------------------------------------
   1) 本文件在 <head> 同步加载，会在首屏绘制前先应用已保存的主题，避免闪屏。
   2) 只覆盖 --brand / --accent 两个变量，其余颜色由 app.css 的 color-mix 自动派生。
   3) 选择保存在浏览器 localStorage，刷新、关页面后依然保留。
   4) 面板由本脚本动态生成，页面只需放一个 .theme-toggle 按钮即可。 */

(function () {
  'use strict';

  var KEY = 'crm_theme_v1';
  var DEFAULT_BRAND = '#db2777';
  var DEFAULT_ACCENT = '#c8932a';

  /* 预设主题：name / brand 主色 / accent 点缀色 */
  var PRESETS = [
    { name: '莓果玫红（默认）', brand: '#db2777', accent: '#c8932a' },
    { name: '典雅紫',           brand: '#7c3aed', accent: '#e879a6' },
    { name: '宝石蓝',           brand: '#2563eb', accent: '#38bdf8' },
    { name: '翡翠绿',           brand: '#059669', accent: '#d4a017' },
    { name: '珊瑚橘',           brand: '#ea580c', accent: '#f5a524' },
    { name: '中国红',           brand: '#dc2626', accent: '#f0b429' },
    { name: '高级灰蓝',         brand: '#475569', accent: '#94a3b8' },
    { name: '香槟金',           brand: '#b45309', accent: '#e8c36a' }
  ];

  var root = document.documentElement;

  /* —— 应用主题：传 null 表示恢复默认 —— */
  function apply(theme) {
    if (!theme || !theme.brand) {
      root.style.removeProperty('--brand');
      root.style.removeProperty('--accent');
      return;
    }
    root.style.setProperty('--brand', theme.brand);
    root.style.setProperty('--accent', theme.accent ||
      'color-mix(in srgb, ' + theme.brand + ' 40%, #f5c451)');
  }

  function load() {
    try { return JSON.parse(localStorage.getItem(KEY) || 'null'); }
    catch (e) { return null; }
  }

  function save(theme) {
    try {
      if (theme) { localStorage.setItem(KEY, JSON.stringify(theme)); }
      else { localStorage.removeItem(KEY); }
    } catch (e) { /* 隐私模式等场景忽略 */ }
  }

  /* ★ 尽早应用，避免首屏先闪一下默认色 */
  apply(load());

  /* —— 面板与交互（等 DOM 就绪） —— */
  document.addEventListener('DOMContentLoaded', function () {
    var toggles = document.querySelectorAll('.theme-toggle');
    if (!toggles.length) { return; }   /* 页面没有换肤入口就到此为止 */

    var panel = document.createElement('div');
    panel.className = 'theme-panel';
    panel.id = 'themePanel';
    panel.innerHTML =
      '<h4>主题颜色</h4>' +
      '<div class="theme-tip">选一个顺眼的颜色，全站会一起变，自动记住</div>' +
      '<div class="theme-swatches"></div>' +
      '<div class="theme-custom">' +
      '  <label for="themeCustom">自定义主色</label>' +
      '  <input type="color" id="themeCustom" value="' + DEFAULT_BRAND + '">' +
      '</div>' +
      '<button type="button" class="theme-reset" id="themeReset">恢复默认</button>';

    var grid = panel.querySelector('.theme-swatches');
    PRESETS.forEach(function (p) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'theme-swatch';
      b.title = p.name;
      b.setAttribute('aria-label', p.name);
      b.dataset.brand = p.brand;
      b.dataset.accent = p.accent;
      b.style.background = 'linear-gradient(135deg, ' + p.brand + ', ' + p.accent + ')';
      b.addEventListener('click', function () {
        var t = { brand: p.brand, accent: p.accent };
        apply(t); save(t); markActive();
      });
      grid.appendChild(b);
    });
    document.body.appendChild(panel);

    var custom = panel.querySelector('#themeCustom');
    var reset = panel.querySelector('#themeReset');

    function markActive() {
      var cur = load();
      var brand = cur && cur.brand ? cur.brand.toLowerCase() : DEFAULT_BRAND.toLowerCase();
      grid.querySelectorAll('.theme-swatch').forEach(function (s) {
        s.classList.toggle('active', s.dataset.brand.toLowerCase() === brand);
      });
      custom.value = /^#[0-9a-f]{6}$/i.test(brand) ? brand : DEFAULT_BRAND;
    }

    custom.addEventListener('input', function () {
      var t = { brand: custom.value, accent: '' };
      apply(t);
      save({ brand: custom.value, accent: '' });
      markActive();
    });

    reset.addEventListener('click', function () {
      apply(null); save(null); markActive();
    });

    /* 打开 / 关闭 */
    function setOpen(open) { panel.classList.toggle('open', open); }
    toggles.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(!panel.classList.contains('open'));
      });
    });
    document.addEventListener('click', function (e) {
      if (!panel.contains(e.target) && !e.target.closest('.theme-toggle')) { setOpen(false); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { setOpen(false); }
    });

    markActive();
  });
})();
