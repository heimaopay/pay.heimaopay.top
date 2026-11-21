<?php
// HTTP 环境下测试 Channel::getSubmitInfo 的智能路由钩子
$_SERVER['HTTP_X_REAL_IP'] = $_GET['ip'] ?? '113.108.182.1';
$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_REAL_IP'];
$clientip = $_SERVER['HTTP_X_REAL_IP'];

require dirname(__DIR__, 2) . '/includes/common.php';
require dirname(__DIR__) . '/config.php';

$typeid   = (int)($_GET['typeid']   ?? 1);
$typename = $_GET['typename'] ?? 'alipay';
$uid      = (int)($_GET['uid']      ?? 1000);
$gid      = (int)($_GET['gid']      ?? 0);
$money    = (float)($_GET['money']  ?? 100);

header('Content-Type: text/html; charset=utf-8');
echo "<pre style='font:14px/1.7 monospace;background:#f6f8fa;padding:20px'>";
echo "==== 输入 ====\n";
echo "typeid=$typeid  typename=$typename  uid=$uid  gid=$gid  money=$money\n";
echo "IP=" . $_SERVER['HTTP_X_REAL_IP'] . "  HOST=" . ($_SERVER['HTTP_HOST'] ?? '') . "\n";
echo "device=" . ($GLOBALS['device'] ?? 'NULL') . "\n\n";

echo "==== 路由匹配 ====\n";
$route = new IpRoute($_SERVER['HTTP_X_REAL_IP'], 'pc', $uid);
print_r($route->match());
echo "\n";

echo "==== getSubmitInfo 返回 ====\n";
$r = \lib\Channel::getSubmitInfo($typeid, $typename, $uid, $gid, $money);
if ($r === false) {
    echo "FALSE（没有可用通道）\n";
} else {
    print_r($r);
}
echo "</pre>";