<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Admin CP footer: close content + scripts.
 */
?>
    </div><!-- .admin-content -->
</div><!-- .admin-wrapper -->

<!-- === Admin footer === -->
<footer style="padding:12px 16px;background:#121212;border-top:1px solid #1e3a8a;font-size:13px;">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;max-width:1600px;margin:0 auto;">
        <div>
            &copy; <a href="<?= e(url()) ?>"><?= e(CONFIG['SITENAME'] ?? '') ?></a>
        </div>
        <div>
            M-BiTsy By <a href="https://github.com/M-jay84/M-BiTsy">M-jay</a> |
            <?php
            $totaltime = microtime(true) - (float) ($GLOBALS['tstart'] ?? microtime(true));
            printf(e(__('Page Generated In')), $totaltime);
            ?>
        </div>
    </div>
</footer>
<!-- === /Admin footer === -->

<script>
// Toggle a sidebar menu section open/closed
function toggleMenu(header) {
    var items = header.nextElementSibling;
    var open = items.classList.contains('open');
    items.classList.toggle('open', !open);
    header.classList.toggle('active', !open);
    saveMenuState();
}

// Persist which sections are open
function saveMenuState() {
    var openSections = [];
    document.querySelectorAll('.menu-section').forEach(function (section, index) {
        if (section.querySelector('.menu-items') && section.querySelector('.menu-items').classList.contains('open')) {
            openSections.push(index);
        }
    });
    localStorage.setItem('adminMenuOpen', JSON.stringify(openSections));
}

// Restore open sections from localStorage
function restoreMenuState() {
    var openSections = JSON.parse(localStorage.getItem('adminMenuOpen') || '[]');
    document.querySelectorAll('.menu-section').forEach(function (section, index) {
        if (openSections.indexOf(index) !== -1) {
            var items = section.querySelector('.menu-items');
            var header = section.querySelector('.menu-header');
            if (items) items.classList.add('open');
            if (header) header.classList.add('active');
        }
    });
}

// Highlight the current page link and open its section
function highlightCurrentLink() {
    var currentPath = window.location.pathname + window.location.search;
    document.querySelectorAll('.admin-sidebar .menu-items a').forEach(function (link) {
        var href = link.getAttribute('href') || '';
        var path = href.replace(/^https?:\/\/[^/]+/, '');
        if (path && currentPath.indexOf(path) !== -1) {
            link.classList.add('active');
            var menuItems = link.closest('.menu-items');
            if (menuItems) {
                menuItems.classList.add('open');
                var header = menuItems.previousElementSibling;
                if (header) header.classList.add('active');
            }
        }
    });
}

// Toggle a dropdown menu
function toggleDropdown(id) {
    document.querySelectorAll('.dropdown').forEach(function (d) {
        if (d.id !== id) d.classList.remove('open');
    });
    var el = document.getElementById(id);
    if (el) el.classList.toggle('open');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function (e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown').forEach(function (d) {
            d.classList.remove('open');
        });
    }
});

// Mobile sidebar toggle
function toggleSidebar() {
    var sb = document.getElementById('adminSidebar');
    if (sb) sb.classList.toggle('open');
}

// Show/hide the mobile menu button based on viewport
function syncSidebarToggle() {
    var btn = document.getElementById('sidebarToggle');
    if (btn) btn.style.display = window.innerWidth <= 900 ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    restoreMenuState();
    highlightCurrentLink();
    syncSidebarToggle();
});
window.addEventListener('resize', syncSidebarToggle);
</script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
<script src="<?= e(url('storage/theme/default/js/checkall.js')) ?>"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.15.6/highlight.min.js"></script>
<script>hljs.initHighlightingOnLoad();</script>
<script src="<?= e(url('storage/theme/default/js/tags.js')) ?>"></script>
</body>
</html>
<?php
if (ob_get_level() > 0) {
    ob_end_flush();
}