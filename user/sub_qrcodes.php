<?php
$is_defend = true;
include("../includes/common.php");
if($islogin2 != 1) exit("<script>location.href='./login.php';</script>");
$uid = (int)$userrow['uid'];

function getDesc($DB, $root, $max = 3) {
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
$desc = getDesc($DB, $uid);
$allUids = array_merge([$uid], $desc);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $act = $_POST['act'] ?? '';
    if ($act === 'toggle') {
        $qid = (int)$_POST['qid'];
        $st = (int)$_POST['status'];
        $owner = (int)$DB->getColumn("SELECT uid FROM pay_qrcode WHERE id=:id", [':id'=>$qid]);
        if (!in_array($owner, $allUids, true)) exit(json_encode(['code'=>-1,'msg'=>'无权']));
        $DB->exec("UPDATE pay_qrcode SET status=:s WHERE id=:id", [':s'=>$st, ':id'=>$qid]);
        exit(json_encode(['code'=>1,'msg'=>'已'.($st?'开启':'关闭')]));
    }
    exit(json_encode(['code'=>-1,'msg'=>'未知']));
}

$in = implode(',', array_map('intval', $allUids));
$qrs = $DB->getAll("SELECT q.id,q.uid,q.channel,q.status,q.remark,q.today_count,q.today_amount,q.use_count,q.mail_to,q.mail_enabled,q.qrcode_content,q.qrcode_img, u.username FROM pay_qrcode q LEFT JOIN pay_user u ON q.uid=u.uid WHERE q.uid IN ($in) ORDER BY q.uid, q.id");
$title = '下级收款码';
include './head.php';
?>
<style>
.qc-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:20px;}
table.qc{width:100%;border-collapse:collapse;font-size:13px;}
table.qc th,table.qc td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left;vertical-align:middle;}
table.qc th{background:#f7fafd;color:#555;font-weight:600;}
.tag{display:inline-block;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;}
.on{background:#d9f7be;color:#389e0d;}
.off{background:#fff1f0;color:#cf1322;}
.b-xs{padding:5px 14px;font-size:12px;border-radius:6px;border:none;cursor:pointer;font-weight:700;}
.b-on{background:#07c160;color:#fff;}
.b-off{background:#e74c3c;color:#fff;}
</style>
<div id="content" class="app-content" role="main">
<div class="app-content-body">
<div class="bg-light lter b-b wrapper-md"><h1 class="m-n font-thin h3"><i class="fa fa-qrcode"></i> 下级收款码管理</h1></div>
<div class="wrapper-md">
  <div class="qc-card">
    <div style="color:#555;font-size:14px;margin-bottom:14px;">
      共 <b><?php echo count($qrs);?></b> 个收款码（含自己 + 全部下级）
    </div>
    <?php if (!$qrs): ?>
      <div style="text-align:center;padding:40px;color:#999;">暂无收款码</div>
    <?php else: ?>
    <table class="qc">
      <thead><tr>
        <th>ID</th><th>码图</th><th>Owner</th><th>渠道</th><th>备注</th><th>状态</th><th>今日笔数</th><th>今日金额</th><th>总笔数</th><th>邮件</th><th>操作</th>
      </tr></thead>
      <tbody>
      <?php foreach ($qrs as $q):
        $isMine = ((int)$q['uid'] === $uid);
      ?>
        <tr>
          <td><b><?php echo $q['id'];?></b></td>
          <td><img src="<?php echo $q['qrcode_img'] ? ('/'.ltrim($q['qrcode_img'],'/')) : ('https://api.qrserver.com/v1/create-qr-code/?size=60x60&data='.urlencode($q['qrcode_content'] ?: 'EMPTY'));?>" style="width:50px;height:50px;border:1px solid #eee;border-radius:4px;"></td>
          <td>
            <?php if ($isMine): ?>
              <span style="color:#1677ff;font-weight:700;">我 <?php echo $q['uid'];?></span>
            <?php else: ?>
              <span style="color:#888;">下级 <?php echo $q['uid'];?></span><br>
              <small><?php echo htmlspecialchars($q['username'] ?: '—');?></small>
            <?php endif; ?>
          </td>
          <td><code style="font-size:11px;"><?php echo htmlspecialchars($q['channel']);?></code></td>
          <td><?php echo htmlspecialchars($q['remark'] ?: '—');?></td>
          <td>
            <?php if ((int)$q['status'] === 1): ?>
              <span class="tag on">✅ 启用</span>
            <?php else: ?>
              <span class="tag off">⛔ 停用</span>
            <?php endif; ?>
          </td>
          <td><?php echo (int)$q['today_count'];?></td>
          <td>¥<?php echo number_format((float)$q['today_amount'], 2);?></td>
          <td><?php echo (int)$q['use_count'];?></td>
          <td><?php echo (int)$q['mail_enabled']===1 ? htmlspecialchars($q['mail_to']) : '—';?></td>
          <td>
            <?php if ((int)$q['status'] === 1): ?>
              <button class="b-xs b-off" onclick="tg(<?php echo $q['id'];?>, 0)">停用</button>
          <td><img src="<?php echo $q['qrcode_img'] ? ('/'.ltrim($q['qrcode_img'],'/')) : ('https://api.qrserver.com/v1/create-qr-code/?size=60x60&data='.urlencode($q['qrcode_content'] ?: 'EMPTY'));?>" style="width:50px;height:50px;border:1px solid #eee;border-radius:4px;"></td>
            <?php else: ?>
              <button class="b-xs b-on" onclick="tg(<?php echo $q['id'];?>, 1)">启用</button>
          <td><img src="<?php echo $q['qrcode_img'] ? ('/'.ltrim($q['qrcode_img'],'/')) : ('https://api.qrserver.com/v1/create-qr-code/?size=60x60&data='.urlencode($q['qrcode_content'] ?: 'EMPTY'));?>" style="width:50px;height:50px;border:1px solid #eee;border-radius:4px;"></td>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
</div>
</div>
<script>
function tg(qid, st) {
  var fd = new FormData();
  fd.append('act','toggle'); fd.append('qid',qid); fd.append('status',st);
  fetch('./sub_qrcodes.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
    alert(d.msg); if(d.code===1) location.reload();
  });
}
</script>
<?php include './foot.php'; ?>
