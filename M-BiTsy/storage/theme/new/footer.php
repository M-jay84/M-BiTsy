<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

?>
        </div><!-- /.portalmain -->

        <footer>
            <div class="footer-block border-box">
                <div class="footer-inner">
                    <div>
                        <a href="<?= e(url('contact/view')) ?>"><?= e(__('Contact us')) ?></a><br>
                        &copy; <a href="<?= e(url()) ?>"><?= e(CONFIG['SITENAME']) ?></a><br>
                        <?= e(__('Rss')) ?>
                        <a href="<?= e(url('rss/view')) ?>"><i class="fa fa-rss" style="color:#3b82f6"></i></a>
                        <a href="<?= e(url('rss/custom')) ?>"><i class="fa fa-rss-square" style="color:#60a5fa"></i></a>
                    </div>
                    <div style="text-align:right">
                        M-BiTsy By <a href="https://github.com/M-jay84/M-BiTsy">M-jay</a><br>
                        Support @ <a href="https://mbitsy.com" target="_blank" rel="noopener">M-BiTsy</a><br>
                        <?php
                        $totaltime = microtime(true) - (float) ($GLOBALS['tstart'] ?? microtime(true));
                        printf(e(__('Page Generated In')), $totaltime);
                        ?>
                    </div>
                </div>
            </div>
        </footer>

    </div><!-- /.main-column -->
</div><!-- /.app -->

<script>
function toggleDropdown(id) {
    document.querySelectorAll('.dropdown').forEach(function (el) {
        if (el.id !== id) {
            el.classList.remove('open');
        }
    });
    var target = document.getElementById(id);
    if (target) {
        target.classList.toggle('open');
    }
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown').forEach(function (el) {
            el.classList.remove('open');
        });
    }
});

(function () {
    var body = document.body;
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var menuToggle = document.getElementById('menuToggle');
    var collapseBtn = document.getElementById('sidebarCollapse');
    var expandBtn = document.getElementById('sidebarExpand');
    var storageKey = 'mbit_sidebar_collapsed';

    if (!sidebar) {
        return;
    }

    // Restore desktop collapse preference
    try {
        if (localStorage.getItem(storageKey) === '1' && window.innerWidth > 900) {
            body.classList.add('sidebar-collapsed');
        }
    } catch (e) {}

    function openMobile() {
        body.classList.add('sidebar-open-mobile');
    }

    function closeMobile() {
        body.classList.remove('sidebar-open-mobile');
    }

    function collapseDesktop() {
        body.classList.add('sidebar-collapsed');
        try { localStorage.setItem(storageKey, '1'); } catch (e) {}
    }

    function expandDesktop() {
        body.classList.remove('sidebar-collapsed');
        try { localStorage.setItem(storageKey, '0'); } catch (e) {}
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            if (body.classList.contains('sidebar-open-mobile')) {
                closeMobile();
            } else {
                openMobile();
            }
        });
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            collapseDesktop();
        });
    }

    if (expandBtn) {
        expandBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            expandDesktop();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', closeMobile);
    }

    // Close mobile drawer on resize to desktop
    window.addEventListener('resize', function () {
        if (window.innerWidth > 900) {
            closeMobile();
        }
    });
})();
</script>

<script src="<?= e(url('storage/theme/default/js/checkall.js')) ?>"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.15.6/highlight.min.js"></script>
<script>hljs.initHighlightingOnLoad();</script>
<script src="<?= e(url('storage/theme/default/js/overlib.js')) ?>"></script>

<?php
require THEME_PATH . '/default/js/tags.js';
require THEME_PATH . '/default/js/shoutbox.js';
require THEME_PATH . '/default/js/carousel.js';
require THEME_PATH . '/default/js/usersearch.js';
?>

</body>
</html>
<?php
if (ob_get_level() > 0) {
    ob_end_flush();
}