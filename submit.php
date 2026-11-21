<?php
if(!isset($_GET['pid']) && !isset($_POST['pid'])){
@header('Content-Type: text/html; charset=UTF-8');
exit('你还未配置支付接口商户！');
}
$nosession = true;
define('API_JSON_MODE', true);
@file_put_contents('/tmp/submit_debug.log', date('Y-m-d H:i:s').' | '.json_encode($_POST?:$_GET, JSON_UNESCAPED_UNICODE).PHP_EOL, FILE_APPEND);
require './includes/common.php';

(new \lib\api\Pay())->submit();
