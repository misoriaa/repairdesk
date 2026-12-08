<?php
function db(): PDO {
 static $pdo; if (!$pdo) { $c=require dirname(__DIR__).'/config.local.php'; $pdo=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'"); } return $pdo;
}
function query(string $sql,array $args=[]): PDOStatement { $s=db()->prepare($sql);$s->execute($args);return $s; }
function one(string $sql,array $args=[]): ?array {return query($sql,$args)->fetch()?:null;}
const BASE_SQL='SELECT r.*,d.name AS device,d.inventory_number,d.room_id,rm.name AS room,u.full_name AS requester,e.full_name AS executor FROM requests r JOIN devices d ON d.id=r.device_id JOIN rooms rm ON rm.id=d.room_id JOIN users u ON u.id=r.requester_id JOIN users e ON e.id=r.executor_id';
function scope(array $u): array {return match($u['role']){'requester'=>['r.requester_id=?',[$u['id']]],'executor'=>['r.executor_id=?',[$u['id']]],'admin'=>['1=1',[]],default=>['1=0',[]]};}
function accessible(int $id,array $u): ?array {[$w,$a]=scope($u);return one(BASE_SQL.' WHERE '.$w.' AND r.id=?',[...$a,$id]);}
function transaction(callable $fn): mixed {db()->beginTransaction();try{$v=$fn();db()->commit();return $v;}catch(Throwable $e){db()->rollBack();throw $e;}}
function history(int $id,?string $old,string $new,int $uid): void {query('INSERT INTO request_history(request_id,old_status,new_status,changed_by) VALUES(?,?,?,?)',[$id,$old,$new,$uid]);}
