<?php
include("../includes/common.php");
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title='对账结果';
include './head.php';

$uid = (int)$userrow['uid'];
$viewUid = (int)($_GET['uid'] ?? $uid);

function _isDescRec($DB, $root, $target, $max=3) {
    if ($root === $target) return true;
    $cur = $target;
    for ($i=0; $i<$max; $i++) {
        $up = (int)$DB->getColumn("SELECT upid FROM pay_user WHERE uid=:u", [':u'=>$cur]);
        if ($up === 0) return false;
        if ($up === $root) return true;
        $cur = $up;
    }
    return false;
}
if (!_isDescRec($DB, $uid, $viewUid)) {
    exit('<div style="padding:40px;text-align:center;color:#c00;">无权查看该对账</div>');
}

$start = $_GET['starttime'] ?? date('Y-m-d', strtotime('-7 days'));
$end   = $_GET['endtime']   ?? date('Y-m-d');

$sysOrders = $DB->getAll(
    "SELECT trade_no, realmoney, addtime, endtime FROM pay_order
     WHERE uid=? AND status=1
       AND addtime>='$start 00:00:00' AND addtime<='$end 23:59:59'
     ORDER BY addtime ASC", [$viewUid]);

$bills = $DB->getAll(
    "SELECT id, trade_time, amount, counterparty, alipay_trade_no, merchant_trade_no, match_status, matched_trade_no
     FROM pay_alipay_bill
     WHERE uid=? AND direction LIKE '%收入%'
       AND trade_time>='$start 00:00:00' AND trade_time<='$end 23:59:59'
     ORDER BY trade_time ASC", [$viewUid]);

$matched = []; $sysOnly = []; $billOnly = []; $usedBillIds = [];
foreach ($sysOrders as $o) {
    $found = false;
    foreach ($bills as $b) {
        if (in_array($b['id'], $usedBillIds)) continue;
        if (abs($b['amount'] - $o['realmoney']) < 0.01
            && abs(strtotime($b['trade_time']) - strtotime($o['addtime'])) < 600) {
            $matched[] = ['order'=>$o, 'bill'=>$b];
            $usedBillIds[] = $b['id'];
            $DB->exec("UPDATE pay_alipay_bill SET match_status=1, matched_trade_no=? WHERE id=?", [$o['trade_no'], $b['id']]);
            $found = true; break;
        }
    }
    if (!$found) $sysOnly[] = $o;
}
foreach ($bills as $b) if (!in_array($b['id'], $usedBillIds)) $billOnly[] = $b;

$matchCount = count($matched);
$sysTotal = array_sum(array_column($sysOrders, 'realmoney'));
$billTotal = array_sum(array_column($bills, 'amount'));
$owner = $DB->getRow("SELECT username FROM pay_user WHERE uid=?", [$viewUid]);
?>
<style>
.stat-row{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}
.stat-card{flex:1;min-width:150px;background:#fff;border-radius:8px;padding:16px;box-shadow:0 1px 4px rgba(0,0,0,.05)}
.stat-card .lbl{color:#999;font-size:12px}
.stat-card .val{font-size:20px;font-weight:bold;margin-top:6px}
table{background:#fff;width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
th{background:#fafbfc;color:#666;font-weight:600}
</style>
<div id="content" class="app-content" role="main">
  <div class="app-content-body">
    <div class="bg-light lter b-b wrapper-md"><h1 class="m-n font-thin h3">对账结果</h1></div>
    <div class="wrapper-md control">
      <div class="alert alert-info">
        归属：<b><?php echo $viewUid === $uid ? '我自己' : '下级 '.$viewUid.' ('.htmlspecialchars($owner['username'] ?? '').')'; ?></b>
      </div>
      <form method="GET" class="form-inline" style="margin-bottom:16px;background:#fff;padding:16px;border-radius:8px;">
        <input type="hidden" name="uid" value="<?php echo $viewUid;?>">
        <label>时间范围：</label>
        <input type="date" name="starttime" value="<?php echo htmlspecialchars($start); ?>" class="form-control">
        <span>→</span>
        <input type="date" name="endtime" value="<?php echo htmlspecialchars($end); ?>" class="form-control">
        <button class="btn btn-primary" type="submit">重新对账</button>
      </form>
      <div class="stat-row">
        <div class="stat-card"><div class="lbl">系统订单</div><div class="val"><?php echo count($sysOrders); ?> 笔 / ¥<?php echo number_format($sysTotal, 2); ?></div></div>
        <div class="stat-card"><div class="lbl">账单</div><div class="val"><?php echo count($bills); ?> 笔 / ¥<?php echo number_format($billTotal, 2); ?></div></div>
        <div class="stat-card"><div class="lbl">✅ 匹配</div><div class="val" style="color:#27ae60;"><?php echo $matchCount; ?> 笔</div></div>
        <div class="stat-card"><div class="lbl">⚠️ 系统独有</div><div class="val" style="color:#f39c12;"><?php echo count($sysOnly); ?> 笔</div></div>
        <div class="stat-card"><div class="lbl">❌ 账单独有</div><div class="val" style="color:#e74c3c;"><?php echo count($billOnly); ?> 笔</div></div>
      </div>
      <h3>⚠️ 系统独有（<?php echo count($sysOnly); ?> 笔）</h3>
      <p style="color:#666;font-size:13px;">系统显示已支付，账单里没找到记录。</p>
      <table><thead><tr><th>订单号</th><th>金额</th><th>下单时间</th></tr></thead><tbody>
        <?php if ($sysOnly): foreach ($sysOnly as $o): ?>
        <tr><td><code><?php echo htmlspecialchars($o['trade_no']); ?></code></td>
        <td><b style="color:#e74c3c;">¥<?php echo number_format($o['realmoney'], 2); ?></b></td>
        <td><?php echo $o['addtime']; ?></td></tr>
        <?php endforeach; else: ?>
        <tr><td colspan="3" style="text-align:center;color:#999;padding:30px;">无差异 ✅</td></tr>
        <?php endif; ?>
      </tbody></table>
      <h3 style="margin-top:30px;">❌ 账单独有（<?php echo count($billOnly); ?> 笔）</h3>
      <p style="color:#666;font-size:13px;">账单里有，系统没匹配到订单。</p>
      <table><thead><tr><th>到账时间</th><th>金额</th><th>对方</th><th>商品说明</th><th>交易号</th></tr></thead><tbody>
        <?php if ($billOnly): foreach ($billOnly as $b): ?>
        <tr><td><?php echo $b['trade_time']; ?></td>
        <td><b style="color:#27ae60;">¥<?php echo number_format($b['amount'], 2); ?></b></td>
        <td><?php echo htmlspecialchars($b['counterparty']); ?></td>
        <td><?php echo htmlspecialchars($b['merchant_trade_no'] ?: $b['alipay_trade_no']); ?></td>
        <td><code style="font-size:11px;"><?php echo htmlspecialchars($b['alipay_trade_no']); ?></code></td></tr>
        <?php endforeach; else: ?>
        <tr><td colspan="5" style="text-align:center;color:#999;padding:30px;">无差异 ✅</td></tr>
        <?php endif; ?>
      </tbody></table>
    </div>
  </div>
</div>
</body>
</html>