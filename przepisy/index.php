<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Warsaw');
$dataFile = __DIR__ . '/recipes.json';
$historyFile = __DIR__ . '/data/menu-history.json';
$recipes = json_decode((string)file_get_contents($dataFile), true) ?: [];
$ratingsFile = __DIR__ . '/data/ratings.json';
$ratings = file_exists($ratingsFile) ? (json_decode((string)file_get_contents($ratingsFile), true) ?: []) : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recipe_id'], $_POST['vote'])) {
  $rid = (string)(int)$_POST['recipe_id'];
  $vote = $_POST['vote'] === 'up' ? 1 : -1;
  // Clicking the same rating again resets it to neutral.
  $ratings[$rid] = ((int)($ratings[$rid] ?? 0) === $vote) ? 0 : $vote;
  if ($ratings[$rid] === 0) unset($ratings[$rid]);
  if (!is_dir(__DIR__.'/data')) mkdir(__DIR__.'/data',0755,true);
  file_put_contents($ratingsFile,json_encode($ratings,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
  header('Location: index.php#recipe-' . $rid);
  exit;
}

if (!is_dir(__DIR__.'/data')) mkdir(__DIR__.'/data',0755,true);
$history = file_exists($historyFile) ? (json_decode((string)file_get_contents($historyFile),true) ?: []) : [];
$now = new DateTimeImmutable('now');
$weekStart = $now->modify('monday this week')->setTime(0,0);
// Publikuj kolejny jadłospis w niedzielę o 17:00 (czas Europe/Warsaw).
if ($now->format('N') === '7' && $now->format('H:i') >= '17:00') $weekStart = $weekStart->modify('+7 days');
$weekKey = $weekStart->format('o-\\WW');
$refreshMarker = __DIR__ . '/data/menu-refresh.json';
$refreshState = file_exists($refreshMarker) ? (json_decode((string)file_get_contents($refreshMarker), true) ?: []) : [];
$refreshToday = $now->format('Y-m-d');
$forceSundayRefresh = $now->format('N') === '7' && $now->format('H:i') >= '17:00' && ($refreshState['last_refresh'] ?? '') !== $refreshToday;

// Soup recipes are explicitly separated from main courses.
$soupIds = [1,9,17,23,24,25,26,38,39,50,53,132,133,134,135,136,137,138,139,140,141,142,143,144,145,146,147,148,149,150,151];
$isSoup = fn($r) => in_array((int)$r['id'], $soupIds, true);
$history = file_exists($historyFile) ? (json_decode((string)file_get_contents($historyFile),true) ?: []) : [];
$menu = array_values(array_unique(array_map('intval', $history[$weekKey] ?? [])));
$validMenu = count($menu) === 14 && !$forceSundayRefresh;
if ($validMenu) {
  $menuRecipes = array_values(array_filter($recipes, fn($r)=>in_array((int)$r['id'],$menu,true)));
  $soupCount = count(array_filter($menuRecipes,$isSoup));
  $validMenu = count($menuRecipes) === 14 && $soupCount === 7;
}
if (!$validMenu) {
  $lastIds = [];
  foreach (array_slice(array_values($history), -4) as $old) $lastIds = array_merge($lastIds, $old);
  $soupPool = array_values(array_filter($recipes, $isSoup));
  $mainPool = array_values(array_filter($recipes, fn($r)=>!$isSoup($r)));
  $pickWeighted = function(array $pool, int $count, array $exclude) use ($ratings) {
    // Recipes rated with a thumbs-down are excluded from future random menus.
    $pool = array_values(array_filter($pool, fn($r)=>(int)($ratings[(string)$r['id']]??0) !== -1 && !in_array((int)$r['id'],$exclude,true)));
    // Do not reintroduce disliked recipes when the pool is short; relax only recent-menu exclusion.
    if(count($pool)<$count) $pool = array_values(array_filter($pool, fn($r)=>(int)($ratings[(string)$r['id']]??0) !== -1));
    $weighted=[];
    foreach($pool as $r) {
      $rating=(int)($ratings[(string)$r['id']]??0);
      $copies=$rating>0?2:1;
      for($i=0;$i<$copies;$i++) $weighted[]=$r;
    }
    shuffle($weighted);
    $chosen=[];
    foreach($weighted as $r) if(!in_array((int)$r['id'],$chosen,true)) $chosen[]=(int)$r['id'];
    return array_slice($chosen,0,$count);
  };
  $soupMenu=$pickWeighted($soupPool,7,$lastIds);
  $mainMenu=$pickWeighted($mainPool,7,$lastIds);
  // Alternate a soup and a main course for each weekday.
  $menu=[];
  for($i=0;$i<7;$i++){ $menu[]=$soupMenu[$i]; $menu[]=$mainMenu[$i]; }
  $history[$weekKey]=$menu;
  file_put_contents($historyFile,json_encode($history,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
  if ($forceSundayRefresh) file_put_contents($refreshMarker,json_encode(['last_refresh'=>$refreshToday],JSON_PRETTY_PRINT),LOCK_EX);
}
$byId=[]; foreach($recipes as $r)$byId[$r['id']]=$r;
$selected=array_map(fn($id)=>$byId[$id]??null,$menu); $selected=array_values(array_filter($selected));
$days=['Poniedziałek','Wtorek','Środa','Czwartek','Piątek','Sobota','Niedziela'];
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Rodzinny tygodniowy jadłospis domowych obiadów i baza przepisów."><title>Jadłospis rodzinny | Pluta.in</title><style>
:root{--ink:#24352d;--green:#46634e;--cream:#f7f4ed;--gold:#c49b62;--muted:#758078}*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}header{background:#263b30;color:#fff;padding:22px max(5vw,20px)}header a{color:#e6d3ad;text-decoration:none}.wrap{max-width:1120px;margin:auto;padding:35px 22px 70px}.hero{padding:35px 0 25px}.eyebrow{letter-spacing:.16em;text-transform:uppercase;font-size:12px;color:var(--green);font-weight:700}.hero h1{font:clamp(38px,7vw,68px)/1.05 Georgia,serif;margin:12px 0}.hero p{color:var(--muted);max-width:680px}.section-title{font:32px Georgia,serif;margin:35px 0 18px}.day{margin-bottom:30px}.day h2{font:28px Georgia,serif;margin:0 0 12px}.menu{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}.dish{background:#fff;border:1px solid #e8e2d7;border-radius:12px;overflow:hidden}.dish img{width:100%;height:160px;object-fit:cover;background:#e8e2d7}.dish-content{padding:17px}.dish small{color:var(--green);font-weight:700}.dish h3{font:23px/1.2 Georgia,serif;margin:8px 0}.dish p{font-size:14px;color:var(--muted)}details{border-top:1px solid #eee;padding-top:10px}.rating{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:14px;font-size:13px}.rating button{border:1px solid #d9dfd8;background:#f7f8f5;border-radius:20px;padding:7px 10px;cursor:pointer;color:var(--ink)}.rating small{color:var(--green)}summary{cursor:pointer;color:var(--green);font-weight:700}.recipe-info{display:flex;gap:12px;font-size:12px;color:var(--muted)}ul,ol{padding-left:22px}.links{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px;margin-top:30px}.linkcard{display:block;background:#fff;border:1px solid #e8e2d7;border-radius:14px;padding:24px;color:var(--ink);text-decoration:none;transition:transform .15s}.linkcard:hover{transform:translateY(-3px)}.linkcard strong{display:block;font:27px Georgia,serif;margin-bottom:8px}.linkcard span{color:var(--muted)}footer{padding:24px;text-align:center;color:var(--muted)}@media(max-width:600px){.wrap{padding-top:20px}.dish img{height:190px}}
</style></head><body><header><a href="/">← Pluta.in</a><span style="float:right">Domowa kuchnia · rodzinne przepisy</span></header><main class="wrap"><section class="hero"><div class="eyebrow">Jadłospis rodzinny · 4 osoby</div><h1>Dobry obiad,<br>spokojny tydzień.</h1><p>Tradycyjne smaki polskiej i małopolskiej kuchni w rodzinnym wydaniu, z lżejszymi propozycjami. Każdego dnia zaplanowana jest zupa i drugie danie. Oceniaj przepisy: plus zwiększa szansę, minus wyklucza z kolejnych losowań, a ponowne kliknięcie tej samej oceny ją usuwa.</p><p><strong>Jadłospis na tydzień <?=h(date('d.m',strtotime('monday this week')))?>–<?=h(date('d.m',strtotime('sunday this week')))?></strong> · aktualizacja w niedzielę o 17:00</p></section><h2 class="section-title">Plan na ten tydzień · zupa i drugie danie każdego dnia</h2><?php foreach($days as $n=>$day):?><section class="day"><h2><?=h($day)?></h2><div class="menu"><?php for($j=0;$j<2;$j++):$r=$selected[$n*2+$j]??null;if(!$r)continue;?><article class="dish" id="recipe-<?=h($r['id'])?>"><img src="<?=h($r['photo'])?>" alt="<?=h($r['name'])?>" loading="lazy" onerror="this.onerror=null;this.style.display='none'"><div class="dish-content"><small><?=h($j===0?'ZUPA':'DRUGIE DANIE')?> · <?=h($r['time'])?> min</small><h3><?=h($r['name'])?></h3><p><?=h($r['note'])?></p><details><summary>Składniki i przepis (4 osoby)</summary><p><b>Składniki (4 osoby)</b></p><ul><?php foreach($r['ingredients'] as $i):?><li><?=h($i)?></li><?php endforeach;?></ul><p><b>Przygotowanie</b></p><ol><?php foreach($r['steps'] as $s):?><li><?=h($s)?></li><?php endforeach;?></ol></details><form method="post" class="rating"><input type="hidden" name="recipe_id" value="<?=h($r['id'])?>"><span>Oceń danie:</span><button name="vote" value="up" type="submit" <?=((int)($ratings[(string)$r['id']]??0)===1)?'style="background:#dce9dc;border-color:#46634e"':''?>>👍 Plus</button><button name="vote" value="down" type="submit" <?=((int)($ratings[(string)$r['id']]??0)===-1)?'style="background:#f3dddd;border-color:#9c4a4a"':''?>>👎 Minus</button><?php if(isset($ratings[(string)$r['id']])):?><small>Ocena zapisana: <?=$ratings[(string)$r['id']]>0?'👍 na plus':'👎 na minus'?></small><?php endif;?></form></div></article><?php endfor;?></div></section><?php endforeach;?><section class="links"><a class="linkcard" href="lista-zakupow.php"><strong>🛒 Lista zakupów</strong><span>Produkty z obu propozycji na każdy dzień tygodnia.</span></a><a class="linkcard" href="baza-przepisow.php"><strong>📖 Baza przepisów</strong><span>Przeglądaj wszystkie przepisy, składniki i instrukcje przygotowania.</span></a></section></main><footer>Pluta.in · domowe jedzenie, rodzinny czas</footer></body></html>