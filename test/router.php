<?php
// Local browser tests only. Never deploy this router.
if(PHP_SAPI!=='cli-server'){http_response_code(403);exit;}
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/style.css') return false;
if(!in_array($path,['/','/index.php','/requests.php','/request.php'],true)){http_response_code(404);exit;}
if(getenv('UI_FIXTURE_MODE')==='empty') define('UI_TEST_FIXTURE',__DIR__.'/empty.json');
elseif(getenv('UI_FIXTURE_MODE')!=='failure') define('UI_TEST_FIXTURE',__DIR__.'/fixture.json');
require __DIR__.'/../public/'.($path==='/'?'index.php':basename($path));
