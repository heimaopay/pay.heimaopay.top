<?php
include("../includes/common.php");
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$uid = (int)$userrow['uid'];

function gdSB($DB, $root, $max=3) {
    $r=[]; $q=[['u'=>$root,'d'=>1]];
    while ($q) {
        $c = array_shift($q);
        if ($c['d'] >= $max) continue;
        foreach ($DB->getAll("SELECT uid FROM pay_user WHERE upid=:u", [':u'=>$c['u']]) as $k) {
            $r[] = (int)$k['uid'];
            $q[] = ['u'=>(int)$k['uid'], 'd'=>$c['d']+1];
        }
    }
    return $r;
}
$desc = gdSB($DB, $uid);

// POST：软删除某批次
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $act = $_POST['act'] ?? '';
    $targetUid = (int)($_POST['uid'] ?? 0);
    $batchId = trim($_POST['batch_id'] ?? '');
    if ($act === 'soft_del') {
        if (!in_array($targetUid, $desc, true)) exit(json_encode(['code'=>-1,'msg'=>'无权']));
        $DB->exec("UPDATE pay_alipay_bill SET is_deleted=1, deleted_by=?, deleted_at=NOW() WHERE uid=? AND batch_id=? AND is_deleted=0",
            [$uid, $targetUid, $batchId]);
        exit(json_encode(['code'=>1, 'msg'=>'已标记删除（可恢复）']));
    }
    if ($act === 'restore') {
        if (!in_array($targetUid, $desc, true)) exit(json_encode(['code'=>-1,'msg'=>'无权']));
        $DB->exec("UPDATE pay_alipay_bill SET is_deleted=0, deleted_by=0, deleted_at=NULL WHERE uid=? AND batch_id=? AND is_deleted=1",
            [$targetUid, $batchId]);
        exit(json_encode(['code'=>1, 'msg'=>'已恢复']));
    }
    exit(json_encode(['code'=>-1, 'msg'=>'未知操作']));
}

$tab = $_GET['tab'] ?? 'active'; // active | deleted
$showDeleted = ($tab === 'deleted');
$title='下级账单';
include './head.php';
?>
<style>
.sb-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;}
table.sb{width:100%;border-collapse:collapse;font-size:13px;}
table.sb th,table.sb td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left;}
table.sb th{background:#f7fafd;color:#555;font-weight:600;}
.b-xs{padding:4px 12px;font-size:12px;border-radius:6px;text-decoration:none;display:inline-block;margin-right:4px;font-weight:600;border:none;cursor:pointer;color:#fff;}
.b-blue{background:#1677ff;}
.b-green{background:#07c160;}
.b-red{background:#e74c3c;}
.b-gray{background:#6b7280;}
.tabs a{padding:8px 18px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:600;margin-right:8px;background:#f1f5f9;color:#333;}
.tabs a.on{background:#1677ff;color:#fff;}
</style>
<div id="content" class="app-content" role="main">
<div class="app-content-body">
<div class="bg-light lter b-b wrapper-md"><h1 class="m-n font-thin h3"><i class="fa fa-file-text-o"></i> 下级账单核对</h1></div>
<div class="wrapper-md">

  <?php if (!$desc): ?>
    <div class="sb-card" style="text-align:center;padding:60px;color:#999;">
      <div style="font-size:48px;opacity:.4;">📭</div>
      <div style="margin-top:12px;">暂无下级商户</div>
    </div>
  <?php else: ?>
    <div class="sb-card" style="padding:14px;">
      <div class="tabs">
        <a href="?tab=active" class="<?php echo !$showDeleted?'on':'';?>">📋 待核对</a>
        <a href="?tab=deleted" class="<?php echo $showDeleted?'on':'';?>">🗑 已删除</a>
      </div>
    </div>
    <div class="sb-card">
      <h4 style="margin-top:0;"><?php echo $showDeleted?'已删除批次（可恢复）':'下级上传的账单批次';?></h4>
      <?php
      $in = implode(',', array_map('intval', $desc));
      $deletedFlag = $showDeleted ? 1 : 0;
      $batches = $DB->getAll("SELECT b.uid, b.batch_id, COUNT(*) AS cnt, MIN(b.addtime) AS t, SUM(b.amount) AS amt, MAX(b.deleted_at) AS dt
          FROM pay_alipay_bill b WHERE b.uid IN ($in) AND b.is_deleted={$deletedFlag}
          GROUP BY b.uid, b.batch_id ORDER BY t DESC LIMIT 200");
      ?>
      <?php if (!$batches): ?>
        <div style="text-align:center;padding:40px;color:#999;">暂无记录</div>
      <?php else: ?>
      <table class="sb">
        <thead><tr>
          <th>下级UID</th><th>账号</th><th>批次号</th><th>条数</th><th>金额合计</th>
          <th><?php echo $showDeleted?'删除时间':'上传时间';?></th>
          <th>操作</th>
        </tr></thead>
        <tbody>
        <?php foreach ($batches as $b):
          $u2 = $DB->getRow("SELECT username FROM pay_user WHERE uid=?", [$b['uid']]);
        ?>
          <tr>
            <td><b><?php echo $b['uid'];?></b></td>
            <td><?php echo htmlspecialchars($u2['username'] ?? '—');?></td>
            <td><code><?php echo htmlspecialchars($b['batch_id']);?></code></td>
            <td><?php echo $b['cnt'];?> 条</td>
            <td><b style="color:#27ae60;">¥<?php echo number_format((float)$b['amt'],2);?></b></td>
            <td><?php echo $showDeleted ? ($b['dt'] ?: '—') : $b['t'];?></td>
            <td>
              <a class="b-xs b-blue" href="./bill_detail.php?uid=<?php echo $b['uid'];?>&batch_id=<?php echo urlencode($b['batch_id']);?>">明细</a>
              <a class="b-xs b-green" href="./bill_reconcile.php?uid=<?php echo $b['uid'];?>">对账</a>
              <?php if (!$showDeleted): ?>
                <button class="b-xs b-red" onclick="softDel(<?php echo $b['uid'];?>,'<?php echo htmlspecialchars($b['batch_id']);?>')">🗑 核对完删除</button>
              <?php else: ?>
                <button class="b-xs b-gray" onclick="restore(<?php echo $b['uid'];?>,'<?php echo htmlspecialchars($b['batch_id']);?>')">↩ 恢复</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>
</div>
</div>
<script>
function post(data){
  var fd = new FormData();
  for (var k in data) fd.append(k, data[k]);
  return fetch('./sub_bills.php', {method:'POST', body:fd}).then(r=>r.json());
}
function softDel(uid, batch) {
  if (!confirm('确定标记该批次为「已删除」？\n\n数据不会真删，在「已删除」页可恢复。')) return;
  post({act:'soft_del', uid:uid, batch_id:batch}).then(d=>{
    alert(d.msg); if (d.code===1) location.reload();
  });
}
function restore(uid, batch) {
  if (!confirm('恢复该批次？')) return;
  post({act:'restore', uid:uid, batch_id:batch}).then(d=>{
    alert(d.msg); if (d.code===1) location.reload();
  });
}
</script>
<?php include './foot.php'; ?>