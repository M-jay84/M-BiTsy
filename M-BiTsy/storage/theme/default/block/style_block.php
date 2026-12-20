<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: theme + language switcher.
 *
 * Posts to stylesheet/submit with CSRF token.
 * Options come from the stylesheets and languages tables.
 * Current values are taken from the user row, falling back to CONFIG defaults.
 *
 * Guests on MEMBERSONLY sites are skipped.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$user = Auth::user();

$styles = DB::run(
    'SELECT id, uri, name FROM stylesheets ORDER BY name ASC'
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

$languages = DB::run(
    'SELECT id, uri, name FROM languages ORDER BY name ASC'
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

$currentStyle = (string) ($user->stylesheet ?? CONFIG['DEFAULTTHEME'] ?? 'default');
$currentLang  = (string) ($user->language ?? CONFIG['DEFAULTLANG'] ?? 'english');

block_begin(__('Theme') . ' / ' . __('Language'));
?>
<form method="post" action="<?= e(url('stylesheet/submit')) ?>">
    <?= function_exists('csrf_field') ? csrf_field() : '' ?>

    <div class="form-group">
        <label class="d-block text-center"><?= e(__('Theme')) ?></label>
        <select name="stylesheet" class="form-control" style="width:95%">
            <?php foreach ($styles as $s) : ?>
                <?php
                $uri = (string) ($s['uri'] ?? '');
                $sel = (
                    $uri === $currentStyle
                    || (string) ($s['id'] ?? '') === $currentStyle
                ) ? ' selected' : '';
                ?>
                <option value="<?= e($uri) ?>"<?= $sel ?>><?= e((string) ($s['name'] ?? $uri)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label class="d-block text-center"><?= e(__('Language')) ?></label>
        <select name="language" class="form-control" style="width:95%">
            <?php foreach ($languages as $lang) : ?>
                <?php
                $uri = (string) ($lang['uri'] ?? '');
                $sel = (
                    $uri === $currentLang
                    || (string) ($lang['id'] ?? '') === $currentLang
                ) ? ' selected' : '';
                ?>
                <option value="<?= e($uri) ?>"<?= $sel ?>><?= e((string) ($lang['name'] ?? $uri)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </p>
</form>
<?php
block_end();