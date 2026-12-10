<?php
declare(strict_types=1);

function kv(array $pairs): string
{
    $h = '<dl class="kv">';
    foreach ($pairs as $k => $v) {
        $h .= '<dt>' . e($k) . '</dt><dd>' . ($v instanceof RawHtml ? $v->html : (($v === null || $v === '') ? '—' : e($v))) . '</dd>';
    }
    return $h . '</dl>';
}

final class RawHtml
{
    public function __construct(public string $html) {}
}

function raw(string $html): RawHtml
{
    return new RawHtml($html);
}

function badge_html(?string $v): string
{
    static $tone = ['active' => 'green', 'received' => 'green', 'eligible' => 'green', 'completed' => 'green', 'resolved' => 'green', 'planning' => 'blue', 'reported' => 'blue', 'draft' => 'gray', 'pending' => 'amber',
        'on_hold' => 'amber', 'paused' => 'amber', 'responding' => 'amber', 'medium' => 'amber', 'stabilized' => 'teal', 'inactive' => 'gray', 'closed' => 'gray', 'low' => 'gray', 'cancelled' => 'red',
        'high' => 'red', 'critical' => 'red', 'graduated' => 'teal', 'on_leave' => 'amber', 'cash' => 'blue', 'in_kind' => 'violet'];
    return '<span class="badge-s bs-' . ($tone[$v ?? ''] ?? 'gray') . '">' . e(label($v)) . '</span>';
}

function progress_html(int $pct): string
{
    $pct = max(0, min(100, $pct));
    return '<div class="prog"><div class="bar"><i data-w="' . $pct . '"></i></div><span>' . $pct . '%</span></div>';
}

/** Loads one row of an entity honouring row scope and sensitive-field masking; 404 page when missing. */
function load_row_or_404(string $entity, int $id): array
{
    $ent = crud_entity($entity);
    $row = $id > 0 ? crud_row($ent, $id) : null;
    if (!$row) {
        http_response_code(404);
        render_error_page(404, 'Not found', 'This record does not exist or you do not have access to it.');
    }
    return crud_mask_rows($ent, [$row])[0];
}

function stat_mini(string $label, string $value, string $tone = 'blue', string $icon = 'graph-up'): string
{
    return '<div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-ico tone-' . $tone . '"><i class="bi bi-' . $icon . '"></i></div><div><div class="stat-label">' . e($label) . '</div><div class="stat-value" style="font-size:1.2rem">' . $value . '</div></div></div></div>';
}
