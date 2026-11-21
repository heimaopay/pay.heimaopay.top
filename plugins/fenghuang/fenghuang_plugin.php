<?php

class fenghuang_plugin
{
    static public $info = [
        'name'     => 'fenghuang',
        'showname' => '凤凰系统代收',
        'author'   => 'HeimaoPay',
        'link'     => '',
        'types'    => ['alipay','wxpay','qqpay','bank'],
        'transtypes' => ['bank'],
        'inputs' => [
            'appurl' => [
                'name' => '网关地址',
                'type' => 'input',
                'note' => '如 http://www.xxxx.com/api/order/order',
            ],
            'appid' => [
                'name' => '商户号 mchid',
                'type' => 'input',
                'note' => '凤凰系统分配的商户ID',
            ],
            'appkey' => [
                'name' => '商户密钥',
                'type' => 'input',
                'note' => '凤凰系统分配的商户密钥',
            ],
        ],
        'select' => [
            '60001' => '微信支付',
            '60002' => '支付宝',
        ],
        'note' => '<p>凤凰系统代收通道，请确保网关地址、商户号、密钥填写正确。</p>',
        'bindwxmp' => false,
        'bindwxa'  => false,
    ];

    static public function submit(){
        global $siteurl, $channel, $order, $ordername, $conf, $clientip;

        // 加载配置
        $cfg = include(PLUGIN_ROOT.$channel['plugin'].'/inc/config.php');

        // 凤凰系统通道编码
        $fh_channel = $channel['apptype'];

        // 组装参数
        $params = [
            'mchid'        => $cfg['mchid'],
            'out_trade_no' => $order['trade_no'],
            'amount'       => number_format($order['realmoney'], 2, '.', ''),
            'channel'      => $fh_channel,
            'notify_url'   => $cfg['notify_url'],
            'return_url'   => $cfg['return_url'],
            'time_stamp'   => date('YmdHis'),
            'body'         => $ordername,
            'client_ip'    => $clientip,
        ];

        // 生成签名
        $params['sign'] = self::generateSign($params, $cfg['key']);

        // 发送 POST form-data
        $ch = curl_init($cfg['gateway']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['type'=>'error', 'msg'=>'网关请求失败：'.$err];
        }

        $result = json_decode($resp, true);
        if (!$result || $result['code'] != 200) {
            $msg = $result['message'] ?? '未知错误';
            return ['type'=>'error', 'msg'=>'凤凰系统下单失败：'.$msg];
        }

        // 卡转卡通道会返回银行卡信息，需要展示给用户
        if (in_array($fh_channel, ['1001','1020']) && !empty($result['account_number'])) {
            // 将银行卡信息保存在订单的 param 里
            \lib\Order::updateParam($order['trade_no'], [
                'bank_name'      => $result['bank_name'],
                'account_name'   => $result['account_name'],
                'account_number' => $result['account_number'],
                'bank_addr'      => $result['bank_addr'],
                'order_pay_price'=> $result['order_pay_price'],
            ]);
            return ['type'=>'jump', 'url'=>'/pay/bank/'.$order['trade_no'].'/'];
        }

        // 其它通道直接跳转收银台
        return ['type'=>'jump', 'url'=>$result['data']];
    }

    static private function generateSign($data, $key){
        ksort($data);
        $signData = urldecode(http_build_query($data)) . '&key=' . $key;
        // ========== DEBUG ==========
        file_put_contents(
            '/www/wwwroot/pay.heimaopay.com/plugins/fenghuang/debug.log',
            date('Y-m-d H:i:s') . "\n" .
            "参数：" . print_r($data, true) . "\n" .
            "签名串：" . $signData . "\n" .
            "签名值：" . strtoupper(md5($signData)) . "\n" .
            "密钥：" . $key . "\n" .
            "==========\n",
            FILE_APPEND
        );
        return strtoupper(md5($signData));
    }
}
