<?php
// Select a Schedule Mixer (job card) + pack weight for Production (Module_BiscuitPacking).
// PHP7 / mysqli version of the old PHP5 page; same shell as Form_DailyJobCard_LoadDailyJobs.php.
session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
	exit;
}

include("config.inc.php");
include("function.inc.php");
include("Functions_UserAccess.php");
include("Functions_ProductionJobCard.php");
include_once("Functions_DailyJob.php");
include_once("Functions_DPProduction.php");

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}
$PRODDIV = proddiv_boot($connection, array());

// The page belongs to the module: with it off the user is sent back to the menu.
if (function_exists('getCompanyConditionsvalue') &&
	getCompanyConditionsvalue('Module_BiscuitPacking', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) != 1) {
	header("location:menu.php");
	exit;
}

// Same access check as the Production form that opens this list
$prodModeSel = prod_mode();
if ($prodModeSel === 'SEMI') $sub_result = getformdetails(proddiv_form('SemiProduction'), $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
else $sub_result = getformdetails(proddiv_form('Production'), $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
$row_login = mysqli_fetch_row($sub_result);
$loginaccess = $row_login[7];
if ($loginaccess == '' or $loginaccess == 0) {
	header("location:menu.php");
	exit;
}

$FieldArray = array();
$ButtonArray = array();
$FieldArray['title']['FieldLabel'] = 'Select Schedule Mixer';
$FieldArray['search']['FieldLabel'] = 'Search';
$FieldArray['close']['FieldLabel'] = 'Close';
$ui = initFormLanguageUI('Production', $_SESSION['dbLabel'], $connection, $FieldArray, $ButtonArray);

// ---- filters / paging (same query-string convention as the other lists)
$q = isset($_GET['q']) && is_string($_GET['q']) ? substr(trim($_GET['q']), 0, 100) : '';
$perpage = isset($_GET['perpage']) ? (int)$_GET['perpage'] : 25;
if (!in_array($perpage, array(25, 50, 100), true)) $perpage = 25;
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$offset = min(1000000, ($page - 1) * $perpage);
$isDate = function ($v) { return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v); };
$from = isset($_GET['from']) && $isDate($_GET['from']) ? $_GET['from'] : date('Y-01-01');
$to = isset($_GET['to']) && $isDate($_GET['to']) ? $_GET['to'] : date('Y-m-d');
$like = $q !== '' ? dj_s($connection, '%' . $q . '%') : '';

// Mixes that have a pack weight and are not yet used by a posted production; the ones already in a pending production are flagged (*) and not selectable.
$sql = "SELECT DISTINCT scmixer.Scmixer_id AS id, scmixer.Scmixer_Date AS dt, scmixer.ItemCode AS item, items.Item_Description AS descr,
	scmixer.Scmixer_reference AS ref, ifNull(scmixer.isLinked_Scmixer,0) AS islinked, scmixer.isLinkedCount_Scmixer AS linkedcount,
	scmixer.Scmixer_size AS size, scmixer.Scmixer_shift AS shift, scmixer.Scmixer_NbOfMixing AS nbmix, scmixer.projectCode AS project,
	SFPackWeightdt.SFPackWeight_id AS packid, SFPackWeightdt.FinishedItemCode AS fg, ifnull(temp_ScmixerProduction.id,-1) AS tempid
	FROM scmixer
	INNER JOIN items ON items.Item_Code = scmixer.ItemCode
	INNER JOIN SFPackWeightdt ON SFPackWeightdt.Relateddt_SMId = scmixer.Scmixer_id
	LEFT JOIN ScmixerProduction ON ScmixerProduction.scmixer_id = scmixer.Scmixer_id AND ScmixerProduction.SFPackWeight_Id = SFPackWeightdt.SFPackWeight_id
	LEFT JOIN temp_ScmixerProduction ON temp_ScmixerProduction.scmixer_id = scmixer.Scmixer_id AND temp_ScmixerProduction.SFPackWeight_Id = SFPackWeightdt.SFPackWeight_id
	WHERE ScmixerProduction.id IS NULL
	AND scmixer.Scmixer_Date BETWEEN " . dj_s($connection, $from . ' 00:00:00') . " AND " . dj_s($connection, $to . ' 23:59:59') .
	($like !== '' ? " AND (scmixer.Scmixer_reference LIKE $like OR scmixer.ItemCode LIKE $like OR items.Item_Description LIKE $like OR SFPackWeightdt.FinishedItemCode LIKE $like)" : '') .
	" ORDER BY scmixer.Scmixer_Date DESC, scmixer.Scmixer_id DESC LIMIT $offset," . ($perpage + 1);
$rows = dj_rows($connection, $sql);
$sqlErr = !$rows ? mysqli_error($connection) : '';
$hasNext = count($rows) > $perpage;
if ($hasNext) array_pop($rows);
$base = 'Form_LoadJobCardByPack.php?' . http_build_query(array('q' => $q, 'perpage' => $perpage, 'from' => $from, 'to' => $to, 'prodmode' => $prodModeSel, 'proddivision' => $PRODDIV));
dj_page_head(dj_l('title'));
?>
<body dir="<?php echo dj_h($ui['dir']); ?>" class="<?php echo dj_h($ui['body_class']); ?>"><?php echo proddiv_js(); ?>
<div class="<?php echo dj_h($ui['container_class']); ?> form-rtl-page" dir="<?php echo dj_h($ui['dir']); ?>">
<form method="get" action="Form_LoadJobCardByPack.php">
  <input type="hidden" name="prodmode" value="<?php echo dj_h($prodModeSel); ?>">
  <div class="topbar">
    <div class="topbar-title"><div class="icon-wrap"><i class="fa fa-list"></i></div><span><?php echo dj_lh('title'); ?></span></div>
    <div class="topbar-center">
      <input type="search" name="q" class="topbar-search" value="<?php echo dj_h($q); ?>" autocomplete="off" placeholder="<?php echo dj_lh('search'); ?>">
      <input type="date" name="from" class="topbar-search" style="max-width:150px" value="<?php echo dj_h($from); ?>" title="From">
      <input type="date" name="to" class="topbar-search" style="max-width:150px" value="<?php echo dj_h($to); ?>" title="To">
      <select name="perpage" class="topbar-select" onchange="this.form.submit()">
        <?php foreach (array(25, 50, 100) as $n): ?><option value="<?php echo $n; ?>"<?php echo $perpage === $n ? ' selected' : ''; ?>><?php echo $n; ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn-top btn-top-system"><i class="fa fa-search"></i></button>
      <button type="button" class="topbar-nav-btn"<?php echo $page <= 1 ? ' disabled' : ''; ?> onclick="location.href=<?php echo dj_h(json_encode($base . '&page=' . ($page - 1))); ?>"><i class="fa fa-step-backward"></i></button>
      <span class="dj-note"><?php echo $page; ?></span>
      <button type="button" class="topbar-nav-btn"<?php echo !$hasNext ? ' disabled' : ''; ?> onclick="location.href=<?php echo dj_h(json_encode($base . '&page=' . ($page + 1))); ?>"><i class="fa fa-step-forward"></i></button>
    </div>
    <div class="topbar-actions"><span class="dj-note">* Exists in Pending</span></div>
  </div>
</form>
<div class="container-fluid form-content-pad"><div class="table-responsive list-grid-wrap">
  <table class="table table-bordered table-striped ledger-grid">
    <thead><tr class="Search-Label-bg"><th class="pa-actions"></th><th>Reference</th><th>Item Code</th><th>Item Description</th><th>Finished Item</th><th>Date</th><th>Project</th><th>Mixer Size</th><th>Shift</th><th>Nb. Of Mixing</th></tr></thead>
    <tbody><?php foreach ($rows as $r):
        $ref = (string)$r['ref'];
        if ((int)$r['islinked'] !== 0) $ref .= ((int)$r['linkedcount'] < 10 ? '_0' : '_') . (int)$r['linkedcount'];
        $pending = ((int)$r['tempid'] !== -1);
        $pick = 'smPick(' . dj_h(json_encode((string)$r['id'])) . ',' . dj_h(json_encode((string)$r['packid'])) . ')'; ?>
      <tr<?php echo $pending ? ' class="text-muted"' : ' class="dj-rowlink" ondblclick="' . $pick . '"'; ?>>
        <td class="pa-actions"><?php if ($pending): ?>*<?php else: ?><i class="fa fa-pen pa-row-ico" role="button" tabindex="0" title="Select Record" onclick="<?php echo $pick; ?>" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();<?php echo $pick; ?>}"></i><?php endif; ?></td>
        <td><?php echo dj_h($ref); ?></td><td><?php echo dj_h($r['item']); ?></td><td><?php echo dj_h($r['descr']); ?></td><td><?php echo dj_h($r['fg']); ?></td>
        <td><?php echo dj_h(dj_date_show($r['dt'])); ?></td><td><?php echo dj_h($r['project']); ?></td>
        <td class="dj-num"><?php echo dj_h($r['size']); ?></td><td><?php echo dj_h($r['shift']); ?></td><td class="dj-num"><?php echo dj_h($r['nbmix']); ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10" class="text-center"><?php echo $sqlErr !== '' ? dj_h($sqlErr) : 'No schedule mix was found.'; ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div></div></div>
<script>
// Hands the chosen mix + pack weight to the Production form that opened this list.
function smPick(id, packId) {
    var o = window.opener;
    if (!o || o.closed) { alert('The originating form is no longer available.'); return; }
    if (typeof o.bpSelectSM === 'function') {
        if (o.bpSelectSM(id, packId) !== false) window.close();
        return;
    }
    if (o.document.production && o.document.production.txtSMId) { // same behaviour as the old page
        o.document.production.txtSMId.value = id;
        o.document.production.txtPackId.value = packId;
        o.document.production.action = 'Form_Assemble.php';
        o.document.production.submit();
        window.close();
    }
}
</script>
</body></html>
