<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * RSS feed of latest torrents.
 *
 * Query params:
 *  - passkey   (required when MEMBERSONLY)
 *  - incldead  (1 = include torrents with 0 peers)
 *  - cat       (comma-separated category IDs)
 *  - user      (owner user ID)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Read and validate request values
// ------------------------------------------------------------------
$passkey  = $_GET['passkey']  ?? '';
$incldead = $_GET['incldead'] ?? '';
$cat      = $_GET['cat']      ?? '';
$user     = $_GET['user']     ?? '';

if (
    !is_string($passkey)
    || !is_string($incldead)
    || !is_string($cat)
    || !is_scalar($user)
) {
    redirect('home', __('No Permission'), 'info');
}

$passkey  = trim($passkey);
$incldead = strtolower(trim($incldead));
$cat      = trim($cat);
$user     = (string) $user;

// ------------------------------------------------------------------
// User filter
// ------------------------------------------------------------------
$userId = 0;

if ($user !== '') {
    if (!ctype_digit($user)) {
        redirect('home', __('No Permission'), 'info');
    }
    $userId = (int) $user;
}

// Auto-use logged-in user’s passkey when none supplied
if ($passkey === '' && $currentUser && !empty($currentUser->passkey)) {
    $passkey = (string) $currentUser->passkey;
}

// ------------------------------------------------------------------
// Validate passkey
// ------------------------------------------------------------------
$linkKey       = '';
$passkeyUserId = 0;

if ($passkey !== '') {
    $member = DB::run(
        'SELECT id FROM users WHERE passkey = ? LIMIT 1',
        [$passkey]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        redirect('home', __('No Permission'), 'info');
    }

    $passkeyUserId = (int) $member['id'];

    // Logged-in user cannot use another member’s passkey
    if (
        $currentUser
        && isset($currentUser->id)
        && $passkeyUserId !== (int) $currentUser->id
    ) {
        redirect('home', __('No Permission'), 'info');
    }

    $linkKey = $passkey;
}

if ($linkKey === '' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Category filter
// ------------------------------------------------------------------
$categories = [];

if ($cat !== '') {
    foreach (explode(',', $cat) as $category) {
        $category = trim($category);

        if ($category === '' || !ctype_digit($category)) {
            continue;
        }

        $categoryId = (int) $category;

        if ($categoryId > 0) {
            $categories[$categoryId] = $categoryId;
        }
    }

    $categories = array_values($categories);
}

// ------------------------------------------------------------------
// Build SQL
// ------------------------------------------------------------------
$where  = ["t.visible = 'yes'", "t.banned = 'no'"];
$params = [];

if ($incldead !== '1') {
    $where[] = '(t.seeders > 0 OR t.leechers > 0)';
}

if ($categories !== []) {
    $placeholders = implode(',', array_fill(0, count($categories), '?'));
    $where[]      = "t.category IN ($placeholders)";
    $params       = array_merge($params, $categories);
}

if ($userId > 0) {
    $where[]  = 't.owner = ?';
    $params[] = $userId;
}

$sqlWhere = 'WHERE ' . implode(' AND ', $where);

$rows = DB::run(
    "SELECT t.id, t.name, t.size, t.added, t.leechers, t.seeders,
            c.parent_cat AS cat_parent, c.name AS cat_name
     FROM torrents t
     LEFT JOIN categories c ON t.category = c.id
     $sqlWhere
     ORDER BY t.added DESC
     LIMIT 50",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// RSS output (no site theme)
// ------------------------------------------------------------------
while (ob_get_level() > 0) {
    ob_end_clean();
}

$charset = CONFIG['CHARSET'] ?? 'UTF-8';
$site    = CONFIG['SITENAME'] ?? 'Site';
$base    = rtrim(URLROOT, '/');

if (!preg_match('/^[a-zA-Z0-9._-]+$/', $charset)) {
    $charset = 'UTF-8';
}

$xml = static function ($value) use ($charset): string {
    return htmlspecialchars(
        (string) $value,
        ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE,
        $charset
    );
};

header('Content-Type: application/rss+xml; charset=' . $charset);
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

echo '<?xml version="1.0" encoding="' . $xml($charset) . '"?>' . "\n";
?>
<rss version="2.0">
<channel>
    <title><?= $xml($site) ?> RSS</title>
    <link><?= $xml($base) ?></link>
    <description>Latest torrents from <?= $xml($site) ?></description>
    <language>en-us</language>
    <lastBuildDate><?= date('r') ?></lastBuildDate>
<?php foreach ($rows as $row) :
    $id      = (int) $row['id'];
    $name    = (string) $row['name'];
    $pubdate = date('r', strtotime((string) ($row['added'] ?? 'now')) ?: time());

    $parentCategory = trim((string) ($row['cat_parent'] ?? ''));
    $childCategory  = trim((string) ($row['cat_name'] ?? ''));

    $categoryName = ($parentCategory !== '' && $childCategory !== '')
        ? $parentCategory . ' › ' . $childCategory
        : $parentCategory . $childCategory;

    $size     = mksize((int) $row['size']);
    $seeds    = max(0, (int) $row['seeders']);
    $leechers = max(0, (int) $row['leechers']);

    $guid     = $base . '/page/torrent/view/' . $id;
    $download = $base . '/page/torrents/download/' . $id;

    if ($linkKey !== '') {
        $download .= '/' . rawurlencode($linkKey);
    }

    $description = 'Category: ' . $categoryName
                 . ' | Size: ' . $size
                 . ' | Seeders: ' . $seeds
                 . ' | Leechers: ' . $leechers;
    ?>
    <item>
        <title><?= $xml($name) ?></title>
        <link><?= $xml($download) ?></link>
        <guid isPermaLink="true"><?= $xml($guid) ?></guid>
        <pubDate><?= $xml($pubdate) ?></pubDate>
        <?php if ($categoryName !== '') : ?>
            <category><?= $xml($categoryName) ?></category>
        <?php endif; ?>
        <description><?= $xml($description) ?></description>
    </item>
<?php endforeach; ?>
</channel>
</rss>
<?php
exit;