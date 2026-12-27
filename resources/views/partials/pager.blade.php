<?php
if (!$total) return;
    $params = array_intersect_key(request()->query(), array_flip(['q', 'status', 'from', 'to', 'account', 'type']));
    echo '<div class="pager"><span>' . (($current - 1) * $perPage + 1) . '–' . min($current * $perPage, $total) . ' dari ' . number($total) . '</span><div>';
    if ($current > 1) echo btn('Sebelumnya', screenUrl($page, $params + ['p' => $current - 1]), 'small');
    if ($current < $pages) echo btn('Berikutnya', screenUrl($page, $params + ['p' => $current + 1]), 'small');
    echo '</div></div>';
?>
