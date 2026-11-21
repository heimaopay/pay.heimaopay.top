<?php

class mapay_plugin
{
    static public $info = [
        'name'     => 'mapay',
        'showname' => '码支付（商户代收）',
        'author'   => 'HeimaoPay',
        'link'     => '',
        'types'    => ['alipay','wxpay','bank'],
        'transtypes' => [],
        'inputs' => [
            'appkey' => [
                'name' => '监听密钥',
                'type' => 'input',
                'note' => '监听 App 推送时校验用，自定义一串随机字符串',
            ],
        ],
        'select' => [
            'wechat' => '微信收款码',
            'alipay' => '支付宝收款码',
            'bank'   => '银行卡转账',
        ],
        'note' => '<p>1. 先在 <b>收款码管理</b> 上传多个码<br>2. 系统按"金额区间/日限额/使用次数最少"自动选码<br>3. 到账确认需配监听 App 或云喇叭<br>4. 支持聚合码回退</p>',
        'bindwxmp' => false,
        'bindwxa'  => false,
    ];

    static public function submit(){
        global $DB, $channel, $order, $ordername, $conf, $clientip;

        $uid   = intval($order['uid']);
        $money = floatval($order['realmoney'] > 0 ? $order['realmoney'] : $order['money']);

        // 1. 按订单 type 映射候选通道（细粒度 + 脏数据兼容 + 聚合码回退）
        $candidates = self::candidateChannels($order['type']);
        if (empty($candidates)) {
            return ['type'=>'error', 'msg'=>'暂不支持的支付方式'];
        }

        // 2. 惰性日重置：该商户所有 today_date 过期的码清零
        $DB->exec(
            "UPDATE pay_qrcode SET today_count=0, today_amount=0, today_date=CURDATE()
             WHERE uid=:uid AND (today_date IS NULL OR today_date < CURDATE())",
            [':uid'=>$uid]
        );

        // 3. 按候选顺序逐个找码
        $qrcode = null;
        foreach ($candidates as $cand) {
            $qrcode = self::pickWithRouteOrChildren($DB, $uid, $cand, $money);
            if ($qrcode) break;
        }
        // 4. 兜底：不限通道（金额区间依然过滤）
        if (!$qrcode) {
            $qrcode = self::pickWithRouteOrChildren($DB, $uid, null, $money);
        }

        if (!$qrcode) {
            return ['type'=>'error', 'msg'=>'当前商户暂无可用的收款码，请联系客服'];
        }

        // 5. 累加使用次数（today_* 留给 Order::complete 累加，避免未支付订单占额度）
        $DB->exec(
            "UPDATE pay_qrcode SET use_count=use_count+1, last_used=:t WHERE id=:id",
            [':t'=>time(), ':id'=>$qrcode['id']]
        );

        // 6. 写订单 param（raw SQL 绕开 pay_ 前缀坑）
        // 只往 ext 里写 qrcode_id，其他字段都能从 pay_qrcode 查
        // 不动 param（那是商户自定义参数）
        $extData = json_encode([
            'qrcode_id'  => $qrcode['id'],
            'qrcode_uid' => (int)$qrcode['uid'],
        ], JSON_UNESCAPED_UNICODE);

        $DB->exec("UPDATE pay_order SET ext=:e WHERE trade_no=:t",
                  [':e'=>$extData, ':t'=>$order['trade_no']]);

        // 7. 跳转到付款展示页
        return ['type'=>'jump', 'url'=>'/paypage/mapay.php?trade_no='.$order['trade_no']];
    }

    // 订单 type → 候选收款码 channel 列表（按优先级）
    // type: 1=alipay, 2=wxpay, 3=qqpay, 4=bank
    static private function candidateChannels($type){
        $type = intval($type);
        if ($type == 1) { // 支付宝
            return [
                'alipay_personal','alipay_biz','alipay_card','alipay_receipt',
                'alipay_aa','alipay_pouch','alipay_account','alipay_token',
                'alipay', // 脏数据兼容
                'aggregate_alipay','aggregate_both',
            ];
        }
        if ($type == 2) { // 微信
            return [
                'wechat_personal','wechat_biz','wechat_reward',
                'wechat_bank','wechat_phone',
                'wechat', // 脏数据兼容
                'aggregate_wechat','aggregate_both',
            ];
        }
        if ($type == 4) { // 银行卡
            return ['bank','wechat_bank','alipay_account'];
        }
        return [];
    }

    // 选一条符合金额/日限额的码；$ch=null 表示不限通道
    // 先找本人码，找不到再找下级（多级）
    static public function pickWithChildren($DB, $uid, $ch, $money){
        // 1. 本人
        $q = self::pickOne($DB, $uid, $ch, $money);
        if ($q) return $q;
        // 2. 下级（BFS 遍历，最多 3 层）
        $seen = [(int)$uid];
        $queue = [(int)$uid];
        $depth = 0;
        while ($queue && $depth < 3) {
            $nextQueue = [];
            foreach ($queue as $u) {
                $kids = $DB->getAll("SELECT uid FROM pay_user WHERE upid=:u AND sub_level>1", [":u"=>$u]);
                foreach ($kids as $k) {
                    $ku = (int)$k["uid"];
                    if (in_array($ku, $seen)) continue;
                    $seen[] = $ku;
                    $q = self::pickOne($DB, $ku, $ch, $money);
                    if ($q) return $q;
                    $nextQueue[] = $ku;
                }
            }
            $queue = $nextQueue;
            $depth++;
        }
        return null;
    }


    static private function pickOne($DB, $uid, $ch, $money){
        // 客户省份（一次取）
        static $userProv = null;
        if ($userProv === null) {
            $userProv = function_exists('_mapay_user_province') ? _mapay_user_province() : '';
        }

        $sql = "SELECT * FROM pay_qrcode WHERE uid=:uid AND status=1";
        $params = ['":uid'=>$uid];

        if ($ch !== null) {
            $sql .= " AND channel=:ch";
            $params['":ch'] = $ch;
        }

        $sql .= " AND (min_amount = 0 OR min_amount <= :m1)";
        $params['":m1'] = $money;
        $sql .= " AND (max_amount = 0 OR max_amount >= :m2)";
        $params['":m2'] = $money;
        $sql .= " AND (day_limit = 0 OR today_count < day_limit)";
        $sql .= " AND (day_max_amount = 0 OR today_amount + :m3 <= day_max_amount)";
        $params['":m3'] = $money;

        $cands = $DB->getAll($sql, $params);
        if (!$cands) return null;

        // 1. 客户省份已知 → 优先匹配（region_province 或 bind_province）
        if ($userProv !== '') {
            $matched = [];
            foreach ($cands as $c) {
                $rp = trim($c['region_province'] ?? '');
                $bp = trim($c['bind_province'] ?? '');
                if ($rp === $userProv || $bp === $userProv) $matched[] = $c;
            }
            if (!empty($matched)) $cands = $matched;
        }

        // 2. 单个直接返回
        if (count($cands) === 1) return $cands[0];

        // 3. 多个候选 → 按 weight 加权随机
        $total = 0;
        foreach ($cands as $c) {
            $w = (int)($c['weight'] ?? 100);
            if ($w < 1) $w = 1;
            $total += $w;
        }
        if ($total > 0) {
            $roll = mt_rand(1, $total);
            $acc = 0;
            foreach ($cands as $c) {
                $w = (int)($c['weight'] ?? 100);
                if ($w < 1) $w = 1;
                $acc += $w;
                if ($roll <= $acc) return $c;
            }
        }

        // 兜底：use_count 最少
        usort($cands, function($a,$b){ return $a['use_count'] - $b['use_count']; });
        return $cands[0];
    }
    // __WEIGHT_PATCH_END__
    static public function pickByIds($DB, $ids, $money){
        // 供路由使用：按指定 id 列表选（含金额/日限额过滤）
        if (empty($ids)) return null;
        $in = implode(',', array_map('intval', $ids));
        return $DB->getRow("SELECT * FROM pay_qrcode WHERE id IN ($in) AND status=1
            AND (min_amount=0 OR min_amount<=:m1) AND (max_amount=0 OR max_amount>=:m2)
            AND (day_limit=0 OR today_count<day_limit)
            AND (day_max_amount=0 OR today_amount+:m3<=day_max_amount)
            ORDER BY use_count ASC LIMIT 1",
            ['":m1'=>$money, '":m2'=>$money, '":m3'=>$money]);
    }
    static public function pickByWeight($DB, $ids, $money){
        // 供路由使用：按指定 id 列表 + 权重随机
        if (empty($ids)) return null;
        $in = implode(',', array_map('intval', $ids));
        $cands = $DB->getAll("SELECT * FROM pay_qrcode WHERE id IN ($in) AND status=1
            AND (min_amount=0 OR min_amount<=:m1) AND (max_amount=0 OR max_amount>=:m2)
            AND (day_limit=0 OR today_count<day_limit)
            AND (day_max_amount=0 OR today_amount+:m3<=day_max_amount)",
            ['":m1'=>$money, '":m2'=>$money, '":m3'=>$money]);
        if (!$cands) return null;
        if (count($cands)===1) return $cands[0];
        $total = 0;
        foreach ($cands as $c){ $w=(int)($c['weight'] ?? 100); if($w<1)$w=1; $total+=$w; }
        if ($total>0){
            $roll = mt_rand(1,$total); $acc=0;
            foreach ($cands as $c){ $w=(int)($c['weight'] ?? 100); if($w<1)$w=1; $acc+=$w; if($roll<=$acc)return $c; }
        }
        return $cands[0];
    }
    // __WEIGHT_PATCH_END__
    static public function pickByRoute($DB, $uid, $ch, $money){
        // 按 pay_qrcode_route 规则选码
        static $routeLoaded = null;
        if ($routeLoaded === null) {
            $routeLoaded = [];
            if ($DB->getColumn("SHOW TABLES LIKE 'pay_qrcode_route'")) {
                $routeLoaded = $DB->getAll("SELECT * FROM pay_qrcode_route WHERE uid=:u AND status=1 ORDER BY priority ASC, id ASC", ['":u'=>$uid]) ?: [];
            }
        }
        if (!$routeLoaded) return null;

        // 取客户省份（一次）
        $userProv = function_exists('_mapay_user_province') ? _mapay_user_province() : '';

        foreach ($routeLoaded as $rule) {
            $mv = json_decode($rule['match_value'], true) ?: [];
            $hit = false;
            switch ($rule['match_type']) {
                case 'province':
                    if ($userProv !== '' && in_array($userProv, $mv['provinces'] ?? [])) $hit = true;
                    break;
                case 'city':
                    // 城市匹配暂用 province 兜底
                    break;
                case 'weight':
                    $hit = true; // 权重规则无条件命中
                    break;
                case 'all':
                    $hit = true;
                    break;
            }
            if ($hit) {
                $ids = $mv['qrcode_ids'] ?? [];
                if (!$ids) return null;
                if (($rule['match_type'] ?? '') === 'weight' || count($ids) > 1) {
                    return self::pickByWeight($DB, $ids, $money);
                }
                return self::pickByIds($DB, $ids, $money);
            }
        }
        return null;
    }
    // __WEIGHT_PATCH_END__
    static public function pickWithRouteOrChildren($DB, $uid, $ch, $money){
        // 优先路由规则 → 无则走原逻辑
        $r = self::pickByRoute($DB, $uid, $ch, $money);
        if ($r) return $r;
        return self::pickWithChildren($DB, $uid, $ch, $money);
    }
    // __WEIGHT_PATCH_END__
}
