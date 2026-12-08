<?php
require_once __DIR__.'/data.php';
require_once __DIR__.'/view.php';
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
set_exception_handler(function(Throwable $e){error_log((string)$e);fail(503,'Данные недоступны','Не удалось выполнить операцию. Попробуйте позже.');});
function redirect(string $url): never {header('Location: '.$url,true,303);exit;}
function text(string $k): string {return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function idval($v): int {return filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;}
function len(string $v): int {return preg_match_all('/./us',$v)?:0;}
function me(): ?array {static $loaded=false,$u=null;if(!$loaded){$loaded=true;if(isset($_SESSION['uid'])){$u=one('SELECT id,login,full_name,role FROM users WHERE id=? AND is_active=1',[$_SESSION['uid']]);if(!$u)unset($_SESSION['uid']);}}return $u;}
function guard(?string $role=null): array {$u=me();if(!$u)redirect('login.php');if($role!==null&&$u['role']!==$role)fail(403,'Недостаточно прав','Это действие недоступно вашей роли.');return $u;}
function token(): string {return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function csrf(): void {if($_SERVER['REQUEST_METHOD']!=='POST')fail(405,'Метод не поддерживается','Используйте форму.');if(!hash_equals(token(),text('csrf')))fail(403,'Недостаточно прав','Срок действия формы истёк. Обновите страницу.');}
function hidden(): string {return '<input type="hidden" name="csrf" value="'.h(token()).'">';}
function flash(string $s): void {$_SESSION['flash']=$s;}
function post(): bool {return $_SERVER['REQUEST_METHOD']==='POST';}
