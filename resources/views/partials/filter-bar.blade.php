<?php
echo '<form class="filter-bar" action="' . e(screenUrl($page)) . '" method="get">';
    echo '<div class="search-box">' . icon('search', 17) . '<input type="search" name="q" aria-label="' . e($placeholder) . '" placeholder="' . e($placeholder) . '" value="' . e(queryText('q')) . '"></div>';
    if ($statuses) selectField('Status', 'status', ['' => 'Semua status'] + $statuses, queryText('status'), false);
    echo '<button class="btn" type="submit">' . icon('filter', 16) . 'Terapkan</button></form>';
?>
