<?php
/*
 * Author: Madina
 */

require_once __DIR__.'/config.php';
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function input($key,$default='') { return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : $default; }
function options($items,$selected) { foreach($items as $id=>$label) { echo '<option value="'.h($id).'"'.((string)$id===(string)$selected?' selected':'').'>'.h($label).'</option>'; } }
function fmt($v) { return $v===null?'—':number_format((float)$v,3); }
$fuels=$pdo->query("SELECT fuel_type_id,fuel_type_name FROM fuel_types ORDER BY fuel_type_id")->fetchAll(PDO::FETCH_KEY_PAIR);
$years=$pdo->query("SELECT DISTINCT year FROM time_periods ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);
$fuel=(int)input('fuel',(string)(array_key_first($fuels)??0));
if(!isset($fuels[$fuel])) $fuel=array_key_first($fuels)??0;
$year=(int)input('year','0');
if(!in_array($year,$years)) $year=0;

// Monthly trends: calculate windows before restricting the displayed year.
$_SESSION['last_page']='Price Trends';
$countries=$pdo->query("SELECT country_id,country_name FROM countries ORDER BY country_name")->fetchAll(PDO::FETCH_KEY_PAIR);
$country=(int)input('country',(string)(array_key_first($countries)??0));
if(!isset($countries[$country])) $country=array_key_first($countries)??0;
$sql="WITH monthly AS (
 SELECT tp.year AS yr,tp.month AS mo,tp.year*12+tp.month AS month_index,
 AVG(fp.price_usd_liter) AS avg_price
 FROM fuel_prices fp JOIN time_periods tp ON tp.period_id=fp.period_id
 WHERE fp.country_id=:country AND fp.fuel_type_id=:fuel
 GROUP BY tp.year,tp.month
), trends AS (
 SELECT monthly.*,LAG(avg_price) OVER (ORDER BY month_index) AS prev_price,
 LAG(month_index) OVER (ORDER BY month_index) AS prev_index,
 AVG(avg_price) OVER (ORDER BY month_index ROWS BETWEEN 2 PRECEDING AND CURRENT ROW) AS moving_avg,
 COUNT(*) OVER (ORDER BY month_index ROWS BETWEEN 2 PRECEDING AND CURRENT ROW) AS window_count,
 MIN(month_index) OVER (ORDER BY month_index ROWS BETWEEN 2 PRECEDING AND CURRENT ROW) AS first_index
 FROM monthly
) SELECT *,CASE WHEN month_index-prev_index=1 THEN avg_price-prev_price END AS price_change,
 CASE WHEN month_index-prev_index=1 THEN 100*(avg_price-prev_price)/NULLIF(prev_price,0) END AS pct_change,
 CASE WHEN window_count=3 AND month_index-first_index=2 THEN moving_avg END AS three_month_avg
 FROM trends";
$params=['country'=>$country,'fuel'=>$fuel];
if($year){$sql.=" WHERE yr=:year";$params['year']=$year;}
$sql.=" ORDER BY month_index";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>DATUM | Price Trends</title><link rel="stylesheet" href="assets/style.css"></head><body>
<?php include __DIR__.'/header.php'; ?>
<main class="main-content"><div class="topbar"><span>Analytics / Price Trends</span><span class="status">● Database Connected</span></div>
<section class="page-heading"><div class="eyebrow">FUEL PRICE ANALYSIS</div><h1>Price Trends</h1><p>Explore monthly averages, previous-month changes and three-month moving averages.</p></section>
<section class="panel"><h3 class="panel-title">Filter Records</h3><form method="get"><div class="filter-grid">
<div class="form-group"><label for="fuel">Fuel type</label><select id="fuel" name="fuel"><?php options($fuels,$fuel); ?></select></div>
<div class="form-group"><label for="year">Year</label><select id="year" name="year"><?php options([0=>'All years']+array_combine($years,$years),$year); ?></select></div>
<div class="form-group"><label for="country">Country</label><select id="country" name="country"><?php options($countries,$country); ?></select></div>
</div><div class="filter-actions"><button class="btn" type="submit">Apply Filters</button> <a class="btn-secondary" href="windowing.php">Reset Filters</a></div></form></section>
<section class="panel"><h3 class="panel-title">Monthly trend (<?= h($countries[$country]??'No country') ?>)</h3><p>Changes require an immediately preceding calendar month. A moving average requires three consecutive months. Earlier years are included in window calculations.</p>
<div class="table-wrapper"><table><thead><tr><th>Month</th><th>Average USD/L</th><th>Previous month USD/L</th><th>Change USD/L</th><th>Change %</th><th>3-month average</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="6" class="empty-state">No matching records.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td><?= h(sprintf('%04d-%02d',$r['yr'],$r['mo'])) ?></td><td class="price-value"><?= fmt($r['avg_price']) ?></td><td><?= fmt($r['month_index']-$r['prev_index']==1 && $r['prev_index']!==null?$r['prev_price']:null) ?></td><td><?= fmt($r['price_change']) ?></td><td><?= $r['pct_change']===null?'—':h(number_format((float)$r['pct_change'],2)).'%' ?></td><td><?= fmt($r['three_month_avg']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></main></body></html>