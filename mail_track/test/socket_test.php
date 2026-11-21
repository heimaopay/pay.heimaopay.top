<?php
header('Content-Type: text/plain; charset=utf-8');
echo "PHP: " . PHP_VERSION . "\n";
echo "openssl: " . (extension_loaded('openssl') ? 'YES' : 'NO') . "\n";
echo "allow_url_fopen: " . ini_get('allow_url_fopen') . "\n\n";

// 1. 明文 fsockopen
echo "=== fsockopen tcp 587 ===\n";
$fp = @fsockopen('tcp://smtp.mail.me.com', 587, $errno, $errstr, 10);
var_dump($fp, $errno, $errstr);
if ($fp) { fclose($fp); }

echo "\n=== fsockopen ssl 465 ===\n";
$fp2 = @fsockopen('ssl://smtp.mail.me.com', 465, $e2, $s2, 10);
var_dump($fp2, $e2, $s2);
if ($fp2) { fclose($fp2); }

echo "\n=== stream_socket_client ssl:// 587 ===\n";
$fp3 = @stream_socket_client('ssl://smtp.mail.me.com:587', $e3, $s3, 10);
var_dump($fp3, $e3, $s3);
if ($fp3) { fclose($fp3); }