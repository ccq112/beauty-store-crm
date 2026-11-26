        </div>
    </main>
</div>
<script>
(function () {
    /* 表格容器化：窄屏下在 .table-wrap 里横向滚动，宽屏无感知 */
    document.querySelectorAll('table.grid').forEach(function (t) {
        if (t.parentElement && t.parentElement.classList.contains('table-wrap')) { return; }
        var w = document.createElement('div');
        w.className = 'table-wrap';
        t.parentNode.insertBefore(w, t);
        w.appendChild(t);
    });

    /* 移动端抽屉导航 */
    var btn  = document.getElementById('navToggle');
    var mask = document.getElementById('navMask');
    function closeNav() { document.body.classList.remove('nav-open'); }
    if (btn)  { btn.addEventListener('click', function () { document.body.classList.toggle('nav-open'); }); }
    if (mask) { mask.addEventListener('click', closeNav); }
    document.querySelectorAll('.sidebar a.nav-item').forEach(function (a) {
        a.addEventListener('click', closeNav);
    });
})();
</script>
</body>
</html>
