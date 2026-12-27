<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Warsaw');
$dataFile = __DIR__ . '/recipes.json';
$historyFile = __DIR__ . '/data/menu-history.json';
$recipes = json_decode((string)file_get_contents($dataFile), true) ?: [];
if (!is_dir(__DIR__.'/data')) mkdir(__DIR__.'/data',0755,true);
$history = file_exists($historyFile) ? (json_decode((string)file_get_contents($historyFile),true) ?: []) : [];
$now = new DateTimeImmutable('now');
$weekStart = $now->modify('monday this week')->setTime(15,0);
if ($now < $weekStart) $weekStart = $weekStart->modify('-7 days');
$weekKey = $weekStart->format('o-\\WW');
$menu = $history[$weekKey] ?? null;
if (!$menu) {
  $lastIds = [];
  foreach (array_slice(array_values($history), -4) as $old) $lastIds = array_merge($lastIds, $old);
  $pool = array_values(array_filter($recipes, fn($r)=>!in_array($r['id'],$lastIds,true)));
  if(count($pool)<7) $pool=$recipes;
  shuffle($pool); $menu=array_column(array_slice($pool,0,7),'id');
  $history[$weekKey]=$menu;
  file_put_contents($historyFile,json_encode($history,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
}
$byId=[]; foreach($recipes as $r)$byId[$r['id']]=$r;
$selected=array_map(fn($id)=>$byId[$id]??null,$menu); $selected=array_values(array_filter($selected));
$shopping=[]; foreach($selected as $r)foreach($r['ingredients'] as $i)$shopping[$i]=true;
$days=['Poniedziałek','Wtorek','Środa','Czwartek','Piątek','Sobota','Niedziela'];
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Rodzinne przepisy i tygodniowy jadłospis domowych obiadów."><title>Przepisy rodzinne | Pluta.in</title><style>
:root{--ink:#24352d;--green:#46634e;--cream:#f7f4ed;--gold:#c49b62;--muted:#758078}*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}header{background:#263b30;color:#fff;padding:22px max(5vw,20px)}header a{color:#e6d3ad;text-decoration:none}.wrap{max-width:1120px;margin:auto;padding:35px 22px 70px}.hero{padding:35px 0 25px}.eyebrow{letter-spacing:.16em;text-transform:uppercase;font-size:12px;color:var(--green);font-weight:700}.hero h1{font:clamp(38px,7vw,68px)/1.05 Georgia,serif;margin:12px 0}.hero p{color:var(--muted);max-width:680px}.section-title{font:32px Georgia,serif;margin:35px 0 18px}.menu{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}.dish{background:#fff;border:1px solid #e8e2d7;border-radius:12px;overflow:hidden}.dish img{width:100%;height:160px;object-fit:cover;background:#e8e2d7}.dish-content{padding:17px}.dish small{color:var(--green);font-weight:700}.dish h3{font:23px/1.2 Georgia,serif;margin:8px 0}.dish p{font-size:14px;color:var(--muted)}details{border-top:1px solid #eee;padding-top:10px}summary{cursor:pointer;color:var(--green);font-weight:700}.recipe-info{display:flex;gap:12px;font-size:12px;color:var(--muted)}ul,ol{padding-left:22px}.shopping{columns:2;background:#fff;padding:22px;border-radius:12px}.catalog{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px}.catalog details{background:#fff;border:1px solid #e8e2d7;padding:14px;border-radius:10px}.catalog summary{color:var(--ink)}footer{padding:24px;text-align:center;color:var(--muted)}@media(max-width:600px){.shopping{columns:1}.wrap{padding-top:20px}.dish img{height:190px}}
</style></head><body><header><a href="/">← Pluta.in</a><span style="float:right">Domowa kuchnia · rodzinne przepisy</span></header><main class="wrap"><section class="hero"><div class="eyebrow">Jadłospis rodzinny · 4 osoby</div><h1>Dobry obiad,<br>spokojny tydzień.</h1><p>Tradycyjne smaki polskiej i małopolskiej kuchni w rodzinnym wydaniu, z lżejszymi propozycjami. Co tydzień nowy zestaw siedmiu obiadów, bez powtarzania dań z ostatnich tygodni.</p><p><strong>Jadłospis na tydzień <?=h(date('d.m',strtotime('monday this week')))?>–<?=h(date('d.m',strtotime('sunday this week')))?></strong> · aktualizacja w poniedziałek o 15:00</p></section><h2 class="section-title">Plan na ten tydzień</h2><section class="menu"><?php foreach($selected as $n=>$r):?><article class="dish"><img src="<?=h($r['photo'])?>" alt="<?=h($r['name'])?>" loading="lazy"><div class="dish-content"><small><?=h($days[$n])?> · <?=h($r['time'])?> min</small><h3><?=h($r['name'])?></h3><p><?=h($r['note'])?></p><details><summary>Składniki i przepis</summary><p><b>Składniki (4 osoby)</b></p><ul><?php foreach($r['ingredients'] as $i):?><li><?=h($i)?></li><?php endforeach;?></ul><p><b>Przygotowanie</b></p><ol><?php foreach($r['steps'] as $s):?><li><?=h($s)?></li><?php endforeach;?></ol></details></div></article><?php endforeach;?></section><h2 class="section-title">Lista zakupów na cały tydzień</h2><p>Lista zbiorcza z produktów potrzebnych do zaplanowanych obiadów.</p><ul class="shopping"><?php foreach(array_keys($shopping) as $item):?><li><?=h($item)?></li><?php endforeach;?></ul><h2 class="section-title">Baza przepisów</h2><p>Przeglądaj propozycje, rozwiń przepis i zaplanuj ulubione dania.</p><section class="catalog"><?php foreach($recipes as $r):?><details><summary><?=h($r['name'])?></summary><p><?=h($r['note'])?> · <?=h($r['time'])?> min</p><p><b>Składniki dla 4 osób</b></p><ul><?php foreach($r['ingredients'] as $i):?><li><?=h($i)?></li><?php endforeach;?></ul><p><b>Przygotowanie</b></p><ol><?php foreach($r['steps'] as $s):?><li><?=h($s)?></li><?php endforeach;?></ol></details><?php endforeach;?></section></main><footer>Pluta.in · domowe jedzenie, rodzinny czas</footer></body></html>