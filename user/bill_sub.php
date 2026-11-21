<?php
$is_defend = true;
include("../includes/common.php");
if($islogin2 != 1) exit("<script>location.href='./login.php';</script>");
$uid = (int)$userrow['uid'];

function getDesc2($DB, $root, $max = 3) {
    $r = []; $q = [['u'=>$root,'d'=>1]];
    while ($q) {
        $c = array_shift($q);
        if ($c['d'] >= $max) continue;
        foreach ($DB->getAll("SELECT uid FROM pay_user WHERE upid=:u", [':u'=>$c['u']]) as $k) {
            $r[] = (int)$k['uid'];
            $q[] = ['u'=>(int)$k['uid'],'d'=>$c['d']+1];
        }
    }
    return $r;
}
$desc = getDesc2($DB, $uid);
$allUids = array_merge([$uid], $desc);

$period = $_GET['period'] ?? 'today';
$where = '';
switch ($period) {
    case 'today': $where = "AND DATE(addtime)=CURDATE()"; break;
    case 'week':  $where = "AND addtime >= DATE_SUB(NOW(), INTERVAL 7 DAY)"; break;
    case 'month': $where = "AND DATE_FORMAT(addtime,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')"; break;
    case 'all':   $where = ""; break;
}

// 自己收益
$myReceived = (float)$DB->getColumn("SELECT COALESCE(SUM(realmoney),0) FROM pay_order WHERE uid=:u AND status=1 $where", [':u'=>$uid]);
$myCnt = (int)$DB->getColumn("SELECT COUNT(*) FROM pay_order WHERE uid=:u AND status=1 $where", [':u'=>$uid]);

// 下级代收（码owner是下级）
$in = implode(',', array_map('intval', $desc ?: [0]));
$subRecv = 0; $subCnt = 0;
if ($desc) {
    $subRecv = (float)$DB->getColumn("SELECT COALESCE(SUM(o.realmoney),0) FROM pay_order o WHERE o.status=1 $where AND JSON_UNQUOTE(JSON_EXTRACT(o.ext,'$.qrcode_uid')) IN ($in)");
    $subCnt = (int)$DB->getColumn("SELECT COUNT(*) FROM pay_order o WHERE o.status=1 $where AND JSON_UNQUOTE(JSON_EXTRACT(o.ext,'$.qrcode_uid')) IN ($in)");
}

// 我给下级划款 / 我收到的分成（查 pay_record）
$periodWhere = '';
switch ($period) {
    case 'today': $periodWhere = "AND DATE(date)=CURDATE()"; break;
    case 'week':  $periodWhere = "AND date >= DATE_SUB(NOW(), INTERVAL 7 DAY)"; break;
    case 'month': $periodWhere = "AND DATE_FORMAT(date,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')"; break;
    case 'all':   $periodWhere = ""; break;
}
$myCommIn = (float)$DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pay_record WHERE uid=:u AND type LIKE '下级[%]分成%' $periodWhere", [':u'=>$uid]);
$myToSub  = (float)$DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pay_record WHERE uid=:u AND type LIKE '划款给下级%' $periodWhere", [':u'=>$uid]);

$title = '对账中心';
include './head.php';
?>
<style>
.rp{background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:18px;}
.rp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:20px;}
.rp-num{background:#fff;border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.05);text-align:center;}
.rp-num .lbl{font-size:13px;color:#888;margin-bottom:8px;}
.rp-num .val{font-size:24px;font-weight:800;color:#1677ff;}
.rp-num .val.green{color:#07c160;}
.rp-num .val.red{color:#e74c3c;}
.tabs a{padding:8px 18px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:600;margin-right:8px;background:#f1f5f9;color:#333;}
.tabs a.on{background:#1677ff;color:#fff;}
table.det{width:100%;border-collapse:collapse;font-size:13px;}
table.det th,table.det td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left;}
table.det th{background:#f7fafd;color:#555;font-weight:600;}
</style>
<div id="content" class="app-content" role="main">
<div class="app-content-body">
<div class="bg-light lter b-b wrapper-md"><h1 class="m-n font-thin h3"><i class="fa fa-balance-scale"></i> 对账中心</h1></div>
<div class="wrapper-md">

  <div class="rp" style="padding:14px;">
    <div class="tabs">
      <a href="?period=today" class="<?php echo $period==='today'?'on':'';?>">今日</a>
      <a href="?period=week"  class="<?php echo $period==='week'?'on':'';?>">近 7 天</a>
      <a href="?period=month" class="<?php echo $period==='month'?'on':'';?>">本月</a>
      <a href="?period=all"   class="<?php echo $period==='all'?'on':'';?>">全部</a>
    </div>
  </div>

  <div class="rp-grid">
    <div class="rp-num"><div class="lbl">我的收款</div><div class="val">¥<?php echo number_format($myReceived,2);?></div><div style="font-size:12px;color:#999;margin-top:6px;"><?php echo $myCnt;?> 笔</div></div>
    <div class="rp-num"><div class="lbl">下级代收</div><div class="val">¥<?php echo number_format($subRecv,2);?></div><div style="font-size:12px;color:#999;margin-top:6px;"><?php echo $subCnt;?> 笔</div></div>
    <div class="rp-num"><div class="lbl">下级分润给我</div><div class="val green">+¥<?php echo number_format($myCommIn,2);?></div></div>
    <div class="rp-num"><div class="lbl">我给下级划款</div><div class="val red">-¥<?php echo number_format($myToSub,2);?></div></div>
  </div>

  <div class="rp">
    <h4 style="margin-top:0;">下级明细</h4>
    <?php if (!$desc): ?>
      <div style="text-align:center;padding:30px;color:#999;">暂无下级</div>
    <?php else: ?>
    <table class="det">
      <thead><tr>
        <th>UID</th><th>账号</th><th>当前余额</th><th>分润率</th><th>收款笔数</th><th>收款金额</th><th>已分成给我</th>
      </tr></thead>
      <tbody>
      <?php foreach ($desc as $suid):
        $u2 = $DB->getRow("SELECT username, money, rate, pay, status FROM pay_user WHERE uid=:u", [':u'=>$suid]);
        if (!$u2) continue;
        $sc = (int)$DB->getColumn("SELECT COUNT(*) FROM pay_order o WHERE o.status=1 $where AND JSON_UNQUOTE(JSON_EXTRACT(o.ext,'$.qrcode_uid'))={$suid}");
        $sm = (float)$DB->getColumn("SELECT COALESCE(SUM(o.realmoney),0) FROM pay_order o WHERE o.status=1 $where AND JSON_UNQUOTE(JSON_EXTRACT(o.ext,'$.qrcode_uid'))={$suid}");
        $comm = (float)$DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pay_record WHERE uid=:u AND type LIKE '下级[%]分成%' $periodWhere", [':u'=>$uid]);
      ?>
        <tr>
          <td><b><?php echo $suid;?></b></td>
          <td><?php echo htmlspecialchars($u2['username'] ?: '—');?></td>
          <td>¥<?php echo number_format((float)$u2['money'],2);?></td>
          <td><b style="color:#e74c3c;"><?php echo (float)$u2['rate'];?>%</b></td>
          <td><?php echo $sc;?></td>
          <td>¥<?php echo number_format($sm,2);?></td>
          <td><b style="color:#07c160;">+¥<?php echo number_format(round($sm*(float)$u2['rate']/100,2),2);?></b></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>
</div>
</div>
<?php include './foot.php'; ?>
