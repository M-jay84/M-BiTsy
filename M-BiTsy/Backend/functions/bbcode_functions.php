<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * BBCode helpers.
 *
 * Main entry points:
 *   textbbcode($form, $name, $content = '', $id = '')  – full editor toolbar + textarea
 *   shoutbbcode($form, $name, $content = '', $id = '') – compact shoutbox toolbar + input
 *   format_comment($text)                              – safe BBCode → HTML for display
 *
 * Parameters:
 *   $form = HTML form name attribute   e.g. name="replyForm"
 *   $name = field name (server-side)   e.g. name="body"
 *   $id   = unique HTML id (defaults to $name if empty)
 *
 * Example (unique id for modals):
 *   <form name="postForm" method="post">
 *     <?php textbbcode('postForm', 'body', '', 'reply_body'); ?>
 *   </form>
 */

// =============================================================================
// 1. Emoji map
// =============================================================================

/**
 * Emoji short-codes used by the picker panels.
 *
 * Key   = character inserted into the field
 * Value = title / tooltip
 *
 * @var array<string, string>
 */
$emoji = [
    '😊' => 'smile',
    '😞' => 'sad',
    '😉' => 'wink',
    '🤩' => 'grinstar',
    '😐' => 'plain',
    '😕' => 'confused',
    '🤓' => 'glasses',
    '😬' => 'eek',
    '😎' => 'cool',
    '😢' => 'crying',
    '😘' => 'kiss',
    '😇' => 'angel',
    '😈' => 'devilish',
    '🤣' => 'roflmao',
    '😴' => 'sleep',
    '🥰' => 'love',
    '💩' => 'poop',
    '😲' => 'shocked',
    '😡' => 'mad',
    '🙄' => 'rolleyes',
    '🤢' => 'sick',
    '😂' => 'crylaugh',
    '🔥' => 'fire',
    '🦄' => 'unicorn',
    '😺' => 'cat',
    '😀' => 'grin',
    '👍' => 'thumbsup',
    '👎' => 'thumbsdown',
    '👌' => 'ok',
    '🙈' => 'monkey',
    '🆘' => 'help',
    '⚠'  => 'warn',
    '💣' => 'bomb',
    '💡' => 'idea',
];

// =============================================================================
// 2. Shared JavaScript (printed once per page)
// =============================================================================

/**
 * Print BBCode JS once per page.
 *
 * Field lookup order: id → form[name].elements[field] → [name="field"]
 */
function bbcode_js_once(): void
{
    static $done = false;

    // Already printed this request.
    if ($done) {
        return;
    }

    $done = true;
    ?>
    <script>
    /**
     * Resolve the target field.
     * @param {string} fieldName  – usually the unique id
     * @param {string} formName
     * @returns {HTMLElement|null}
     */
    function bbGetField(fieldName, formName) {
        // Prefer explicit id (unique per instance).
        let el = document.getElementById(fieldName);
        if (el) {
            return el;
        }

        // Then form.elements by name.
        if (formName && document.forms[formName] && document.forms[formName].elements[fieldName]) {
            return document.forms[formName].elements[fieldName];
        }

        // Last resort: first matching name attribute.
        el = document.querySelector('[name="' + fieldName.replace(/"/g, '\\"') + '"]');
        return el || null;
    }

    /** Insert open + selection + close around the current selection. */
    function bbInsert(fieldName, open, close, formName) {
        const el = bbGetField(fieldName, formName || '');
        if (!el) {
            return;
        }

        el.focus();
        const start = el.selectionStart ?? el.value.length;
        const end   = el.selectionEnd ?? el.value.length;
        const selected = el.value.substring(start, end);

        el.value = el.value.substring(0, start) + open + selected + close + el.value.substring(end);

        // Place caret after the inserted tags (or inside if nothing was selected).
        const pos = selected.length === 0
            ? start + open.length
            : start + open.length + selected.length + close.length;

        if (typeof el.selectionStart !== 'undefined') {
            el.selectionStart = el.selectionEnd = pos;
        }
    }

    /** Insert emoji/code at the caret. */
    function bbSmile(fieldName, code, formName) {
        const el = bbGetField(fieldName, formName || '');
        if (!el) {
            return;
        }

        el.focus();
        const start = el.selectionStart ?? el.value.length;
        const end   = el.selectionEnd ?? el.value.length;

        el.value = el.value.substring(0, start) + ' ' + code + ' ' + el.value.substring(end);

        if (typeof el.selectionStart !== 'undefined') {
            el.selectionStart = el.selectionEnd = start + code.length + 2;
        }
    }

    /** Legacy alias: SmileIT(smile, form, fieldName) */
    function SmileIT(smile, form, text) {
        bbSmile(text, smile, form);
    }
    </script>
    <?php
}

// =============================================================================
// 3. BBCode → HTML (display)
// =============================================================================

/**
 * Convert stored BBCode text into safe HTML for display.
 *
 * Raw HTML is escaped first; only allowed BBCode tags are re-introduced.
 */
function format_comment(string $text): string
{
    // Escape everything first — only our tags come back.
    $s = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Auto-link plain URLs that are not already inside a tag.
    $s = preg_replace(
        '~(^|[^=\]\'"a-zA-Z0-9])((https?|ftp)://[^\s<>\[\]]+)~i',
        '$1<a href="$2" rel="nofollow noopener" target="_blank">$2</a>',
        $s
    ) ?? $s;

    // Simple paired / single tags.
    $replacements = [
        '~\[b\](.*?)\[/b\]~is'           => '<strong>$1</strong>',
        '~\[i\](.*?)\[/i\]~is'           => '<em>$1</em>',
        '~\[u\](.*?)\[/u\]~is'           => '<span style="text-decoration:underline">$1</span>',
        '~\[s\](.*?)\[/s\]~is'           => '<span style="text-decoration:line-through">$1</span>',
        '~\[center\](.*?)\[/center\]~is' => '<div style="text-align:center">$1</div>',
        '~\[\*\]~'                       => '<li>',
        '~\[list\](.*?)\[/list\]~is'     => '<ul style="margin-left:20px">$1</ul>',
        '~\[hr\]~i'                      => '<hr>',
        '~\[code\](.*?)\[/code\]~is'     => '<pre class="bb-code"><code>$1</code></pre>',
        '~\[df\](.*?)\[/df\]~is'         => '<div class="marquee">$1</div>',
    ];

    foreach ($replacements as $pattern => $replace) {
        $s = preg_replace($pattern, $replace, $s) ?? $s;
    }

    // Alignment.
    $s = preg_replace(
        '~\[align=(left|center|right)\](.*?)\[/align\]~is',
        '<div style="text-align:$1">$2</div>',
        $s
    ) ?? $s;

    // Named colours (red, blue, …).
    $s = preg_replace(
        '~\[color=([a-zA-Z]+)\](.*?)\[/color\]~is',
        '<span style="color:$1">$2</span>',
        $s
    ) ?? $s;

    // Hex colours (#fff / #ffffff).
    $s = preg_replace(
        '~\[color=#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})\](.*?)\[/color\]~is',
        '<span style="color:#$1">$2</span>',
        $s
    ) ?? $s;

    // Font size 1–7.
    $s = preg_replace(
        '~\[size=([1-7])\](.*?)\[/size\]~is',
        '<span style="font-size:$1em">$2</span>',
        $s
    ) ?? $s;

    // Font family (letters, numbers, spaces only).
    $s = preg_replace(
        '~\[font=([a-zA-Z][a-zA-Z0-9 ]{0,40})\](.*?)\[/font\]~is',
        '<span style="font-family:$1">$2</span>',
        $s
    ) ?? $s;

    // [url]https://…[/url]
    $s = preg_replace(
        '~\[url\]((?:https?|ftp)://[^\s<>\[\]]+)\[/url\]~i',
        '<a href="$1" rel="nofollow noopener" target="_blank">$1</a>',
        $s
    ) ?? $s;

    // [url=https://…]label[/url]
    $s = preg_replace(
        '~\[url=((?:https?|ftp)://[^\s<>\[\]]+)\](.*?)\[/url\]~i',
        '<a href="$1" rel="nofollow noopener" target="_blank">$2</a>',
        $s
    ) ?? $s;

    // [img]https://….(gif|jpg|png|webp|bmp)[/img]
    $s = preg_replace(
        '~\[img\]((?:https?)://[^\s<>\[\]]+\.(?:gif|jpe?g|png|webp|bmp))\[/img\]~i',
        '<img src="$1" class="scaleA" alt="" loading="lazy">',
        $s
    ) ?? $s;

    // Nested [quote] … [/quote] (outermost first; hard limit to avoid infinite loops).
    $guard = 0;
    while ($guard < 20 && preg_match('~\[quote\](.*?)\[/quote\]~is', $s)) {
        $s = preg_replace(
            '~\[quote\](.*?)\[/quote\]~is',
            '<blockquote class="bb-quote"><strong>Quote:</strong><div>$1</div></blockquote>',
            $s
        ) ?? $s;
        $guard++;
    }

    // Nested [quote=Name] … [/quote]
    $guard = 0;
    while ($guard < 20 && preg_match('~\[quote=(.+?)\](.*?)\[/quote\]~is', $s)) {
        $s = preg_replace(
            '~\[quote=(.+?)\](.*?)\[/quote\]~is',
            '<blockquote class="bb-quote"><strong>$1:</strong><div>$2</div></blockquote>',
            $s
        ) ?? $s;
        $guard++;
    }

    // Preserve line breaks and double spaces.
    $s = nl2br($s);
    $s = str_replace('  ', ' &nbsp;', $s);

    return $s;
}

// =============================================================================
// 4. Full editor toolbar + textarea
// =============================================================================

/**
 * Full BBCode toolbar + textarea.
 *
 * @param string $form    HTML form name attribute
 * @param string $name    Field name (what the server receives)
 * @param string $content Existing text
 * @param string $id      Optional unique HTML id (defaults to $name)
 */
function textbbcode(string $form, string $name, string $content = '', string $id = ''): void
{
    bbcode_js_once();

    $fieldName = e($name);
    $fieldId   = e($id !== '' ? $id : $name);
    $formAttr  = e($form);
    $emojiList = $GLOBALS['emoji'] ?? [];
    ?>
    <div class="bbcode-wrap border-box">
        <div class="bbcode-toolbar">
            <i class="bb-btn fa fa-bold" title="<?= e(__('Bold')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[b]','[/b]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-italic" title="<?= e(__('Italic')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[i]','[/i]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-underline" title="<?= e(__('Underline')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[u]','[/u]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-strikethrough" title="<?= e(__('Strike')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[s]','[/s]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-list" title="<?= e(__('List')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[list]','[/list]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-quote-right" title="<?= e(__('Quote')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[quote]','[/quote]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-code" title="<?= e(__('Code')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[code]','[/code]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-link" title="<?= e(__('URL')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[url]','[/url]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-picture-o" title="<?= e(__('Image')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[img]','[/img]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-align-left" title="<?= e(__('Left')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[align=left]','[/align]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-align-center" title="<?= e(__('Center')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[align=center]','[/align]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-align-right" title="<?= e(__('Right')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[align=right]','[/align]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-bolt" title="<?= e(__('Scroll')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[df]','[/df]','<?= $formAttr ?>')"></i>

            <a href="https://imgur.com/upload" target="_blank" rel="noopener">
                <img class="bb-btn"
                     src="<?= e(url('storage/theme/default/images/misc/bbcode_imgur.webp')) ?>"
                     alt="Imgur" title="<?= e(__('Upload Image')) ?>">
            </a>
            <a href="https://www.youtube.com" target="_blank" rel="noopener">
                <img class="bb-btn"
                     src="<?= e(url('storage/theme/default/images/misc/bbcode_youtube.webp')) ?>"
                     alt="YouTube" title="<?= e(__('YouTube')) ?>">
            </a>
            <a href="#"
               onclick="document.getElementById('emoji_<?= $fieldId ?>').classList.toggle('open'); return false;">
                <img class="bb-btn"
                     src="<?= e(url('storage/theme/default/images/misc/grin.webp')) ?>"
                     alt="Emoji" title="<?= e(__('Emoji')) ?>">
            </a>

            <select class="bb-select"
                    onchange="if(this.value){bbInsert('<?= $fieldId ?>','[color='+this.value+']','[/color]','<?= $formAttr ?>'); this.selectedIndex=0;}">
                <option value=""><?= e(__('Colour')) ?></option>
                <?php
                $colours = [
                    '#000000' => __('Black'),
                    '#FF0000' => __('Red'),
                    '#00BCFF' => __('Light Blue'),
                    '#30CC30' => __('Green'),
                    '#FFA800' => __('Orange'),
                    '#FFD800' => __('Yellow'),
                    '#FFFFFF' => __('White'),
                    '#C0C0C0' => __('Grey'),
                    '#0000FF' => __('Blue'),
                ];
                foreach ($colours as $hex => $label) {
                    echo '<option value="' . e($hex) . '" style="background:' . e($hex) . '">'
                       . e($label) . '</option>';
                }
                ?>
            </select>

            <select class="bb-select"
                    onchange="if(this.value){bbInsert('<?= $fieldId ?>','[size='+this.value+']','[/size]','<?= $formAttr ?>'); this.selectedIndex=0;}">
                <option value=""><?= e(__('Size')) ?></option>
                <?php for ($i = 1; $i <= 7; $i++) : ?>
                    <option value="<?= $i ?>"><?= $i ?>x</option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="collapse emoji-panel" id="emoji_<?= $fieldId ?>">
            <div class="p-2 text-center">
                <?php foreach ($emojiList as $code => $title) : ?>
                    <a href="#" title="<?= e($title) ?>"
                       onclick="bbSmile('<?= $fieldId ?>','<?= e($code) ?>','<?= $formAttr ?>'); return false;"><?= $code ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <textarea class="form-control" id="<?= $fieldId ?>" name="<?= $fieldName ?>" rows="12"><?= e($content) ?></textarea>
    </div>
    <?php
}

// =============================================================================
// 5. Compact shoutbox toolbar + input
// =============================================================================

/**
 * Compact shoutbox BBCode toolbar + text input.
 *
 * @param string $form    HTML form name attribute
 * @param string $name    Field name (what the server receives)
 * @param string $content Existing text
 * @param string $id      Optional unique HTML id (defaults to $name)
 */
function shoutbbcode(string $form, string $name, string $content = '', string $id = ''): void
{
    bbcode_js_once();

    $fieldName = e($name);
    $fieldId   = e($id !== '' ? $id : $name);
    $formAttr  = e($form);
    $emojiList = $GLOBALS['emoji'] ?? [];
    ?>
    <div class="shout-bbcode">
        <div class="bbcode-toolbar">
            <i class="bb-btn fa fa-bold" title="<?= e(__('Bold')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[b]','[/b]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-italic" title="<?= e(__('Italic')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[i]','[/i]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-underline" title="<?= e(__('Underline')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[u]','[/u]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-strikethrough" title="<?= e(__('Strike')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[s]','[/s]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-link" title="<?= e(__('URL')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[url]','[/url]','<?= $formAttr ?>')"></i>
            <i class="bb-btn fa fa-picture-o" title="<?= e(__('Image')) ?>"
               onclick="bbInsert('<?= $fieldId ?>','[img]','[/img]','<?= $formAttr ?>')"></i>
            <a href="#"
               onclick="document.getElementById('emoji_<?= $fieldId ?>').classList.toggle('open'); return false;">
                <img class="bb-btn"
                     src="<?= e(url('storage/theme/default/images/misc/grin.webp')) ?>"
                     alt="Emoji" title="<?= e(__('Emoji')) ?>">
            </a>
            <a href="<?= e(url('shoutbox/history')) ?>">
                <small><b><?= e(__('History')) ?></b></small>
            </a>

            <select class="bb-select"
                    onchange="if(this.value){bbInsert('<?= $fieldId ?>','[color='+this.value+']','[/color]','<?= $formAttr ?>'); this.selectedIndex=0;}">
                <option value=""><?= e(__('Colour')) ?></option>
                <option value="#FF0000" style="background:#FF0000"><?= e(__('Red')) ?></option>
                <option value="#00BCFF" style="background:#00BCFF"><?= e(__('Blue')) ?></option>
                <option value="#30CC30" style="background:#30CC30"><?= e(__('Green')) ?></option>
                <option value="#000000" style="background:#000000"><?= e(__('Black')) ?></option>
                <option value="#FFA800" style="background:#FFA800"><?= e(__('Orange')) ?></option>
                <option value="#FFD800" style="background:#FFD800"><?= e(__('Yellow')) ?></option>
            </select>
        </div>

        <div class="collapse emoji-panel" id="emoji_<?= $fieldId ?>">
            <div class="p-2 text-center">
                <?php foreach ($emojiList as $code => $title) : ?>
                    <a href="#" title="<?= e($title) ?>"
                       onclick="bbSmile('<?= $fieldId ?>','<?= e($code) ?>','<?= $formAttr ?>'); return false;"><?= $code ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="shout-input-row border-box">
            <input id="<?= $fieldId ?>" class="form-control" type="text"
                   name="<?= $fieldName ?>" value="<?= e($content) ?>">
            <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
        </div>
    </div>
    <?php
}