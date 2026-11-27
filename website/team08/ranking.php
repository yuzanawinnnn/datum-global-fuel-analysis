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

// Country ranking: aggregate observations first, then rank comparable country averages.
$_SESSION['last_page']='Country Rankings';
$regions=$pdo->query("SELECT DISTINCT region FROM countries ORDER BY region")->fetchAll(PDO::FETCH_COLUMN);
$seasons=$pdo->query("SELECT DISTINCT season FROM time_periods ORDER BY season")->fetchAll(PDO::FETCH_COLUMN);
$region=input('region'); $season=input('season');
if(!in_array($region,$regions,true)) $region='';
if(!in_array($season,$seasons,true)) $season='';
$order=input('order')==='low'?'low':'high';
$direction=$order==='low'?'ASC':'DESC';
$where=['fp.fuel_type_id = :fuel']; $params=['fuel'=>$fuel];
if($year){$where[]='tp.year = :year';$params['year']=$year;}
if($region!==''){$where[]='c.region = :region';$params['region']=$region;}
if($season!==''){$where[]='tp.season = :season';$params['season']=$season;}
$sql="WITH averages AS (
 SELECT c.country_id,c.country_name,c.region,AVG(fp.price_usd_liter) AS avg_price,COUNT(*) AS samples
 FROM fuel_prices fp JOIN countries c ON c.country_id=fp.country_id
 JOIN time_periods tp ON tp.period_id=fp.period_id
 WHERE ".implode(' AND ',$where)."
 GROUP BY c.country_id,c.country_name,c.region
) SELECT averages.*, RANK() OVER (ORDER BY avg_price $direction) AS price_rank,
 DENSE_RANK() OVER (ORDER BY avg_price $direction) AS dense_rank
 FROM averages ORDER BY price_rank,country_name";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>DATUM | Country Rankings</title><link rel="stylesheet" href="assets/style.css"></head><body>
<?php include __DIR__.'/header.php'; ?>
<main class="main-content"><div class="topbar"><span>Analytics / Country Rankings</span><span class="status">● Database Connected</span></div>
<section class="page-heading"><div class="eyebrow">FUEL PRICE ANALYSIS</div><h1>Country Rankings</h1><p>Compare countries by average fuel price in USD per liter. Equal averages share a rank.</p></section>
<section class="panel"><h3 class="panel-title">Filter Records</h3><form method="get"><div class="filter-grid">
<div class="form-group"><label for="fuel">Fuel type</label><select id="fuel" name="fuel"><?php options($fuels,$fuel); ?></select></div>
<div class="form-group"><label for="year">Year</label><select id="year" name="year"><?php options([0=>'All years']+array_combine($years,$years),$year); ?></select></div>
<div class="form-group"><label for="region">Region</label><select id="region" name="region"><?php options([''=>'All regions']+array_combine($regions,$regions),$region); ?></select></div>
<div class="form-group"><label for="season">Season</label><select id="season" name="season"><?php options([''=>'All seasons']+array_combine($seasons,$seasons),$season); ?></select></div>
<div class="form-group"><label for="order">Order</label><select id="order" name="order"><?php options(['high'=>'Highest first','low'=>'Lowest first'],$order); ?></select></div>
</div><div class="filter-actions"><button class="btn" type="submit">Apply Filters</button> <a class="btn-secondary" href="ranking.php">Reset Filters</a></div></form></section>
<section class="panel"><h3 class="panel-title">Country rankings (<?= count($rows) ?> countries)</h3><p>Ranks use unrounded averages; displayed prices are rounded to three decimals. Observation counts may differ by country.</p>
<div class="table-wrapper"><table><thead><tr><th>Rank</th><th>Dense rank</th><th>Country</th><th>Region</th><th>Average USD/L</th><th>Observations</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="6" class="empty-state">No matching records.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td><?= h($r['price_rank']) ?></td><td><?= h($r['dense_rank']) ?></td><td><?= h($r['country_name']) ?></td><td><?= h($r['region']) ?></td><td class="price-value"><?= fmt($r['avg_price']) ?></td><td><?= h($r['samples']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section></main></body></html>