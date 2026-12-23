<?php
declare(strict_types=1);

/** View helpers used only by admin templates. */

/** UTC DATETIME → value for <input type="datetime-local"> in display timezone. */
function a_dtlocal(?string $utc): string
{
    if (!$utc) {
        return '';
    }
    $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $d->setTimezone(new DateTimeZone((string) env('DISPLAY_TZ', 'Asia/Kolkata')))->format('Y-m-d\TH:i');
}

function a_status(string $status): string
{
    $map = [
        'published' => 'green', 'active' => 'green', 'success' => 'green', 'subscribed' => 'green', 'sent' => 'green', 'paid' => 'green', 'valid' => 'green', 'merged' => 'green', 'actioned' => 'green', 'replied' => 'green',
        'draft' => 'grey', 'archived' => 'grey', 'dismissed' => 'grey', 'unsubscribed' => 'grey', 'cancelled' => 'grey', 'read' => 'grey', 'reviewed' => 'grey',
        'review' => 'orange', 'pending' => 'orange', 'pending_payment' => 'orange', 'unconfirmed' => 'orange', 'queued' => 'orange', 'sending' => 'orange', 'partial' => 'orange', 'running' => 'orange', 'new' => 'orange', 'created' => 'orange', 'manual' => 'blue',
        'scheduled' => 'blue', 'paused' => 'blue', 'contacted' => 'blue', 'completed' => 'green', 'none' => 'grey', 'expired' => 'red', 'closed' => 'red', 'failed' => 'red', 'invalid' => 'red', 'spam' => 'red', 'bounced' => 'red', 'skipped' => 'grey', 'error' => 'red', 'warning' => 'orange', 'info' => 'blue', 'debug' => 'grey',
    ];
    return '<span class="st st--' . ($map[$status] ?? 'grey') . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function a_input(string $name, string $label, mixed $value = '', array $o = []): string
{
    $id = 'f-' . preg_replace('/[^a-z0-9]/i', '-', $name);
    $type = $o['type'] ?? 'text';
    $attrs = '';
    foreach (['placeholder', 'maxlength', 'min', 'max', 'step', 'pattern', 'autocomplete'] as $a) {
        if (isset($o[$a])) {
            $attrs .= ' ' . $a . '="' . e((string) $o[$a]) . '"';
        }
    }
    if (!empty($o['required'])) {
        $attrs .= ' required';
    }
    if (!empty($o['readonly'])) {
        $attrs .= ' readonly';
    }
    $hint = isset($o['hint']) ? '<small class="hint">' . $o['hint'] . '</small>' : '';
    if ($type === 'textarea') {
        $field = '<textarea class="in" id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 4) . '"' . $attrs . '>' . e((string) $value) . '</textarea>';
    } elseif ($type === 'select') {
        $field = '<select class="in" id="' . $id . '" name="' . e($name) . '"' . $attrs . '>';
        foreach ($o['options'] as $k => $l) {
            $field .= '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e((string) $l) . '</option>';
        }
        $field .= '</select>';
    } elseif ($type === 'checkbox') {
        return '<label class="chk"><input type="hidden" name="' . e($name) . '" value="0"><input type="checkbox" name="' . e($name) . '" value="1"' . ($value ? ' checked' : '') . '> <span>' . e($label) . '</span></label>' . $hint;
    } else {
        $field = '<input class="in" type="' . e($type) . '" id="' . $id . '" name="' . e($name) . '" value="' . e((string) $value) . '"' . $attrs . '>';
    }
    return '<div class="fld' . (isset($o['class']) ? ' ' . e($o['class']) : '') . '"><label for="' . $id . '">' . e($label) . (!empty($o['required']) ? ' <b class="req">*</b>' : '') . '</label>' . $field . $hint . '</div>';
}

/** Rich text editor (contenteditable + sanitised server-side). */
function a_editor(string $name, string $label, ?string $html, string $hint = ''): string
{
    return '<div class="fld"><label>' . e($label) . '</label><div class="editor" data-editor>'
        . '<div class="editor__bar" role="toolbar">'
        . '<button type="button" data-cmd="formatBlock" data-val="h2" title="Heading">H2</button><button type="button" data-cmd="formatBlock" data-val="h3" title="Subheading">H3</button>'
        . '<button type="button" data-cmd="formatBlock" data-val="p" title="Paragraph">¶</button><button type="button" data-cmd="bold" title="Bold"><b>B</b></button><button type="button" data-cmd="italic" title="Italic"><i>I</i></button>'
        . '<button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button><button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>'
        . '<button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote">❝</button><button type="button" data-cmd="createLink" title="Link">Link</button><button type="button" data-cmd="unlink" title="Remove link">Unlink</button>'
        . '<button type="button" data-cmd="image" title="Insert image from media library">Image</button><button type="button" data-cmd="removeFormat" title="Clear formatting">Clear</button><button type="button" data-cmd="source" title="Edit HTML">&lt;/&gt;</button>'
        . '</div><div class="editor__area prose-admin" contenteditable="true">' . ($html ?? '') . '</div>'
        . '<textarea class="editor__src" name="' . e($name) . '" hidden>' . e((string) $html) . '</textarea></div>'
        . ($hint ? '<small class="hint">' . $hint . '</small>' : '') . '</div>';
}

function a_sort_link(string $col, string $label): string
{
    $cur = $_GET['sort'] ?? '';
    $dir = ($cur === $col && ($_GET['dir'] ?? '') !== 'desc') ? 'desc' : 'asc';
    $q = array_merge($_GET, ['sort' => $col, 'dir' => $dir]);
    unset($q['page']);
    return '<a href="?' . e(http_build_query($q)) . '">' . e($label) . ($cur === $col ? (($_GET['dir'] ?? '') === 'desc' ? ' ↓' : ' ↑') : '') . '</a>';
}

function a_pager(App\Core\Paginator $pg): string
{
    if ($pg->pages <= 1) {
        return '';
    }
    $h = '<nav class="pager">';
    foreach ($pg->window() as $p) {
        $h .= $p === '…' ? '<span>…</span>' : ($p === $pg->page ? '<b>' . $p . '</b>' : '<a href="' . e($pg->url((int) $p)) . '">' . $p . '</a>');
    }
    return $h . '<span class="muted">' . number_format($pg->total) . ' total</span></nav>';
}
