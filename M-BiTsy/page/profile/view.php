<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * User profile page.
 *
 * Route: /profile/view/{id}
 *
 * Displays user profile, personal information, activity and statistics.
 * Staff information is displayed separately.
 * Includes profile editing, admin editing, reporting and account modals.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\FriendsHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (($currentUser->view_users ?? '') !== 'yes' && (int) $currentUser->id !== $id) {
    redirect('home', __('No User View'), 'info');
}

// ------------------------------------------------------------------
// Load user (explicit columns only – no passwords, secrets, tokens)
// ------------------------------------------------------------------
$user = DB::run(
    'SELECT
        id,
        username,
        email,
        status,
        added,
        last_login,
        last_access,
        last_browse,
        privacy,
        stylesheet,
        language,
        acceptpms,
        ip,
        class,
        avatar,
        uploaded,
        downloaded,
        title,
        donated,
        country,
        notifs,
        enabled,
        modcomment,
        gender,
        client,
        age,
        warned,
        signature,
        forumbanned,
        invited_by,
        invitees,
        invites,
        invitedate,
        commentpm,
        passkey,
        page,
        tzoffset,
        hideshoutbox,
        seedbonus,
        vip,
        vipuntil,
        shoutboxpos,
        downloadbanned,
        hitruns,
        message_count,
        ratiowarned
    FROM users
    WHERE id = ?
    LIMIT 1',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    redirect('home', __('No User'), 'info');
}

// Disabled / pending accounts are only visible to staff with edit_users
if (
    (($user['enabled'] ?? '') === 'no' || ($user['status'] ?? '') === 'pending')
    && ($currentUser->edit_users ?? '') !== 'yes'
) {
    redirect('home', __('No Access Account Disabled'), 'info');
}

// Strong privacy: only self and staff
if (
    ($user['privacy'] ?? '') === 'strong'
    && !Auth::isStaff()
    && (int) $currentUser->id !== $id
) {
    redirect('home', __('User Private'), 'info');
}

// ------------------------------------------------------------------
// Counts and statistics
// ------------------------------------------------------------------
$count = [
    'numtorrents' => (int) DB::run(
        'SELECT COUNT(id) FROM torrents WHERE owner = ?',
        [$id]
    )->fetchColumn(),

    'numcomments' => (int) DB::run(
        'SELECT COUNT(id) FROM comments WHERE user = ?',
        [$id]
    )->fetchColumn(),

    'numforumposts' => (int) DB::run(
        'SELECT COUNT(id) FROM forum_posts WHERE userid = ?',
        [$id]
    )->fetchColumn(),

    'numhnr' => (int) DB::run(
        "SELECT COUNT(*) FROM snatched WHERE uid = ? AND hnr = 'yes'",
        [$id]
    )->fetchColumn(),
];

$userRatio = ((int) $user['downloaded'] > 0)
    ? number_format((int) $user['uploaded'] / (int) $user['downloaded'], 1)
    : '---';

$avatar = !empty($user['avatar'])
    ? data_uri(AVATAR_PATH . '/' . $user['avatar'])
    : url('storage/theme/default/images/misc/default_avatar.webp');

$userSignature = stripslashes((string) ($user['signature'] ?? ''));

// ------------------------------------------------------------------
// Country and profile settings
// ------------------------------------------------------------------
$countries = DB::run(
    'SELECT id, name FROM countries ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$country = null;

if (!empty($user['country'])) {
    $country = DB::run(
        'SELECT name, flagpic FROM countries WHERE id = ? LIMIT 1',
        [(int) $user['country']]
    )->fetch(PDO::FETCH_ASSOC) ?: null;
}

$currentCountry = (int) ($user['country'] ?? 0);
$tzDropdown     = timeZoneDropDown($user['tzoffset'] ?? 0);

// Notification preference
$pmNotifications = str_contains((string) ($user['notifs'] ?? ''), '[pm]');

// ------------------------------------------------------------------
// Invitation information
// ------------------------------------------------------------------
$invitees = array_reverse(explode(' ', (string) ($user['invitees'] ?? '')));
$inviteeNames = [];

foreach ($invitees as $invitee) {
    if ($invitee === '') {
        continue;
    }

    $row = DB::run(
        'SELECT id FROM users WHERE id = ? AND status = ?',
        [(int) $invitee, 'confirmed']
    )->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $inviteeNames[] = coloredname((int) $row['id']);
    }
}

// Average daily transfer calculations
$days = max(
    1,
    (time() - strtotime((string) ($user['added'] ?? 'now'))) / 86400
);

$avgDailyDownload = mksize((float) $user['downloaded'] / $days);
$avgDailyUpload   = mksize((float) $user['uploaded'] / $days);

$title = __('User Details For') . ' ' . strip_tags(coloredname($id));

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header($title);
block_begin($title);
render_flash();
?>

<!-- ==============================================================
     PROFILE TOOLBAR
=============================================================== -->
<div class="profile-toolbar">

    <?php if (($currentUser->edit_users ?? '') === 'yes') : ?>
        <a href="<?= e(url('peers/view/seeding/' . $user['id'])) ?>"
           title="<?= e(__('Peers')) ?>" class="ttbtn">
            <i class="fa fa-users"></i> <?= e(__('Peers')) ?>
        </a>

        <a href="<?= e(url('snatch/view/' . $user['id'] . '/user')) ?>"
           title="<?= e(__('Snatch')) ?>" class="ttbtn">
            <i class="fa fa-history"></i> <?= e(__('Snatch')) ?>
        </a>
    <?php endif; ?>

    <a href="<?= e(url('friend/view/' . $user['id'])) ?>"
       title="<?= e(__('Friends')) ?>" class="ttbtn">
        <i class="fa fa-bookmark"></i> <?= e(__('Friends')) ?>
    </a>

    <?php if (
        (int) $currentUser->id === $id
        || Auth::isStaff()
    ) : ?>
        <a href="<?= e(url('bookmark/view/' . $user['id'])) ?>"
           title="<?= e(__('Bookmark')) ?>" class="ttbtn">
            <i class="fa fa-bookmark"></i> <?= e(__('Bookmark')) ?>
        </a>

        <a href="<?= e(url('warning/view/' . $user['id'])) ?>"
           title="<?= e(__('Warning')) ?>" class="ttbtn">
            <i class="fa fa-exclamation-circle"></i> <?= e(__('Warning')) ?>
        </a>

        <a href="#"
           onclick="document.getElementById('reportModal').classList.add('open');return false;"
           title="<?= e(__('Report')) ?>" class="ttbtn">
            <i class="fa fa-exclamation-triangle"></i> <?= e(__('Report')) ?>
        </a>
    <?php endif; ?>

    <?php if (
        (int) $currentUser->id === $id
        || (int) ($currentUser->class ?? 0) > (int) (CONFIG['_UPLOADER'] ?? 0)
    ) : ?>
        <a href="#"
           onclick="document.getElementById('editModal').classList.add('open');return false;"
           title="<?= e(__('Edit')) ?>" class="ttbtn">
            <i class="fa fa-pencil"></i> <?= e(__('Edit')) ?>
        </a>
    <?php endif; ?>

    <?php if ((int) ($currentUser->class ?? 0) >= (int) (CONFIG['_UPLOADER'] ?? 0)) : ?>
        <a href="#"
           onclick="document.getElementById('adminModal').classList.add('open');return false;"
           title="<?= e(__('Admin')) ?>" class="ttbtn">
            <i class="fa fa-user-secret"></i> <?= e(__('Admin')) ?>
        </a>
    <?php endif; ?>

</div>
<!-- === /PROFILE TOOLBAR === -->

<!-- ==========================================================
     USER PROFILE
=========================================================== -->
<div class="profile-grid border-box">

    <!-- ======================================================
         ACCOUNT INFORMATION
    ======================================================= -->
    <section class="profile-card border-box">
        <h3><?= e(__('Account Information')) ?></h3>

        <div class="profile-avatar-wrap">
            <img class="profile-avatar" src="<?= e($avatar) ?>" alt="">
        </div>

        <p>
            <?= e(__('Username')) ?>:
            <?= coloredname((int) $user['id']) ?>
        </p>

        <p>
            <?= e(__('Userclass')) ?>:
            <?= e(get_user_class_name($user['class'] ?? 0)) ?>
        </p>

        <p>
            <?= e(__('Title')) ?>:
            <em><?= format_comment($user['title'] ?? '') ?></em>
        </p>

        <p>
            <?= e(__('Joined')) ?>:
            <?= e(date('j F y', strtotime(user_timezone_date($user['added'] ?? '')))) ?>
        </p>

        <p>
            <?= e(__('Last Login')) ?>:
            <?= e(date('j F y', strtotime(user_timezone_date($user['last_login'] ?? '')))) ?>
        </p>

        <p>
            <?= e(__('Last Visit')) ?>:
            <?= e(date('j F y', strtotime(user_timezone_date($user['last_access'] ?? '')))) ?>
        </p>

        <p>
            <?= e(__('Last Seen')) ?>:
            <?= e($user['page'] ?? '') ?>
        </p>

        <p>
            <?= e(__('Theme Name')) ?>:
            <?= e($user['stylesheet'] ?? '') ?>
        </p>

        <p>
            <?= e(__('Language')) ?>:
            <?= e($user['language'] ?? '') ?>
        </p>

        <?php if (!empty($user['vip'])) : ?>
            <hr>

            <p>
                <strong><?= e(__('VIP')) ?>:</strong>
                <?= e(__('Yes')) ?>
            </p>

            <?php if (!empty($user['vipuntil'])) : ?>
                <p>
                    <?= e(__('VIP Until')) ?>:
                    <?= e(date('j F y', strtotime(user_timezone_date($user['vipuntil'])))) ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <!-- === /ACCOUNT INFORMATION === -->

    <!-- ======================================================
         PERSONAL INFORMATION
    ======================================================= -->
    <section class="profile-card border-box">
        <h3><?= e(__('Personal Information')) ?></h3>

        <p>
            <?= e(__('Age')) ?>:
            <?= e((string) ($user['age'] ?? '')) ?>
        </p>

        <p>
            <?= e(__('Gender')) ?>:
            <?= e($user['gender'] ?? '') ?>
        </p>

        <p>
            <?= e(__('Client')) ?>:
            <?= e($user['client'] ?? '') ?>
        </p>

        <p>
            <?= e(__('Country')) ?>:

            <?php if ($country) : ?>
                <?php if (!empty($country['flagpic'])) : ?>
                    <img src="<?= e(url('storage/theme/default/images/languages/' . $country['flagpic'])) ?>"
                         alt="<?= e($country['name']) ?>"
                         title="<?= e($country['name']) ?>"
                         style="height:14px;vertical-align:middle;margin-right:4px;">
                <?php endif; ?>

                <?= e($country['name']) ?>
            <?php else : ?>
                <?= e(__('Unknown')) ?>
            <?php endif; ?>
        </p>

        <p>
            <?= e(__('Donated')) ?>:
            <?= e(CONFIG['CURRENCYSYMBOL'] ?? '') ?><?= number_format((float) ($user['donated'] ?? 0), 2) ?>
        </p>

        <p>
            <?= e(__('Warnings')) ?>:
            <?= e($user['warned'] ?? '') ?>
        </p>

        <p>
            <?= e(__('Signature')) ?>:
        </p>

        <div><?= format_comment($userSignature) ?></div>

        <hr>

        <!-- === Invitations === -->
        <h4><?= e(__('Invitations')) ?></h4>

        <?php if (!empty($user['invited_by'])) : ?>
            <p>
                <strong><?= e(__('Invited By')) ?>:</strong>
                <?= coloredname((int) $user['invited_by']) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($user['invitedate'])) : ?>
            <p>
                <?= e(__('Invitation Date')) ?>:
                <?= e(date('j F y', strtotime(user_timezone_date($user['invitedate'])))) ?>
            </p>
        <?php endif; ?>

        <p>
            <strong><?= e(__('Invites')) ?>:</strong>
            <?= number_format((int) ($user['invites'] ?? 0)) ?>
        </p>

        <?php if ($inviteeNames !== []) : ?>
            <p>
                <strong><?= e(__('Invitees')) ?>:</strong>
                <?= implode(', ', $inviteeNames) ?>
            </p>
        <?php endif; ?>

        <p>
            [<a href="<?= e(url('invite/tree/' . $user['id'])) ?>">
                <?= e(__('Invite Tree')) ?>
            </a>]
        </p>
        <!-- === /Invitations === -->
    </section>
    <!-- === /PERSONAL INFORMATION === -->

    <!-- ======================================================
         ACTIVITY AND STATISTICS
    ======================================================= -->
    <section class="profile-card border-box">
        <h3><?= e(__('Activity & Statistics')) ?></h3>

        <h4><?= e(__('Activity')) ?></h4>

        <p>
            <?= e(__('Accept Pms')) ?>:
            <?= e(($user['acceptpms'] ?? '') === 'yes'
                ? __('Yes')
                : __('Staff Only')) ?>
        </p>

        <p>
            <?= e(__('Comment Pm')) ?>:
            <?= e(($user['commentpm'] ?? '') === 'yes'
                ? __('Yes')
                : __('No')) ?>
        </p>

        <p>
            <?= e(__('Email Notification')) ?>:
            <?= e($pmNotifications ? __('Enabled') : __('Disabled')) ?>
        </p>

        <p>
            <?= e(__('Hit Runs')) ?>:
            <?= number_format((int) ($user['hitruns'] ?? 0)) ?>
        </p>

        <p>
            <?= e(__('Message Count')) ?>:
            <?= number_format((int) ($user['message_count'] ?? 0)) ?>
        </p>

        <hr>

        <h4><?= e(__('Statistics')) ?></h4>

        <p>
            <?= e(__('Uploaded')) ?>:
            <?= mksize($user['uploaded'] ?? 0) ?>
        </p>

        <p>
            <?= e(__('Downloaded')) ?>:
            <?= mksize($user['downloaded'] ?? 0) ?>
        </p>

        <p>
            <?= e(__('Ratio')) ?>:
            <?= get_ratio_color($userRatio) ?>
        </p>

        <p>
            <?= e(__('Bonus')) ?>:
            <a href="<?= e(url('bonus/view')) ?>">
                <?= e((string) ($user['seedbonus'] ?? '0')) ?>
            </a>
        </p>

        <p>
            <?= e(__('HNR')) ?>:
            <?= number_format($count['numhnr']) ?>
        </p>

        <p>
            <?= e(__('Avg Daily Dl')) ?>:
            <?= $avgDailyDownload ?>
        </p>

        <p>
            <?= e(__('Avg Daily Ul')) ?>:
            <?= $avgDailyUpload ?>
        </p>

        <p>
            <?= e(__('Torrents')) ?>:
            <a href="<?= e(url('snatch/view/' . $user['id'] . '/user')) ?>">
                <?= number_format($count['numtorrents']) ?>
            </a>
        </p>

        <p>
            <?= e(__('Comments')) ?>:
            <a href="<?= e(url('comment/view/' . $user['id'] . '/user')) ?>">
                <?= number_format($count['numcomments']) ?>
            </a>
        </p>

        <p>
            <?= e(__('Posts')) ?>:
            <a href="<?= e(url('post/user/' . $user['id'])) ?>">
                <?= number_format($count['numforumposts']) ?>
            </a>
        </p>

        <?= FriendsHelper::actionButtons($id) ?>

        <?php if (
            (int) $currentUser->id === $id
            || (int) ($currentUser->class ?? 0) > (int) (CONFIG['_UPLOADER'] ?? 0)
        ) : ?>
            <hr>

            <div class="profile-actions">
                <a href="#"
                   onclick="document.getElementById('changepassModal').classList.add('open');return false;">
                    <?= e(__('Reset Password')) ?>
                </a>

                <a href="#"
                   onclick="document.getElementById('changeemailModal').classList.add('open');return false;">
                    <?= e(__('Reset Email')) ?>
                </a>
            </div>
        <?php endif; ?>
    </section>
    <!-- === /ACTIVITY AND STATISTICS === -->

</div>
<!-- === /USER PROFILE === -->

<!-- ==========================================================
     STAFF-ONLY PROFILE INFORMATION
=========================================================== -->
<?php if (Auth::isStaff()) : ?>

    <h3 class="text-center"><?= e(__('Staff Information')) ?></h3>

    <div class="profile-grid border-box">

        <!-- ==================================================
             ACCOUNT AND SECURITY
        =================================================== -->
        <section class="profile-card border-box">
            <h3><?= e(__('Account & Security')) ?></h3>

            <p>
                <?= e(__('Email')) ?>:
                <?= e($user['email'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Passkey')) ?>:
                <?= e($user['passkey'] ?? '') ?>
            </p>

            <p>
                <?= e(__('IP')) ?>:
                <?= e($user['ip'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Account Status')) ?>:
                <?= e($user['status'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Enabled')) ?>:
                <?= e($user['enabled'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Privacy')) ?>:
                <?= e($user['privacy'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Last Browse')) ?>:
                <?= !empty($user['last_browse'])
                    ? e(date('j F y', strtotime(user_timezone_date($user['last_browse']))))
                    : e(__('Unknown')) ?>
            </p>
        </section>
        <!-- === /ACCOUNT AND SECURITY === -->

        <!-- ==================================================
             MODERATION
        =================================================== -->
        <section class="profile-card border-box">
            <h3><?= e(__('Moderation')) ?></h3>

            <p>
                <?= e(__('Warned')) ?>:
                <?= e($user['warned'] ?? 'no') ?>
            </p>

            <p>
                <?= e(__('Forum Ban')) ?>:
                <?= e($user['forumbanned'] ?? 'no') ?>
            </p>

            <p>
                <?= e(__('Download Banned')) ?>:
                <?= e($user['downloadbanned'] ?? 'no') ?>
            </p>

            <p>
                <?= e(__('Shoutbox Banned')) ?>:
                <?= e($user['shoutboxpos'] ?? 'no') ?>
            </p>

            <p>
                <?= e(__('Ratio Warned')) ?>:
                <?= e($user['ratiowarned'] ?? 'no') ?>
            </p>

            <hr>

            <p><strong><?= e(__('Mod Comment')) ?>:</strong></p>
            <div><?= format_comment($user['modcomment'] ?? '') ?></div>
        </section>
        <!-- === /MODERATION === -->

        <!-- ==================================================
             STAFF ACTIVITY AND SETTINGS
        =================================================== -->
        <section class="profile-card border-box">
            <h3><?= e(__('Staff Activity & Settings')) ?></h3>

            <p>
                <?= e(__('Message Count')) ?>:
                <?= number_format((int) ($user['message_count'] ?? 0)) ?>
            </p>

            <p>
                <?= e(__('Hit Runs')) ?>:
                <?= number_format((int) ($user['hitruns'] ?? 0)) ?>
            </p>

            <p>
                <?= e(__('Notification Settings')) ?>:
                <?= e($user['notifs'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Accept Pms')) ?>:
                <?= e($user['acceptpms'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Comment Pm')) ?>:
                <?= e($user['commentpm'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Hide Shoutbox')) ?>:
                <?= e($user['hideshoutbox'] ?? '') ?>
            </p>

            <p>
                <?= e(__('Timezone Offset')) ?>:
                <?= e((string) ($user['tzoffset'] ?? '')) ?>
            </p>
        </section>
        <!-- === /STAFF ACTIVITY AND SETTINGS === -->

    </div>

<?php endif; ?>
<!-- === /STAFF-ONLY PROFILE INFORMATION === -->

<!-- ==============================================================
     REPORT MODAL
=============================================================== -->
<form method="post" action="<?= e(url('report/submit')) ?>">
    <?= csrf_field() ?>

    <div class="modal" id="reportModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <p class="text-center"><?= e(__('Are You Sure Report')) ?> user</p>

                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="type" value="user">

                    <p class="text-center"><?= e(__('Enter Reason')) ?></p>
                    <input class="fullwidth" type="text" name="reason">
                </div>

                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('reportModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>

                    <button type="submit" class="ttbtn">
                        <?= e(__('Report')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /REPORT MODAL === -->

<!-- ==============================================================
     EDIT PROFILE MODAL
=============================================================== -->
<?php
$languages = DB::run(
    'SELECT id, uri, name FROM languages ORDER BY name ASC'
)->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>

<?php $acceptPms = ($user['acceptpms'] ?? '') === 'yes'; ?>

<form method="post" action="<?= e(url('profile/edit/' . $id)) ?>">
    <?= csrf_field() ?>

    <div class="modal" id="editModal">
        <div class="modal-dialog">
            <div class="modal-content modal-wide">
                <div class="modal-body">

                    <div class="profile-edit-grid">

                        <!-- === Left column: preferences === -->
                        <div>
                            <p><strong><?= e(__('Accept Pms')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="acceptpms" value="yes"
                                    <?= $acceptPms ? 'checked' : '' ?>>
                                <?= e(__('From All')) ?>
                            </label>

                            <label>
                                <input type="radio" name="acceptpms" value="no"
                                    <?= !$acceptPms ? 'checked' : '' ?>>
                                <?= e(__('From Staff Only')) ?>
                            </label>

                            <p><strong><?= e(__('Account Privacy Lvl')) ?>:</strong></p>

                            <label>
                                <input type="checkbox" name="privacy" value="yes"
                                    <?= ($user['privacy'] ?? '') === 'strong' ? 'checked' : '' ?>>
                                <em><?= e(__('Account Privacy Lvl Msg')) ?></em>
                            </label>

                            <p><strong><?= e(__('Email Notification')) ?>:</strong></p>

                            <label>
                                <input type="checkbox" name="pmnotif" value="yes"
                                    <?= $pmNotifications ? 'checked' : '' ?>>
                                <?= e(__('Pm Notify Me')) ?>
                            </label>

                            <label><?= e(__('Theme')) ?></label>
                            <?php
                            $styles = DB::run(
                                'SELECT id, uri, name FROM stylesheets ORDER BY name ASC'
                            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

                            $currentStyle = (string) (
                                $user['stylesheet']
                                ?? CONFIG['DEFAULTTHEME']
                                ?? 'default'
                            );
                            ?>

                            <select name="stylesheet" id="stylesheet" class="form-control">
                                <?php foreach ($styles as $s) : ?>
                                    <?php
                                    $uri = (string) ($s['uri'] ?? '');
                                    $selected = ($uri === $currentStyle) ? ' selected' : '';
                                    ?>
                                    <option value="<?= e($uri) ?>"<?= $selected ?>>
                                        <?= e((string) ($s['name'] ?? $uri)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <label><?= e(__('Preferred Client')) ?></label>
                            <input type="text" name="client" maxlength="20"
                                   value="<?= e($user['client'] ?? '') ?>">

                            <label><?= e(__('Age')) ?></label>
                            <input type="text" name="age" maxlength="2"
                                   value="<?= e((string) ($user['age'] ?? '')) ?>">

                            <label><?= e(__('Gender')) ?></label>
                            <select name="gender">
                                <option value="Male"
                                    <?= ($user['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>
                                    Male
                                </option>

                                <option value="Female"
                                    <?= ($user['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>
                                    Female
                                </option>

                                <option value=""
                                    <?= ($user['gender'] ?? '') === '' ? 'selected' : '' ?>>
                                    —
                                </option>
                            </select>

                            <label><?= e(__('Country')) ?></label>
                            <select name="country" class="form-control">
                                <option value="0"><?= e(__('Country')) ?></option>

                                <?php foreach ($countries as $c) : ?>
                                    <option value="<?= (int) $c['id'] ?>"
                                        <?= $currentCountry === (int) $c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['name'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- === /Left column === -->

                        <!-- === Right column: identity & about === -->
                        <div>
                            <label><?= e(__('Avatar')) ?></label>

                            <a href="#" class="ttbtn"
                               onclick="document.getElementById('avatarModal').classList.add('open');return false;">
                                Upload Avatar (90×90)
                            </a>
                            <br>

                            <label><?= e(__('Title')) ?></label>
                            <input type="text" name="title"
                                   value="<?= e(strip_tags($user['title'] ?? '')) ?>">

                            <em><?= e(__('Html Not Allowed')) ?></em>
                            <br>

                            <div class="form-group">
                                <label for="language"><?= e(__('Language')) ?></label>
                                <select name="language" id="language" class="form-control">
                                    <?php foreach ($languages as $lang) : ?>
                                        <?php
                                        $uri = (string) ($lang['uri'] ?? '');
                                        $sel = (
                                            $uri === $currentLang
                                            || (string) ($lang['id'] ?? '') === $currentLang
                                        ) ? ' selected' : '';
                                        ?>
                                        <option value="<?= e($uri) ?>"<?= $sel ?>>
                                            <?= e((string) ($lang['name'] ?? $uri)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="info"><?= e(__('About Me')) ?></label>
                                <textarea
                                    name="info"
                                    id="info"
                                    class="form-control"
                                    rows="4"
                                ><?= e((string) ($user['info'] ?? '')) ?></textarea>
                            </div>

                            <label><?= e(__('Signature')) ?></label>
                            <textarea name="signature" rows="6"><?= e($user['signature'] ?? '') ?></textarea>

                            <em><?= sprintf(e(__('Max Chars')), 150) ?>, <?= e(__('Html Not Allowed')) ?></em>
                            <br>

                            <label>
                                <input type="checkbox" name="resetpasskey" value="1">
                                <strong><?= e(__('Reset Passkey')) ?></strong> —
                                <em><?= e(__('Reset Passkey Msg')) ?></em>
                            </label>
                            <br>

                            <?php if (!empty(CONFIG['SHOUTBOX'])) : ?>
                                <label>
                                    <input type="checkbox" name="hideshoutbox" value="yes"
                                        <?= ($user['hideshoutbox'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                    <?= e(__('Hide Shout')) ?>
                                </label>
                                <br>
                            <?php endif; ?>

                            <label><?= e(__('Timezone')) ?></label>
                            <select name="tzoffset">
                                <?= $tzDropdown ?>
                            </select>
                        </div>
                        <!-- === /Right column === -->

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('editModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>

                    <button type="submit" class="ttbtn">
                        <?= e(__('Submit')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /EDIT PROFILE MODAL === -->

<!-- ==============================================================
     AVATAR UPLOAD MODAL
=============================================================== -->
<form method="post" action="<?= e(url('profilechange/changeavatar/' . $id)) ?>"
      enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="modal" id="avatarModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body text-center">
                    <p><strong><?= e(__('Avatar Upload')) ?></strong></p>
                    <input type="file" name="file" accept="image/*">
                </div>

                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('avatarModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>

                    <button type="submit" class="ttbtn">
                        <?= e(__('Upload')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /AVATAR UPLOAD MODAL === -->

<!-- ==============================================================
     ADMIN EDIT MODAL
=============================================================== -->
<?php if (Auth::isStaff()) :
    $enabled        = ($user['enabled'] ?? '') === 'yes';
    $warned         = ($user['warned'] ?? '') === 'yes';
    $forumBanned    = ($user['forumbanned'] ?? '') === 'yes';
    $downloadBanned = ($user['downloadbanned'] ?? '') === 'yes';
    $shoutboxPos    = ($user['shoutboxpos'] ?? '') === 'yes';
    $modComment     = e($user['modcomment'] ?? '');
?>

<form method="post" action="<?= e(url('profile/adminedit/' . $id)) ?>">
    <?= csrf_field() ?>

    <div class="modal" id="adminModal">
        <div class="modal-dialog">
            <div class="modal-content modal-wide">
                <div class="modal-body">

                    <div class="profile-admin-grid">

                        <!-- === Admin left: transfer & contact === -->
                        <div>
                            <label><?= e(__('Uploaded')) ?></label>
                            <input type="text" name="uploaded"
                                   value="<?= e(mksize($user['uploaded'] ?? 0, 9)) ?>">
                            <br>

                            <label><?= e(__('Downloaded')) ?></label>
                            <input type="text" name="downloaded"
                                   value="<?= e(mksize($user['downloaded'] ?? 0, 9)) ?>">

                            <label><?= e(__('Email')) ?></label>
                            <input type="text" name="email"
                                   value="<?= e($user['email'] ?? '') ?>">
                            <br>

                            <label><?= e(__('IP Address')) ?></label>
                            <input type="text" name="ip"
                                   value="<?= e($user['ip'] ?? '') ?>">
                            <br>

                            <label><?= e(__('Invites')) ?></label>
                            <input type="text" name="invites"
                                   value="<?= (int) ($user['invites'] ?? 0) ?>">
                            <br>

                            <label><?= e(__('Class')) ?></label>
                            <select name="class">
                                <?php $maxClass = (int) ($currentUser->class ?? 0); ?>

                                <?php for ($i = 1; $i < $maxClass; ++$i) : ?>
                                    <option value="<?= $i ?>"
                                        <?= (int) ($user['class'] ?? 0) === $i ? 'selected' : '' ?>>
                                        <?= e(get_user_class_name($i)) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <br>

                            <label><?= e(__('Donated')) ?></label>
                            <input type="text" name="donated"
                                   value="<?= e((string) ($user['donated'] ?? '')) ?>">
                            <br>

                            <label><?= e(__('Bonus')) ?></label>
                            <input type="text" name="bonus"
                                   value="<?= e((string) ($user['seedbonus'] ?? '')) ?>">
                            <br>
                        </div>
                        <!-- === /Admin left === -->

                        <!-- === Admin centre: flags === -->
                        <div>
                            <p><strong><?= e(__('VIP')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="vip" value="yes"
                                    <?= ($user['vip'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                <?= e(__('Yes')) ?>
                            </label>

                            <label>
                                <input type="radio" name="vip" value="no"
                                    <?= ($user['vip'] ?? '') !== 'yes' ? 'checked' : '' ?>>
                                <?= e(__('No')) ?>
                            </label>

                            <br>

                            <label><?= e(__('VIP Until')) ?></label>
                            <input type="date" name="vipuntil"
                                   value="<?= e(substr((string) ($user['vipuntil'] ?? ''), 0, 10)) ?>">

                            <br>

                            <p><strong><?= e(__('Account Status')) ?>:</strong></p>
                            <label>
                                <input type="radio" name="enabled" value="yes"
                                    <?= $enabled ? 'checked' : '' ?>>
                                <?= e(__('Enabled')) ?>
                            </label>

                            <label>
                                <input type="radio" name="enabled" value="no"
                                    <?= !$enabled ? 'checked' : '' ?>>
                                <?= e(__('Disabled')) ?>
                            </label>
                            <br>

                            <p><strong><?= e(__('Warned')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="warned" value="yes"
                                    <?= $warned ? 'checked' : '' ?>>
                                <?= e(__('Yes')) ?>
                            </label>

                            <label>
                                <input type="radio" name="warned" value="no"
                                    <?= !$warned ? 'checked' : '' ?>>
                                <?= e(__('No')) ?>
                            </label>

                            (<a href="<?= e(url('warning/view/' . $id)) ?>">
                                <?= e(__('View')) ?>
                            </a>)
                            <br>

                            <p><strong><?= e(__('Forum Ban')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="forumbanned" value="yes"
                                    <?= $forumBanned ? 'checked' : '' ?>>
                                <?= e(__('Yes')) ?>
                            </label>

                            <label>
                                <input type="radio" name="forumbanned" value="no"
                                    <?= !$forumBanned ? 'checked' : '' ?>>
                                <?= e(__('No')) ?>
                            </label>
                            <br>

                            <p><strong><?= e(__('Download Banned')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="downloadbanned" value="yes"
                                    <?= $downloadBanned ? 'checked' : '' ?>>
                                <?= e(__('Yes')) ?>
                            </label>

                            <label>
                                <input type="radio" name="downloadbanned" value="no"
                                    <?= !$downloadBanned ? 'checked' : '' ?>>
                                <?= e(__('No')) ?>
                            </label>
                            <br>

                            <p><strong><?= e(__('Shoutbox Banned')) ?>:</strong></p>

                            <label>
                                <input type="radio" name="shoutboxpos" value="yes"
                                    <?= $shoutboxPos ? 'checked' : '' ?>>
                                <?= e(__('Yes')) ?>
                            </label>

                            <label>
                                <input type="radio" name="shoutboxpos" value="no"
                                    <?= !$shoutboxPos ? 'checked' : '' ?>>
                                <?= e(__('No')) ?>
                            </label>
                            <br>
                        </div>
                        <!-- === /Admin centre === -->

                        <!-- === Admin right: mod comment & security === -->
                        <div>
                            <label><?= e(__('Mod Comment')) ?></label>
                            <textarea name="modcomment" rows="10"><?= $modComment ?></textarea>
                            <br>

                            <label><?= e(__('Password')) ?></label>
                            <input type="password" name="password" value="">

                            <label>
                                <input type="checkbox" name="chgpasswd" value="yes">
                                <?= e(__('Reset Password')) ?>
                            </label>
                            <br>

                            <p>
                                <?= e(__('Passkey')) ?>:
                                <?= e($user['passkey'] ?? '') ?>
                            </p>

                            <label>
                                <input type="checkbox" name="resetpasskey" value="yes">
                                <?= e(__('Reset Passkey')) ?>
                            </label>

                            <em>(<?= e(__('Reset Passkey Msg')) ?>)</em>
                        </div>
                        <!-- === /Admin right === -->

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('adminModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>

                    <button type="submit" class="ttbtn">
                        <?= e(__('Save')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php endif; ?>
<!-- === /ADMIN EDIT MODAL === -->

<!-- ==============================================================
     CHANGE PASSWORD / EMAIL MODALS
=============================================================== -->
<?php if (
    (int) $currentUser->id === $id
    || (int) ($currentUser->class ?? 0) > (int) (CONFIG['_UPLOADER'] ?? 0)
) : ?>

    <!-- === Change password modal === -->
    <form method="post" action="<?= e(url('profilechange/changepassword/' . $id)) ?>">
        <?= csrf_field() ?>

        <div class="modal" id="changepassModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">

                        <label><?= e(__('New Password')) ?></label>
                        <input type="password" class="fullwidth" name="chpassword"
                               minlength="3" maxlength="25" required>

                        <label><?= e(__('Repeat')) ?></label>
                        <input type="password" class="fullwidth" name="passagain"
                               minlength="3" maxlength="25" required>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('changepassModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>

                        <button type="submit" class="ttbtn">
                            <?= e(__('Submit')) ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Change password modal === -->

    <!-- === Change email modal === -->
    <form method="post" action="<?= e(url('profilechange/changeemail/' . $id)) ?>">
        <?= csrf_field() ?>

        <div class="modal" id="changeemailModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">

                        <p class="text-center"><?= e(__('Reset Email')) ?></p>

                        <label><?= e(__('Email')) ?></label>
                        <input type="email" class="fullwidth" name="email"
                               minlength="3" maxlength="100" required>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('changeemailModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>

                        <button type="submit" class="ttbtn">
                            <?= e(__('Submit')) ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Change email modal === -->

<?php endif; ?>

<?php
block_end();
theme_footer();