<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/lib/MailSender.php';

header('Content-Type: text/html; charset=utf-8');
echo "<pre>";

$ref = new ReflectionClass('MailSender');
$m = $ref->getMethod('_sendOne');
$m->setAccessible(true);

$to = $_GET['to'] ?? 'xindapay@icloud.com';
$r = $m->invoke(null, [
    'to'       => $to,
    'subject'  => '【heimaopay】SMTP 测试邮件',
    'html'     => '<h2>测试成功</h2><p>这封邮件来自 mail_track 系统，说明 SMTP 已通。</p><p>时间：' . date('Y-m-d H:i:s') . '</p>',
    'from'     => 'xindapay@icloud.com',
    'fromName' => 'heimaopay',
]);

echo "发往: $to\n";
print_r($r);
echo "\n</pre>";