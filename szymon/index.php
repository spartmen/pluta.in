<?php
session_start();
require __DIR__ . '/config.php';

function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function loadSets(){
  $file=__DIR__.'/data/sets.json';
  if(!file_exists($file)) return [];
  $raw=file_get_contents($file); $data=json_decode($raw,true); return is_array($data)?$data:[];
}
function saveSets($sets){
  $dir=__DIR__.'/data'; if(!is_dir($dir)) mkdir($dir,0750,true);
  file_put_contents($dir.'/sets.json',json_encode($sets,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
}
function makeSet($date){
  $tasks=[];
  for($i=0;$i<15;$i++){
    $add=($i%2===0);
    if($add){ $a=random_int(1,99); $b=random_int(1,100-$a); $op='+'; $answer=$a+$b; }
    else { $a=random_int(2,100); $b=random_int(1,$a); $op='−'; $answer=$a-$b; }
    $tasks[]=['id'=>$i+1,'a'=>$a,'b'=>$b,'op'=>$op,'answer'=>$answer];
  }
  $stories=[
    ['text'=>'Szymon miał %d punktów. Zdobył jeszcze %d. Ile ma teraz?','op'=>'+'],
    ['text'=>'W pudełku było %d klocków. %d klocków odłożono. Ile zostało?','op'=>'−'],
    ['text'=>'Na półce stało %d książek. Dołożono %d. Ile jest książek?','op'=>'+'],
  ];
  foreach([4,9,14] as $idx){
    $s=$stories[array_rand($stories)];
    if($s['op']==='+'){ $a=random_int(10,80);$b=random_int(1,100-$a);$ans=$a+$b; }
    else { $a=random_int(20,100);$b=random_int(1,$a);$ans=$a-$b; }
    $tasks[$idx]['story']=sprintf($s['text'],$a,$b);
    $tasks[$idx]['answer']=$ans;
  }
  return ['date'=>$date,'tasks'=>$tasks];
}
$sets=loadSets(); $today=date('Y-m-d');
if(!isset($sets[$today])){ $sets[$today]=makeSet($today); krsort($sets); saveSets($sets); }
if(isset($_POST['logout'])){ session_destroy(); header('Location: '.$_SERVER['PHP_SELF']); exit; }
if(!isset($_SESSION['sz_logged'])){
  $error='';
  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['password'])){
    if(password_verify($_POST['password'],SZ_PASSWORD_HASH)){ $_SESSION['sz_logged']=true; header('Location: '.$_SERVER['PHP_SELF']);exit; }
    $error='Nieprawidłowe hasło. Spróbuj ponownie.';
  }
  ?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Strefa Szymona | Pluta.in</title><link rel="stylesheet" href="style.css"></head><body><main class="login"><div class="brand">PLUTA.IN <span>STREFA PRYWATNA</span></div><div class="fox">🦊</div><h1>Matematyczna przygoda!</h1><p>Wpisz hasło, aby zobaczyć zadania Szymona.</p><form method="post"><label for="password">Hasło</label><input id="password" name="password" type="password" required autofocus><button type="submit">Wejdź do zadań →</button></form><?php if($error):?><div class="error"><?=esc($error)?></div><?php endif;?><small>Pluta.in · Strefa Szymona</small></main></body></html><?php exit;
}
$sets=loadSets(); $selected=isset($_GET['date']) && isset($sets[$_GET['date']])?$_GET['date']:$today;
$current=$sets[$selected];
?><!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Matematyka Szymona | Pluta.in</title><link rel="stylesheet" href="style.css"></head><body><header><div class="brand">PLUTA.IN <span>STREFA SZYMONA</span></div><form method="post"><button class="logout" name="logout" value="1">Wyloguj</button></form></header><main class="wrap"><section class="hero"><div><div class="eyebrow">CODZIENNA DAWKA MATEMATYKI</div><h1>Matematyczna przygoda! <span>🦊</span></h1><p>Ćwicz dodawanie i odejmowanie do 100. Każda odpowiedź to kolejny krok!</p></div><div class="datebox"><small>DATA ZESTAWU</small><strong><?=esc(date('d.m.Y',strtotime($selected)))?></strong><span>15 zadań</span></div></section><nav class="archive"><strong>Historia zadań</strong><?php foreach($sets as $date=>$set):?><a class="<?=($date===$selected?'active':'')?>" href="?date=<?=esc($date)?>"><?=esc(date('d.m',strtotime($date)))?></a><?php endforeach;?></nav><div class="progress"><div><strong id="progressText">0 / 15 ukończonych</strong><span>Powodzenia, Szymon!</span></div><div class="track"><i id="progressBar"></i></div></div><section class="tasks"><?php foreach($current['tasks'] as $t):?><article class="task" data-id="<?=esc($t['id'])?>" data-answer="<?=esc($t['answer'])?>"><div class="num">ZADANIE <?=esc($t['id'])?></div><?php if(isset($t['story'])):?><p class="story"><?=esc($t['story'])?></p><div class="equation">?</div><?php else:?><div class="equation"><?=esc($t['a'])?> <span><?=esc($t['op'])?></span> <?=esc($t['b'])?> <span>=</span> <b>?</b></div><?php endif;?><div class="answerrow"><label for="ans<?=esc($t['id'])?>">Twoja odpowiedź</label><input id="ans<?=esc($t['id'])?>" type="number" inputmode="numeric" autocomplete="off"><button type="button" class="check">Sprawdź</button></div><div class="feedback" aria-live="polite"></div></article><?php endforeach;?></section><footer>Pluta.in · Strefa Szymona · Matematyka na każdy dzień</footer></main><script>
const done=new Set();function updateProgress(){document.getElementById('progressText').textContent=done.size+' / 15 ukończonych';document.getElementById('progressBar').style.width=(done.size/15*100)+'%';}
document.querySelectorAll('.task').forEach(card=>{const input=card.querySelector('input'),btn=card.querySelector('.check'),msg=card.querySelector('.feedback');function check(){if(input.value.trim()===''){msg.className='feedback bad';msg.textContent='Wpisz odpowiedź i spróbuj ponownie.';return;}if(Number(input.value)===Number(card.dataset.answer)){msg.className='feedback good';msg.textContent='Brawo! Prawidłowa odpowiedź! Możesz przejść do następnego zadania.';input.disabled=true;btn.disabled=true;card.classList.add('solved');done.add(card.dataset.id);updateProgress();}else{msg.className='feedback bad';msg.textContent='To nie jest prawidłowa odpowiedź. Spróbuj jeszcze raz!';input.focus();input.select();}}btn.addEventListener('click',check);input.addEventListener('keydown',e=>{if(e.key==='Enter')check();});});updateProgress();
</script></body></html>
