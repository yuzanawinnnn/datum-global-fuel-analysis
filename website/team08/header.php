<?php
$currentPage = basename($_SERVER['PHP_SELF']);

/*
 * Author: Issa Batoul 2271098
 */

if ($currentPage === 'record_form.php') {
    $currentPage = 'manage_data.php';
}

$navigation = [
    'index.php' => ['Overview', '▦'],
    'aggregation.php' => ['Seasonal Analysis', '▥'],
    'olap.php' => ['Global Breakdown', '◎'],
    'ranking.php' => ['Country Rankings', '★'],
    'windowing.php' => ['Price Trends', '↗'],
    'manage_data.php' => ['Manage Data', '▤']
];
?>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-logo">D</div>
        <div>
            <h2>DATUM</h2>
            <span>Fuel Price Analytics</span>
        </div>
    </div>

    <div class="nav-label">WORKSPACE</div>

    <nav>
        <?php foreach ($navigation as $file => $item): ?>
            <a href="<?= $file ?>"
               class="nav-link <?= $currentPage === $file ? 'active' : '' ?>">
                <span class="nav-icon"><?= $item[1] ?></span>
                <?= $item[0] ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <strong>Group 08 · DATUM</strong>
        <p>Big Data Application</p>
        <p>Fall 2026</p>
    </div>
</aside>
