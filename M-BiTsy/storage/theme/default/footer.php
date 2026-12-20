        </div><!-- /.portalmain -->

        <!-- Right sidebar -->
        <div class="portal_sidebar">
            <?php if (!in_array($_GET['url'], CONFIG['ISURL'])) : ?>
                <?php
                require THEME_PATH . '/default/block/navigate_block.php';
                require THEME_PATH . '/default/block/usersonline_block.php';
                require THEME_PATH . '/default/block/invite_block.php';
                require THEME_PATH . '/default/block/newestmember_block.php';
                require THEME_PATH . '/default/block/search_block.php';
                require THEME_PATH . '/default/block/statistics_block.php';
                ?>
            <?php endif; ?>
        </div>

    </div><!-- /.layout -->
</div><!-- /.container -->

<?php // ===================================================================== ?>
<?php // Footer                                                              ?>
<?php // ===================================================================== ?>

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
                Support @ <a href="https://https://mbitsy.com" target="_blank" rel="noopener">M-BiTsy</a><br>
                <?php
                $totaltime = microtime(true) - (float) ($GLOBALS['tstart'] ?? microtime(true));
                printf(e(__('Page Generated In')), $totaltime);
                ?>
            </div>
        </div>
    </div>
</footer>

<?php // ===================================================================== ?>
<?php // Scripts                                                             ?>
<?php // ===================================================================== ?>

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

// Close dropdowns when clicking outside.
document.addEventListener('click', function (e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown').forEach(function (el) {
            el.classList.remove('open');
        });
    }
});

// Mobile menu toggle.
document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.getElementById('menuToggle');
    const mobileNav  = document.getElementById('mobileNav');

    if (menuToggle && mobileNav) {
        menuToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            mobileNav.classList.toggle('open');
            menuToggle.classList.toggle('active');
        });

        document.addEventListener('click', function (e) {
            if (!mobileNav.contains(e.target) && !menuToggle.contains(e.target)) {
                mobileNav.classList.remove('open');
                menuToggle.classList.remove('active');
            }
        });
    }
});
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