<?php
require_once 'config.php';
/*
 * Author: Issa Batoul 2271098
 */


function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Determine whether adding or editing
$priceId = (int)($_GET['id'] ?? 0);
$isEdit = $priceId > 0;

$record = [
    'country_id' => '',
    'fuel_type_id' => '',
    'recorded_date' => '',
    'price_usd_liter' => ''
];

// Load existing record for editing
if ($isEdit) {
    $stmt = $pdo->prepare(
        "SELECT fp.*, tp.recorded_date
         FROM fuel_prices fp
         JOIN time_periods tp
             ON fp.period_id = tp.period_id
         WHERE fp.price_id = ?"
    );

    $stmt->execute([$priceId]);
    $record = $stmt->fetch();

    if (!$record) {
        $_SESSION['error'] = 'Record not found.';
        header('Location: manage_data.php');
        exit;
    }
}

// Load dropdown options
$countries = $pdo->query(
    "SELECT country_id, country_name
     FROM countries
     ORDER BY country_name"
)->fetchAll();

$fuelTypes = $pdo->query(
    "SELECT fuel_type_id, fuel_type_name
     FROM fuel_types
     ORDER BY fuel_type_name"
)->fetchAll();

$pageTitle = $isEdit ? 'Edit Fuel Price Record'
                     : 'Add Fuel Price Record';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>DATUM | <?= h($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'header.php'; ?>

<main class="main-content">

    <div class="topbar">
        <span>Analytics / Manage Data /
            <?= $isEdit ? 'Edit Record' : 'Add Record' ?>
        </span>
        <span class="status">● Database Connected</span>
    </div>

    <section class="page-heading">
        <div class="eyebrow">DATA MANAGEMENT</div>
        <h1><?= h($pageTitle) ?></h1>
        <p>
            <?= $isEdit
                ? 'Update the selected fuel price observation.'
                : 'Create a new fuel price observation.' ?>
        </p>
    </section>

    <section class="panel record-panel">

        <h3 class="panel-title">Record Information</h3>

        <form method="POST" action="data_actions.php">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action"
                   value="<?= $isEdit ? 'edit' : 'add' ?>">

            <?php if ($isEdit): ?>
                <input type="hidden" name="price_id"
                       value="<?= $priceId ?>">
            <?php endif; ?>

            <div class="record-form-grid">

                <div class="form-group">
                    <label for="country_id">Country</label>

                    <select name="country_id"
                            id="country_id" required>

                        <option value="">Select a country</option>

                        <?php foreach ($countries as $c): ?>
                            <option
                                value="<?= $c['country_id'] ?>"
                                <?= $record['country_id'] == $c['country_id']
                                    ? 'selected' : '' ?>>
                                <?= h($c['country_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="fuel_type_id">Fuel Type</label>

                    <select name="fuel_type_id"
                            id="fuel_type_id" required>

                        <option value="">Select a fuel type</option>

                        <?php foreach ($fuelTypes as $f): ?>
                            <option
                                value="<?= $f['fuel_type_id'] ?>"
                                <?= $record['fuel_type_id'] == $f['fuel_type_id']
                                    ? 'selected' : '' ?>>
                                <?= h($f['fuel_type_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="recorded_date">Recording Date</label>

                    <input type="date"
                           name="recorded_date"
                           id="recorded_date"
                           value="<?= h($record['recorded_date']) ?>"
                           required>

                    <small class="field-help">
                        Year, month, quarter and season are
                        determined automatically for new dates.
                    </small>
                </div>

                <div class="form-group">
                    <label for="price_usd_liter">
                        Fuel Price (USD/Liter)
                    </label>

                    <input type="number"
                           name="price_usd_liter"
                           id="price_usd_liter"
                           min="0.001"
                           max="99999.999"
                           step="0.001"
                           placeholder="e.g. 1.250"
                           value="<?= h($record['price_usd_liter']) ?>"
                           required>

                    <small class="field-help">
                        Enter the price in US dollars per liter.
                    </small>
                </div>

            </div>

            <div class="form-notice">
                Each country, fuel type and recording date
                combination must be unique.
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">
                    <?= $isEdit ? 'Save Changes' : 'Add Record' ?>
                </button>

                <a href="manage_data.php" class="btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </section>

    <footer class="main-footer">
        DATUM · Group 08 · Big Data Application 2026
    </footer>

</main>

</body>
</html>
