<?php
require_once('../../includes/common.php');

$plugin = 'fenghuang';
$channel = $DB->find('channel', ['plugin'=>$plugin, 'status'=>1]);

if(!$channel) exit('channel not found');

$cfg = include(__DIR__.'/inc/config.php');

// 接收凤凰系统回调
$params = $_POST;
$sign = $params['sign'] ?? '';
unset($params['sign']);

// 验证签名
ksort($params);
$signData = urldecode(http_build_query($params)) . '&key=' . $cfg['key'];
$calcSign = strtoupper(md5($signData));

if($sign !== $calcSign){
    file_put_contents(__DIR__.'/notify.log', date('Y-m-d H:i:s')." 签名错误\n".json_encode($params)."\n", FILE_APPEND);
    exit('sign error');
}

// 判断支付状态（凤凰系统状态字段名需要按实际文档确认，一般是 status 或 trade_status）
$status = $params['status'] ?? $params['trade_status'] ?? '';
if($status !== 'success' && $status !== '1' && $status !== 'SUCCESS'){
    exit('status not success');
}

$out_trade_no = $params['out_trade_no'] ?? '';
$amount = floatval($params['amount'] ?? 0);

if(!$out_trade_no) exit('no trade_no');

// 调用Epay渠道完成订单逻辑
$result = \lib\Order::complete($out_trade_no, $amount);
file_put_contents(__DIR__.'/notify.log', date('Y-m-d H:i:s')." 订单 {$out_trade_no} 完成 {$result}\n", FILE_APPEND);

echo 'success';
