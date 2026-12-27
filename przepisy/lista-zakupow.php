<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Warsaw');
$recipes=json_decode((string)file_get_contents(__DIR__.'/recipes.json'),true)?:[];
$historyFile=__DIR__.'/data/menu-history.json';
$history=file_exists($historyFile)?(json_decode((string)file_get_contents($historyFile),true)?:[]):[];
$now=new DateTimeImmutable('now');$weekStart=$now->modify('monday this week')->setTime(15,0);if($now<$weekStart)$weekStart=$weekStart->modify('-7 days');
$key=$weekStart->format('o-\\WW');$ids=$history[$key]??[];
if(!$ids){$pool=$recipes;shuffle($pool);$ids=array_column(array_slice($pool,0,7),'id');$history[$key]=$ids;if(!is_dir(__DIR__.'/data'))mkdir(__DIR__.'/data',0755,true);file_put_contents($historyFile,json_encode($history,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);}
$byId=[];foreach($recipes as $r)$byId[$r['id']]=$r;
$items=[];foreach($ids as $id)if(isset($byId[$id]))foreach($byId[$id]['ingredients'] as $ingredient)$items[$ingredient]=true;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lista zakupów | Pluta.in</title><style>
:root{--ink:#24352d;--green:#46634e;--cream:#f7f4ed;--muted:#758078}*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.6 system-ui,sans-serif}header{background:#263b30;color:#fff;padding:22px max(5vw,20px)}header a{color:#e6d3ad;text-decoration:none}.wrap{max-width:850px;margin:auto;padding:35px 22px 70px}.eyebrow{font-size:12px;letter-spacing:.15em;text-transform:uppercase;color:var(--green);font-weight:700}h1{font:clamp(36px,7vw,60px)/1.1 Georgia,serif;margin:12px 0}p{color:var(--muted)}.list{background:#fff;border:1px solid #e8e2d7;border-radius:14px;padding:24px;list-style:none}.list li{padding:10px 0;border-bottom:1px solid #eee}.list li:last-child{border:0}.list input{margin-right:12px;transform:scale(1.15)}.btn{border:0;background:var(--green);color:white;padding:12px 18px;border-radius:8px;cursor:pointer}footer{text-align:center;color:var(--muted);padding:24px}
</style></head><body><header><a href="index.php">← Jadłospis</a><span style="float:right"><a href="baza-przepisow.php">Baza przepisów →</a></span></header><main class="wrap"><div class="eyebrow">Plan tygodniowy · 4 osoby</div><h1>Lista zakupów</h1><p>Produkty zebrane z siedmiu obiadów w aktualnym jadłospisie. Zaznaczaj rzeczy, które masz już w domu.</p><ul class="list"><?php foreach(array_keys($items) as $item):?><li><label><input type="checkbox"> <?=h($item)?></label></li><?php endforeach;?></ul><button class="btn" onclick="window.print()">Drukuj / zapisz PDF</button></main><footer>Pluta.in · domowe jedzenie, rodzinny czas</footer></body></html>