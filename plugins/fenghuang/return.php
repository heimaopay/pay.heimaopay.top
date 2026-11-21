<?php
require_once('../../includes/common.php');

$out_trade_no = $_GET['out_trade_no'] ?? '';
if(!$out_trade_no) exit('参数错误');

$order = $DB->find('order', ['trade_no'=>$out_trade_no]);
if(!$order) exit('订单不存在');

if($order['status'] == 1){
    header('Location: /payok.php?trade_no='.$out_trade_no);
}else{
    header('Location: /payerr.php?trade_no='.$out_trade_no);
}
exit;
