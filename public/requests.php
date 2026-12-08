<?php
require __DIR__.'/../src/bootstrap.php';$u=guard();[$w,$a]=scope($u);$title=match($u['role']){'requester'=>'Мои заявки','executor'=>'Входящие заявки',default=>'Все заявки'};
$q=is_string($_GET['q']??null)?trim($_GET['q']):'';
$status=is_string($_GET['status']??null)?$_GET['status']:''; if(!isset(STATUS[$status])) $status='';
$searchWhere=$w;$searchArgs=$a;
if($q!==''){$like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$searchWhere.=" AND (r.description LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR rm.name LIKE ? ESCAPE '!')";array_push($searchArgs,$like,$like,$like);}
$from=substr(BASE_SQL,strpos(BASE_SQL,' FROM '));
$counts=[];foreach(query('SELECT r.status,COUNT(*) n'.$from.' WHERE '.$searchWhere.' GROUP BY r.status',$searchArgs)->fetchAll() as $row)$counts[$row['status']]=(int)$row['n'];
$all=(int)one('SELECT COUNT(*) n FROM requests r WHERE '.$w,$a)['n'];
$total=$status===''?array_sum($counts):($counts[$status]??0);
$pages=max(1,(int)ceil($total/5));$page=min($pages,max(1,idval($_GET['page']??1)));$offset=($page-1)*5;
if($status!==''){$searchWhere.=' AND r.status=?';$searchArgs[]=$status;}
$items=query(BASE_SQL.' WHERE '.$searchWhere.' ORDER BY r.id DESC LIMIT 5 OFFSET '.$offset,$searchArgs)->fetchAll();
start($title,$u); ?>
<div class="pagehead"><h1><?=h($title)?></h1><?php if($u['role']==='requester'):?><a class="button" href="request_form.php">+ Создать заявку</a><?php endif;?></div><p class="muted">Журнал ремонта техники колледжа</p>
<div class="tabs" aria-label="Фильтр по статусу"><?php foreach([''=>'Все']+STATUS as $key=>$name): $n=$key===''?array_sum($counts):($counts[$key]??0); ?><a class="<?=$status===$key?'selected':''?>" href="?<?=h(http_build_query(['status'=>$key,'q'=>$q]))?>"><?=h($name)?> <span><?=$n?></span></a><?php endforeach;?></div>
<form class="search" method="get"><input type="hidden" name="status" value="<?=h($status)?>"><label for="q">Поиск по описанию, технике или кабинету</label><div><input id="q" name="q" value="<?=h($q)?>" placeholder="Например, проектор"><button>Найти</button></div></form>
<?php if(!$items):?><section class="panel empty"><h2><?=$all?'Ничего не найдено':'Заявок пока нет'?></h2><?php if(!$all && $u['role']==='requester'):?><a class="button" href="request_form.php">Создать заявку</a><?php else:?><a href="requests.php">Сбросить фильтры</a><?php endif;?></section><?php endif;?>
<div class="tickets"><?php foreach($items as $r):?><a class="ticket <?=h($r['status'])?>" href="request.php?id=<?=h($r['id'])?>"><strong class="number">№ <?=h($r['id'])?></strong><div><strong><?=h($r['device'])?> · каб. <?=h($r['room'])?></strong><p><?=h($r['description'])?></p></div><div class="people"><small>Заявитель → Исполнитель</small><br><?=h($r['requester'])?> → <?=h($r['executor'])?></div><div><?=badge($r['status'])?><small class="date"><?=h(substr($r['created_at'],0,10))?></small></div><span aria-hidden="true">›</span></a><?php endforeach;?></div>
<nav class="pagination" aria-label="Страницы заявок"><?php for($i=1;$i<=$pages;$i++):?><a <?=$i===$page?'aria-current="page"':''?> href="?<?=h(http_build_query(['q'=>$q,'status'=>$status,'page'=>$i]))?>"><?=$i?></a><?php endfor;?></nav><p class="muted">Всего: <?=$total?></p><?php finish(); ?>
