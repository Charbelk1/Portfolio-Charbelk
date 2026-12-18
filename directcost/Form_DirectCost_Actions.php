<?php
/*
 * Form_DirectCost_Actions.php  -  server actions of Form_DirectCost.php (MASS pre-production costing)
 * Includes the same files as Form_Production_actions.php (Functions_Purchase.php gives Get_CostPrice / ConvertCurrency).
 * Every action that writes more than one row runs in one transaction. Approved costings are refused for every write.
 */
session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
    header("location:../index.php"); 
    exit;
}
  
include("config.inc.php");
$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
include("Functions_Purchase.php");      // its top-level code uses $connection, so it is included after connecting
include("Functions_UserAccess.php");
include("Functions_ProductCosting.php");
if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
    mysqli_query($connection, "SET NAMES 'utf8'");
    mysqli_query($connection, 'SET CHARACTER SET utf8');
    mysqli_set_charset($connection, 'utf8');
}

if (!defined('DCC_ACCESS_FORM')) define('DCC_ACCESS_FORM', 'Confirm Direct Cost');
if (!defined('DCC_PAGE')) define('DCC_PAGE', 'Form_DirectCostConfirmation.php');

function dcc_req($name, $default = '')
{
    if (isset($_POST[$name]) && !is_array($_POST[$name])) return trim((string)$_POST[$name]);
    if (isset($_GET[$name]) && !is_array($_GET[$name])) return trim((string)$_GET[$name]);
    return $default;
}

function dcc_rights($c)
{
    $app = 0;
    $mod = 0;
    $found = false;
    if (function_exists('getformdetails') && isset($_SESSION['accessschemaid'])) {
        $res = getformdetails(DCC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
        $row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
        if ($row) {
            $found = true;
            $app = (int)$row[1];
            $mod = (int)$row[2];
        }
    }
    if (!$found) {
        $res = mysqli_query($c, "select ifnull(FI_DirectCostconfirm,0) from " . $_SESSION['dbLabel'] . ".listuserdir where usercode='" . mysqli_real_escape_string($c, $_SESSION['useraccount']) .
            "' and Upper(concat(companyname,'_',DirYear)) = Upper('" . mysqli_real_escape_string($c, $_SESSION['dbName']) . "')");
        $row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
        if ($row) $app = $mod = (int)$row[0];
    }
    $noRestrictions = function_exists('getConditionsvalue') ? (int)getConditionsvalue('NO_RESTRICTIONS', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $c) : 0;
    if ($noRestrictions == 1) {
        $app = 1;
        $mod = 1;
    }
    return array($app, $mod);
}

// the semi-finished production sheet that uses the job card ('' when none): posted -> its reference, pending -> '(pending)'
function dcc_jobcard_used_in($c, $jobcardId)
{
    $jobcardId = (int)$jobcardId;
    if ($jobcardId <= 0) return '';
    $res = mysqli_query($c, "select ifnull(productionSheet.productionSheet_reference, Scmixer.Related_ProductionSheetId) from Scmixer " .
        " left join productionSheet on productionSheet.productionSheet_id = Scmixer.Related_ProductionSheetId " .
        " where Scmixer.Scmixer_id = $jobcardId and ifnull(Scmixer.Related_ProductionSheetId,0) > 0");
    $row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
    if ($row) return (string)$row[0];
    $res = mysqli_query($c, "select 1 from temp_ScmixerProductionsheet where scmixer_id = $jobcardId limit 1");
    if (($res instanceof mysqli_result) && mysqli_num_rows($res) > 0) return '(pending)';
    return '';
}

// notify the DIRECTCOST_Recycle users (and the confirming user) that a direct cost was confirmed
function dcc_notify_confirmed($c, $id, $ref)
{
    $recipients = array();
    $res = mysqli_query($c, "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'DIRECTCOST_Recycle' AND View_Access = 1");
    while (($res instanceof mysqli_result) && ($r = mysqli_fetch_row($res))) $recipients[] = $r[0];
    if (!in_array($_SESSION['useraccount'], $recipients)) $recipients[] = $_SESSION['useraccount'];
    $refSql = mysqli_real_escape_string($c, $ref);
    $descSql = mysqli_real_escape_string($c, 'Direct cost ' . $ref . ' was confirmed');
    $by = mysqli_real_escape_string($c, $_SESSION['useraccount']);
    foreach ($recipients as $recipient) {
        mysqli_query($c, "INSERT INTO `notification` (notification_type, notification_action, notification_description, notification_reference,
                notification_createduser, notification_date, notification_done, notification_checked, trans_id, notification_table, notification_field, createdby_user)
            VALUES ('DIRECTCOST_Recycle', 'DIRECTCOST', '$descSql', '$refSql', '" . mysqli_real_escape_string($c, $recipient) . "', NOW(), 0, 0,
                " . (int)$id . ", 'productcosting', 'productcosting_Id', '$by')");
    }
}

// confirm ($stat 1) / unconfirm ($stat 0) one job card direct cost: array(ok, reason, message)
function dcc_set_status($c, $id, $stat, $canConfirm, $canUnconfirm)
{
    $id = (int)$id;
    $stat = ($stat == 1) ? 1 : 0;
    if ($id <= 0) return array(false, 'notfound', 'No direct cost selected');
    if (($stat == 1 && $canConfirm != 1) || ($stat == 0 && $canUnconfirm != 1)) return array(false, 'rights', 'You do not have the right to do this');

    $res = mysqli_query($c, "select ifnull(productcosting.productcosting_confirmed,0), productcosting.productcosting_reference, productcosting.related_jobcardId, " .
        " Scmixer.Scmixer_reference, ifNull(Scmixer.isLinked_Scmixer,0), Scmixer.isLinkedCount_Scmixer " .
        " from productcosting left join Scmixer on Scmixer.Scmixer_id = productcosting.related_jobcardId " .
        " where productcosting.productcosting_id = $id and ifnull(productcosting.related_jobcardId,0) > 0");
    $row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
    if (!$row) return array(false, 'notfound', 'Direct cost not found');
    $status = ((int)$row[0] == 1) ? 1 : 0;   // productcosting_confirmed
    $ref = $row[1];
    $from = ($stat == 1) ? 0 : 1;
    if ($status != $from) return array(false, 'nochange', 'Direct cost ' . $ref . ($stat == 1 ? ' is already confirmed' : ' is not confirmed') . ': nothing was changed');

    if ($stat == 0) {
        $usedIn = dcc_jobcard_used_in($c, $row[2]);
        if ($usedIn != '') {
            $jcRef = (string)$row[3];
            if ((int)$row[4] != 0) $jcRef .= ((int)$row[5] < 10 ? '_0' : '_') . (int)$row[5];
            return array(false, 'used', 'Unconfirm not allowed. Direct cost ' . $ref . ': job card ' . $jcRef . ' is used in Semi-Finished ' . $usedIn . '.');
        }
    }

    $user = "'" . mysqli_real_escape_string($c, $_SESSION['useraccount']) . "'";
    $set = ($stat == 1)
        ? "productcosting_confirmed = 1, productcosting_confirmedBy = $user"
        : "productcosting_confirmed = 0, productcosting_confirmedBy = NULL";
    // the confirmed flag in the WHERE: a second click or a second user changes nothing
    if (!mysqli_query($c, "update productcosting set $set where productcosting_id = $id and ifnull(productcosting_confirmed,0) = $from")) return array(false, 'error', mysqli_error($c));
    if (mysqli_affected_rows($c) != 1) return array(false, 'nochange', 'Direct cost ' . $ref . ' was changed meanwhile: nothing was changed');
    if ($stat == 1) dcc_notify_confirmed($c, $id, $ref);
    return array(true, '', $stat == 1 ? 'Direct cost ' . $ref . ' confirmed' : 'Direct cost ' . $ref . ' unconfirmed');
}

// back to the confirmation page with its filters
function dcc_back_url($message)
{
    $keys = array('fromdate' => array('txtFromDate', 'fromdate'), 'todate' => array('txtToDate', 'todate'), 'search_PO' => array('search_PO', 'PReff'), 'groupBy' => array('groupBy', 'PRef'), 'perpage' => array('perpage'));
    $params = array();
    foreach ($keys as $key => $names) {
        $value = '';
        foreach ($names as $name) {
            $value = dcc_req($name);
            if ($value !== '') break;
        }
        $params[$key] = $value;
    }
    $params['message'] = $message;
    return './' . DCC_PAGE . '?' . http_build_query($params);
}

$dccMode = dcc_req('mode');
if ($dccMode == 'updateStatusConfirm') {
    list($canConfirm, $canUnconfirm) = dcc_rights($connection);
    list($ok, $reason, $message) = dcc_set_status($connection, dcc_req('SSaId'), (int)dcc_req('vshipingStat') == 1 ? 1 : 0, $canConfirm, $canUnconfirm);
    if (dcc_req('bulkAjax') == '1') {
        header('Content-Type: application/json');
        echo json_encode(array('success' => $ok, 'reason' => $reason, 'message' => $message));
        exit;
    }
    header("Location: " . dcc_back_url($message));
    exit;
}
if ($dccMode == 'posttrx') {
    list($canConfirm, $canUnconfirm) = dcc_rights($connection);
    if ($canConfirm != 1) {
        header("Location: " . dcc_back_url('You do not have the right to do this'));
        exit;
    }
    $ids = array();
    foreach (explode(',', dcc_req('selectedIds')) as $selId) {
        $selId = (int)trim($selId);
        if ($selId > 0) $ids[$selId] = $selId;
    }
    if (count($ids) == 0) {
        header("Location: " . dcc_back_url('Please select a record.'));
        exit;
    }
    $okCount = 0;
    $skipCount = 0;
    foreach ($ids as $selId) {
        list($ok) = dcc_set_status($connection, $selId, 1, $canConfirm, $canUnconfirm);
        if ($ok) $okCount++; else $skipCount++;
    }
    header("Location: " . dcc_back_url("$okCount record(s) confirmed, $skipCount skipped"));
    exit;
}

$form_name = 'DirectCost';
$access = pc_access($form_name);
if ($access['view'] == 0) {
    header("location:menu.php");
    exit;
}
$user = isset($_SESSION['useraccount']) ? $_SESSION['useraccount'] : '';
$c = $connection;

/* ======================= helpers ======================= */
function pc_back($id, $msg)
{
    header("location:Form_DirectCost.php?productcosting_id=" . intval($id) . "&message=" . urlencode($msg));
    exit;
}

function pc_fail($c, $id, $msg)
{
    mysqli_rollback($c);
    pc_back($id, $msg);
}

/* header of a draft, locked for this transaction; anything else ends the request */
function pc_lock_draft($c, $id)
{
    $hd = pc_row($c, "SELECT * FROM productcosting WHERE productcosting_id = " . intval($id) . " FOR UPDATE");
    if (!$hd) pc_fail($c, 0, 'Costing not found');
    if ($hd['productcosting_status'] != 'DRAFT') pc_fail($c, $id, 'This costing is approved and cannot be changed. Use Copy to create a new revision.');
    if ((int)$hd['productcosting_confirmed'] == 1) pc_fail($c, $id, 'This costing is confirmed and cannot be changed. Unconfirm it first.');
    return $hd;
}

function pc_dt_of($c, $hdId, $dtId)
{
    return pc_row($c, "SELECT * FROM productcostingdt WHERE productcostingdt_id = " . intval($dtId) . " AND productcosting_id = " . intval($hdId));
}

function pc_in_list($v, $list)
{
    return isset($list[$v]) ? $v : '';
}

/* price status of a MAT / PKG line after editing; returns an error text or '' */
function pc_price_review($c, $old, $rateTxt, $zero, $remark, $user, &$set)
{
    $rate = pc_numn($rateTxt);
    if ($rate === null) $rate = 0.0;
    if ($rate < 0) return 'Price of ' . $old['Item_Code'] . ' cannot be negative';
    $orig = (float)$old['productcostingdt_priceorig'];
    $set[] = "productcostingdt_rate = " . pc_n($rate);
    if ($rate == 0 && $zero) {
        $review = 'CONFIRMED_ZERO';
        $src = 'CONFIRMED_ZERO';
    } elseif ($rate == 0) {
        $review = 'ZERO_PENDING';
        $src = $old['productcostingdt_pricesource'] == 'ESTIMATE' ? 'ERP_AVG' : $old['productcostingdt_pricesource'];
    } elseif ($orig > 0 && abs($rate - $orig) < 1e-9) {
        $review = 'ERP';
        $src = 'ERP_AVG';
    } else {
        if (trim($remark) == '') return 'Enter a note for the estimated price of ' . $old['Item_Code'];
        $review = 'ESTIMATED';
        $src = 'ESTIMATE';
    }
    $set[] = "productcostingdt_review = " . pc_s($c, $review);
    $set[] = "productcostingdt_pricesource = " . pc_s($c, $src);
    if ($review != $old['productcostingdt_review'] || abs($rate - (float)$old['productcostingdt_rate']) > 1e-9) {
        $set[] = "productcostingdt_reviewby = " . (in_array($review, array('CONFIRMED_ZERO', 'ESTIMATED')) ? pc_s($c, $user) : 'NULL');
        $set[] = "productcostingdt_reviewdate = " . (in_array($review, array('CONFIRMED_ZERO', 'ESTIMATED')) ? 'NOW()' : 'NULL');
    }
    return '';
}

/* apply everything typed on the form to a draft (inside the transaction) */
function pc_apply_post($c, $hd, $user, &$err)
{
    $hdId = (int)$hd['productcosting_id'];
    $mode = $hd['productcosting_mode'];
    $un = pc_unit_name($hd);
    $cur = $hd['Currency_Code'];
    $rows = array();
    foreach (pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $hdId") as $r) $rows[(int)$r['productcostingdt_id']] = $r;

    $pdate = pc_date_sql(pc_get('hd_pricedate'));
    if (pc_get('hd_pricedate') != '' && $pdate == '') return 'Price date is not valid';
    pc_exec($c, "UPDATE productcosting SET productcosting_packdesc = " . pc_sn($c, pc_get('hd_packdesc')) . ", productcosting_remark = " . pc_sn($c, pc_get('hd_remark')) .
        ($pdate != '' ? ", productcosting_pricedate = " . pc_s($c, $pdate) : '') . ",
        productcosting_modifiedby = " . pc_s($c, $user) . ", productcosting_modifieddate = NOW() WHERE productcosting_id = $hdId", $err);

    /* technical inputs */
    $cat = pc_input_catalog();
    foreach (pc_arr('param_qty') as $id => $v) {
        $id = (int)$id;
        if (!isset($rows[$id]) || $rows[$id]['productcostingdt_type'] != 'PARAM') continue;
        $code = $rows[$id]['productcostingdt_code'];
        $n = pc_numn($v);
        if (trim((string)$v) != '' && $n === null) return 'Value of ' . $rows[$id]['productcostingdt_name'] . ' is not a number';
        if ($n !== null && isset($cat[$code]) && $cat[$code][4] == 'bool' && $n != 0 && $n != 1) return $rows[$id]['productcostingdt_name'] . ' must be 0 or 1';
        if ($n !== null && $n < 0) return $rows[$id]['productcostingdt_name'] . ' cannot be negative';
        $old = $rows[$id]['productcostingdt_qty'];
        if (($old === null && $n === null) || ($old !== null && $n !== null && abs((float)$old - $n) < 1e-12)) continue;
        $src = (string)$rows[$id]['productcostingdt_remark'];
        if (strpos($src, 'Settings') === 0) $src = 'Changed on this costing (was ' . pc_n($old) . ' from ' . $src . ')';
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_qty = " . pc_n($n) . ", productcostingdt_remark = " . pc_s($c, substr($src, 0, 255)) . " WHERE productcostingdt_id = $id", $err);
    }

    /* materials */
    $sections = pc_sections($mode);
    $expand = array();
    $collapse = array();
    $rescale = array();
    foreach (pc_arr('mat_qty') as $id => $v) {
        $id = (int)$id;
        if (!isset($rows[$id]) || $rows[$id]['productcostingdt_type'] != 'MAT') continue;
        $o = $rows[$id];
        $qty = pc_numn($v);
        if ($qty === null || $qty < 0) return 'Quantity of ' . $o['Item_Code'] . ' must be zero or more';
        $set = array("productcostingdt_qty = " . pc_n($qty));
        if (!$o['productcostingdt_parent']) {
            $sec = pc_in_list(pc_get_a('mat_section', $id), $sections);
            $set[] = "productcostingdt_section = " . pc_sn($c, $sec);
        }
        foreach (array('factor' => 'mat_factor', 'pct1' => 'mat_pct1', 'pct2' => 'mat_pct2') as $col => $f) {
            $n = pc_numn(pc_get_a($f, $id));
            if (pc_get_a($f, $id) != '' && $n === null) return 'Value for ' . $o['Item_Code'] . ' is not a number';
            if ($n !== null && $n < 0) return 'Value for ' . $o['Item_Code'] . ' cannot be negative';
            if ($col == 'pct1' && $n !== null && $n > 100) return 'Moisture of ' . $o['Item_Code'] . ' cannot be above 100%';
            if ($col == 'pct2' && $n !== null && $n >= 100) return 'Variance of ' . $o['Item_Code'] . ' must be below 100%';
            $set[] = "productcostingdt_$col = " . pc_n($n === null ? null : ($col == 'factor' && $n == 0 ? null : $n));
        }
        $remark = pc_get_a('mat_remark', $id);
        $set[] = "productcostingdt_remark = " . pc_sn($c, substr($remark, 0, 255));
        $e = pc_price_review($c, $o, pc_get_a('mat_rate', $id), pc_get_a('mat_zero', $id) == '1', $remark, $user, $set);
        if ($e != '') return $e;
        if ($o['productcostingdt_itemtype'] == 'SFG' && !$o['productcostingdt_parent']) {
            $m = pc_get_a('mat_sfgmode', $id) == 'RECIPE' ? 'RECIPE' : 'AVG';
            if ($m != $o['productcostingdt_sfgmode']) {
                if ($m == 'RECIPE') $expand[] = $id; else $collapse[] = $id;
            }
            $set[] = "productcostingdt_sfgmode = " . pc_s($c, $m);
            // biscuit: the semi-finished recipe follows the quantity of the semi-finished item in the mix
            if ($mode == 'BISCUIT' && $m == 'RECIPE' && abs($qty - (float)$o['productcostingdt_qty']) > 1e-12) $rescale[$id] = $qty;
        }
        pc_exec($c, "UPDATE productcostingdt SET " . implode(', ', $set) . " WHERE productcostingdt_id = $id", $err);
    }
    // after the lines themselves, so the new semi-finished quantity wins over the old quantities still shown on its recipe lines
    foreach ($rescale as $id => $qty)
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_qty = " . pc_n($qty) . " * productcostingdt_recipeqty / productcostingdt_reciperefqty
            WHERE productcosting_id = $hdId AND productcostingdt_parent = $id AND productcostingdt_reciperefqty > 0", $err);
    foreach ($collapse as $id) pc_exec($c, "DELETE FROM productcostingdt WHERE productcosting_id = $hdId AND productcostingdt_parent = $id", $err);
    foreach ($expand as $id) {
        $p = pc_dt_of($c, $hdId, $id);
        pc_expand_sfg($c, $hd, $p, $err);
    }

    /* packaging */
    $psec = pc_pkg_sections();
    $pbasis = pc_pkg_bases($mode, $un);
    foreach (pc_arr('pkg_qty') as $id => $v) {
        $id = (int)$id;
        if (!isset($rows[$id]) || $rows[$id]['productcostingdt_type'] != 'PKG') continue;
        $o = $rows[$id];
        $qty = pc_numn($v);
        if (trim((string)$v) != '' && ($qty === null || $qty < 0)) return 'Packaging usage of ' . $o['Item_Code'] . ' must be zero or more';
        $sec = pc_in_list(pc_get_a('pkg_section', $id), $psec);
        $basis = isset($pbasis[pc_get_a('pkg_basis', $id)]) ? pc_get_a('pkg_basis', $id) : 'CARTON';
        $unit = substr(pc_get_a('pkg_unit', $id), 0, 20);
        $factor = pc_numn(pc_get_a('pkg_factor', $id));
        if ($factor === null || $factor <= 0 || $unit != $o['productcostingdt_unit']) {
            $auto = pc_unit_factor($unit, $o['productcostingdt_unit2']);
            if ($factor === null || $factor <= 0) $factor = $auto;
        }
        $waste = pc_numn(pc_get_a('pkg_pct3', $id));
        if ($waste !== null && ($waste < 0 || $waste >= 100)) return 'Waste % of ' . $o['Item_Code'] . ' must be between 0 and 100';
        $remark = pc_get_a('pkg_remark', $id);
        $set = array("productcostingdt_qty = " . pc_n($qty), "productcostingdt_section = " . pc_s($c, $sec != '' ? $sec : 'OTHER'), "productcostingdt_basis = " . pc_s($c, $basis),
            "productcostingdt_unit = " . pc_sn($c, $unit), "productcostingdt_factor = " . pc_n($factor), "productcostingdt_pct3 = " . pc_n($waste === null ? 0 : $waste),
            "productcostingdt_remark = " . pc_sn($c, substr($remark, 0, 255)));
        $e = pc_price_review($c, $o, pc_get_a('pkg_rate', $id), pc_get_a('pkg_zero', $id) == '1', $remark, $user, $set);
        if ($e != '') return $e;
        pc_exec($c, "UPDATE productcostingdt SET " . implode(', ', $set) . " WHERE productcostingdt_id = $id", $err);
    }

    /* Machine costs (separate from ordinary direct expenses). */
    foreach (pc_arr('machine_expense') as $key => $rawExpense) {
        $rowId = (int)$key;
        if (!isset($rows[$rowId])) continue;
        $row = $rows[$rowId];
        if ($row['productcostingdt_type'] !== 'CONV' || $row['productcostingdt_section'] !== 'MACHINE' ||
            !preg_match('/^MACHINE_[0-9]+$/', (string)$row['productcostingdt_code'])) continue;
        $rawOutput = pc_get_a('machine_output', $rowId);
        $expense = pc_numn($rawExpense);
        $output = pc_numn($rawOutput);
        if ($expense === null || $expense < 0 || $output === null || $output <= 0)
            return 'Machine ' . $row['productcostingdt_name'] . ': enter a nonnegative expense and a production quantity above zero';
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_rate = " . pc_n($expense) .
            ", productcostingdt_qty = " . pc_n($output) . " WHERE productcosting_id = $hdId AND productcostingdt_id = $rowId", $err);
    }

    /* conversion and overheads */
    $cats = pc_conv_categories();
    $methods = pc_methods();
    $bases = pc_bases($mode, $un);
    $pbases = pc_pct_bases();
    foreach (pc_arr('conv_name') as $id => $name) {
        $id = (int)$id;
        if (!isset($rows[$id]) || $rows[$id]['productcostingdt_type'] != 'CONV') continue;
        $name = trim((string)$name);
        if ($name == '') return 'Enter a name for every cost row';
        $m = pc_in_list(pc_get_a('conv_method', $id), $methods);
        if ($m == '') return "Choose a calculation method for $name";
        $sec = pc_in_list(pc_get_a('conv_section', $id), $cats);
        $basis = pc_in_list(pc_get_a('conv_basis', $id), $bases);
        $pb = pc_in_list(pc_get_a('conv_pctbase', $id), $pbases);
        if ($m == 'PERCENT' && $pb == '') return "Choose the base of the percentage for $name";
        if ($m != 'PERCENT' && $basis == '') return "Choose per shift / mix / carton / kg for $name";
        $q1 = pc_numn(pc_get_a('conv_qty', $id));
        $q2 = pc_numn(pc_get_a('conv_qty2', $id));
        $rate = pc_numn(pc_get_a('conv_rate', $id));
        // a missing quantity or rate does not block saving: it is a blocking issue of the costing (no approval)
        if (pc_get_a('conv_qty', $id) != '' && $q1 === null) return "Quantity of $name is not a number";
        if (pc_get_a('conv_qty2', $id) != '' && $q2 === null) return "Second quantity of $name is not a number";
        if (pc_get_a('conv_rate', $id) != '' && $rate === null) return "Rate of $name is not a number";
        if (($q1 !== null && $q1 < 0) || ($q2 !== null && $q2 < 0) || ($rate !== null && $rate < 0)) return "Values of $name cannot be negative";
        if ($m == 'PERCENT' && $rate !== null && $rate >= 100) return "Percentage of $name must be below 100";
        $rcur = strtoupper(substr(pc_get_a('conv_currency', $id), 0, 6));
        if ($rcur == '') $rcur = $cur;
        $fx = pc_numn(pc_get_a('conv_factor', $id));
        if ($m == 'PERCENT' || $rcur == strtoupper($cur)) $fx = 1.0;
        elseif ($fx === null || $fx <= 0 || $rcur != strtoupper((string)$rows[$id]['Currency_Code'])) $fx = pc_fx_to($c, $rcur, $cur, $hd['productcosting_costingdate']);
        $set = array("productcostingdt_name = " . pc_s($c, substr($name, 0, 200)), "productcostingdt_section = " . pc_s($c, $sec != '' ? $sec : 'OTHER'),
            "productcostingdt_method = " . pc_s($c, $m), "productcostingdt_basis = " . ($m == 'PERCENT' ? 'NULL' : pc_s($c, $basis)),
            "productcostingdt_pctbase = " . ($m == 'PERCENT' ? pc_s($c, $pb) : 'NULL'),
            "productcostingdt_qty = " . (in_array($m, array('QTY_RATE', 'QTY_QTY_RATE')) ? pc_n($q1) : 'NULL'), "productcostingdt_unit = " . pc_sn($c, substr(pc_get_a('conv_unit', $id), 0, 20)),
            "productcostingdt_qty2 = " . ($m == 'QTY_QTY_RATE' ? pc_n($q2) : 'NULL'), "productcostingdt_unit2 = " . pc_sn($c, substr(pc_get_a('conv_unit2', $id), 0, 20)),
            "productcostingdt_rate = " . pc_n($rate), "productcostingdt_rateunit = " . pc_sn($c, substr(pc_get_a('conv_rateunit', $id), 0, 20)),
            "Currency_Code = " . pc_s($c, $rcur), "productcostingdt_factor = " . pc_n($fx), "productcostingdt_remark = " . pc_sn($c, substr(pc_get_a('conv_remark', $id), 0, 255)));
        pc_exec($c, "UPDATE productcostingdt SET " . implode(', ', $set) . " WHERE productcostingdt_id = $id", $err);
    }

    /* markets */
    $seen = array();
    foreach (pc_arr('mkt_code') as $id => $code) {
        $id = (int)$id;
        if (!isset($rows[$id]) || $rows[$id]['productcostingdt_type'] != 'MARKET') continue;
        $code = strtoupper(trim((string)$code));
        if ($code == '') return 'Enter a code for every market';
        if (isset($seen[$code])) return "Market $code is entered twice";
        $seen[$code] = 1;
        $nums = array();
        foreach (array('factor', 'pct1', 'pct2', 'qty', 'pct3', 'qty2', 'rate') as $k) {
            $txt = pc_get_a('mkt_' . $k, $id);
            $nums[$k] = pc_numn($txt);
            if ($txt != '' && $nums[$k] === null) return "Market $code: a value is not a number";
            if ($nums[$k] !== null && $nums[$k] < 0) return "Market $code: values cannot be negative";
        }
        if ($nums['pct2'] !== null && $nums['pct2'] >= 100) return "Market $code: discount must be below 100%";
        if ($nums['pct3'] !== null && $nums['pct3'] >= 100) return "Market $code: target margin must be below 100%";
        $set = array("productcostingdt_code = " . pc_s($c, substr($code, 0, 40)), "productcostingdt_name = " . pc_s($c, substr($code, 0, 200)),
            "Currency_Code = " . pc_sn($c, strtoupper(substr(pc_get_a('mkt_currency', $id), 0, 6))), "productcostingdt_flag = " . (pc_get_a('mkt_flag', $id) == '1' ? 1 : 0),
            "productcostingdt_remark = " . pc_sn($c, substr(pc_get_a('mkt_remark', $id), 0, 255)));
        foreach ($nums as $k => $v) $set[] = "productcostingdt_$k = " . pc_n($v);
        pc_exec($c, "UPDATE productcostingdt SET " . implode(', ', $set) . " WHERE productcostingdt_id = $id", $err);
    }
    return '';
}

function pc_get_a($name, $id)
{
    return (isset($_POST[$name][$id]) && !is_array($_POST[$name][$id])) ? trim((string)$_POST[$name][$id]) : '';
}

/* cost lines of the job card: type DC rows of productcostingdt, created once per costing (section SF / FG / Energy, code = stock item, rate = cost, amount = value, valuetext = employees) */
function pc_load_directcost($c, $hd, &$err)
{
    $id = (int)$hd['productcosting_id'];
    if ((int)$hd['related_jobcardId'] <= 0) return 0;
    if ((int)pc_val($c, "SELECT COUNT(*) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'DC'", 0) > 0) return 0;
    $setup = pc_row($c, "SELECT base1, base2 FROM setup LIMIT 1");
    $cur = $hd['Currency_Code'];
    $isBase2 = $cur == $setup['base2'];
    $date = $hd['productcosting_costingdate'];
    $seq = 0;
    foreach (pc_rows($c, "SELECT Item_Code, Item_Description FROM items WHERE IFNULL(item_directcost, 0) = 1 ORDER BY Item_Code") as $r) {
        $cost = pc_val($c, "SELECT IFNULL(MeanCostCur(" . pc_s($c, $r['Item_Code']) . ", " . pc_s($c, $date) . ", " . ($isBase2 ? 2 : 1) . ", " .
            pc_s($c, $isBase2 ? $setup['base2'] : $setup['base1']) . ", " . pc_s($c, $cur) . "), 0)", 0);
        $sections = preg_match('/^\d/', $r['Item_Code']) ? array('Energy') : array('SF', 'FG');
        foreach ($sections as $section) {
            pc_exec($c, "INSERT INTO productcostingdt (productcosting_id, productcostingdt_type, productcostingdt_seq, productcostingdt_section, productcostingdt_code, productcostingdt_name,
                    Item_Code, productcostingdt_rate, Currency_Code, productcostingdt_pricedate)
                VALUES ($id, 'DC', " . ++$seq . ", " . pc_s($c, $section) . ", " . pc_s($c, $r['Item_Code']) . ", " . pc_sn($c, substr((string)$r['Item_Description'], 0, 200)) . ", " .
                pc_s($c, $hd['Item_Code']) . ", " . pc_n((float)$cost) . ", " . pc_s($c, substr($cur, 0, 6)) . ", " . pc_s($c, $date) . ")", $err);
            if ($err != '') return $seq;
        }
    }
    return $seq;
}

function pc_save_directcost($c, $hd, &$err)
{
    $id = (int)$hd['productcosting_id'];
    if (!isset($_POST['dc_date']) || !is_array($_POST['dc_date'])) return;
    foreach (array_keys($_POST['dc_date']) as $dcId) {
        $dcId = (int)$dcId;
        $num = function ($name) use ($dcId) {
            $t = str_replace(',', '', pc_get_a($name, $dcId));
            return is_numeric($t) ? (float)$t : null;
        };
        $date = pc_date_sql(pc_get_a('dc_date', $dcId));
        if ($date == '') { $err = 'Direct cost line date is not valid'; return; }
        $qty = $num('dc_qty');
        $cost = $num('dc_cost');
        $value = ($qty !== null && $cost !== null) ? $qty * $cost : $num('dc_value');
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_pricedate = " . pc_s($c, $date) . ", productcostingdt_qty = " . pc_n($qty) . ", productcostingdt_rate = " . pc_n($cost) .
            ", productcostingdt_amount = " . pc_n($value) . ", Currency_Code = " . pc_sn($c, substr(strtoupper(pc_get_a('dc_curr', $dcId)), 0, 6)) .
            ", productcostingdt_valuetext = " . pc_sn($c, substr(pc_get_a('dc_emp', $dcId), 0, 50)) .
            " WHERE productcostingdt_id = $dcId AND productcosting_id = $id AND productcostingdt_type = 'DC'", $err);
        if ($err != '') return;
    }
}

/* the item may be costed once: not twice as material on the same level, never both as material and packaging */
function pc_item_used($c, $hdId, $item, $asPkg)
{
    $r = pc_row($c, "SELECT productcostingdt_type AS t FROM productcostingdt WHERE productcosting_id = " . intval($hdId) . " AND Item_Code = " . pc_s($c, $item) . "
        AND (productcostingdt_type = 'PKG' OR (productcostingdt_type = 'MAT' AND productcostingdt_parent IS NULL)) LIMIT 1");
    if ($r) return $item . ' is already in ' . ($r['t'] == 'PKG' ? 'Packaging' : 'Materials');
    if ($asPkg) {
        $r = pc_row($c, "SELECT 1 AS x FROM productcostingdt WHERE productcosting_id = " . intval($hdId) . " AND Item_Code = " . pc_s($c, $item) . " AND productcostingdt_type = 'MAT' LIMIT 1");
        if ($r) return $item . ' is already in Materials';
    }
    return '';
}

/* ======================= actions ======================= */
$action = pc_get('mainaction');
$id = intval(pc_get('productcosting_id'));
$err = '';

if ($action == 'create') {
    if (!$access['add']) pc_back(0, 'You do not have permission to add');
    $jobCardId = (int)pc_get('txtJobCardId');
    $jobCard = $jobCardId > 0 ? pc_row($c, "SELECT Scmixer_id, ItemCode, Scmixer_reference, ifNull(isLinked_Scmixer,0) AS isLinked_Scmixer, isLinkedCount_Scmixer FROM scmixer WHERE Scmixer_id = $jobCardId") : null;
    $item = strtoupper(trim(pc_get('txtItemCodeFG')));
    if ($item == '' && $jobCard) $item = strtoupper(trim($jobCard['ItemCode']));
    $mode = pc_get('hd_mode', 'STANDARD');
    $scen = trim(pc_get('hd_scenario'));
    $cdate = pc_date_sql(pc_get('hd_costingdate'));
    $pdate = pc_date_sql(pc_get('hd_pricedate'));
    $cur = strtoupper(pc_get('hd_currency'));
    $it = $item != '' ? pc_item($c, $item) : null;
    $qs = '&txtItemCodeFG=' . urlencode($item) . '&hd_mode=' . urlencode($mode) . '&hd_unitname=' . urlencode(pc_get('hd_unitname')) . '&hd_scenario=' . urlencode($scen) .
        '&txtJobCardId=' . urlencode(pc_get('txtJobCardId')) . '&txtJobCardReference=' . urlencode(pc_get('txtJobCardReference'));
    $bad = '';
    if ($jobCardId > 0 && !$jobCard) $bad = 'JobCard not found';
    elseif (!$it) $bad = 'Select an existing finished-good item';
    elseif ($jobCard && !(int)pc_val($c, "SELECT COUNT(*) FROM scmixer WHERE (Scmixer_id = $jobCardId OR linked_Scmixer = $jobCardId) AND ItemCode = " . pc_s($c, $it['Item_Code']), 0)) $bad = 'This JobCard has no production of item ' . $it['Item_Code'];
    elseif (!isset(pc_modes()[$mode])) $bad = 'Choose the calculation';
    elseif ($scen == '') $bad = 'Enter a scenario name';
    elseif ($cdate == '') $bad = 'Costing date is not valid';
    elseif ($pdate == '') $bad = 'Price date is not valid';
    elseif ($cur == '') $bad = 'Enter the costing currency';
    elseif (!count(pc_recipe_lines($c, $item, $cdate))) $bad = "$item has no valid recipe on " . pc_date_show($cdate) . ' in Form Recipes';
    elseif (($existingCostingId = (int)pc_val($c, "SELECT productcosting_id FROM productcosting WHERE Item_Code = " . pc_s($c, $item) . " AND productcosting_scenario = " . pc_s($c, $scen) . " ORDER BY (productcosting_status = 'DRAFT') DESC, productcosting_revision DESC, productcosting_id DESC LIMIT 1", 0)) > 0 && $jobCardId==0) {
        // Reuse an existing costing rather than displaying a duplicate-scenario error.
        // This changes no data and honors the existing view permission checked above.
        pc_back($existingCostingId, '');
    }
    if ($bad != '') { 
        header("location:Form_DirectCost.php?message=" . urlencode($bad) . $qs);
        exit;
    }
    $unitName = trim(pc_get('hd_unitname'));
    if ($unitName == '') $unitName = pc_default_unit($c, $mode, $it['Item_Code']);
    $dcCount = 0;
    mysqli_begin_transaction($c);
    pc_exec($c, "INSERT INTO productcosting (Item_Code, productcosting_family, productcosting_mode, productcosting_unitname, productcosting_scenario, productcosting_revision, productcosting_status,
            productcosting_linecode, productcosting_costingdate, productcosting_pricedate, Currency_Code, productcosting_packdesc,
            productcosting_remark, productcosting_createdby, productcosting_createddate, related_jobcardId)
        VALUES (" . pc_s($c, $it['Item_Code']) . ", " . pc_s($c, $mode) . ", " . pc_s($c, $mode) . ", " . pc_s($c, substr($unitName, 0, 20)) . ", " . pc_s($c, substr($scen, 0, 100)) . ", 1, 'DRAFT', " . pc_sn($c, pc_get('hd_linecode')) . ",
            " . pc_s($c, $cdate) . ", " . pc_s($c, $pdate) . ", " . pc_s($c, substr($cur, 0, 6)) . ",
            " . pc_sn($c, pc_get('hd_packdesc')) . ", " . pc_sn($c, pc_get('hd_remark')) . ", " . pc_s($c, $user) . ", NOW(), " . ($jobCardId > 0 ? $jobCardId : 'NULL') . ")", $err);
    $id = (int)mysqli_insert_id($c);
    if ($err == '' && $id > 0) {
        pc_exec($c, "UPDATE productcosting SET productcosting_reference = " . pc_s($c, 'PC' . str_pad($id, 6, '0', STR_PAD_LEFT)) . " WHERE productcosting_id = $id", $err);
        $hd = pc_row($c, "SELECT * FROM productcosting WHERE productcosting_id = $id");
        pc_load_settings($c, $hd, $err);
        $factor = (float)pc_val($c, "SELECT IFNULL(productcostingdt_qty, 1) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'PARAM' AND productcostingdt_code = 'recipe_mix_factor'", 1);
        pc_load_recipe($c, $hd, $factor > 0 ? $factor : 1, $err);
        pc_recalc_store($c, $id, $err);
        if ($err == '') $dcCount = pc_load_directcost($c, $hd, $err);
    }
    if ($err != '') pc_fail($c, 0, 'Not created: ' . $err);
    mysqli_commit($c);
    if(($jobCardId > 0 && $dcCount)){
            $DCRef =  'PC' . str_pad($id, 6, '0', STR_PAD_LEFT);
            $query_notif_users = "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'DIRECTCOST_CONFIRM' AND View_Access = 1";
            $result_notif_users = mysqli_query($connection, $query_notif_users);
            $notif_recipients = [];
            if ($result_notif_users) {
                while ($row_notif = mysqli_fetch_row($result_notif_users)) {
                    $notif_recipients[] = $row_notif[0];
                }
            }
            if (!in_array($_SESSION['useraccount'], $notif_recipients)) {
                    $notif_recipients[] = $_SESSION['useraccount'];
            }
            foreach ($notif_recipients as $recipient) {
                $insert = "INSERT INTO `notification` (
                                                notification_type,
                                                notification_action,  
                                                notification_description,
                                                notification_reference,
                                                notification_createduser,
                                                notification_date,
                                                notification_done,
                                                notification_checked,
                                                trans_id,
                                                notification_table,
                                                notification_field,
                                                createdby_user
                                                ) VALUES (
                                                'DIRECTCOST_CONFIRM', 'DIRECTCOST',
                                                'Direct cost $DCRef requires confirmation',
                                                '$DCRef', '" . mysqli_real_escape_string($connection, $recipient) . "', NOW(), 0, 0,
                                                $id, 'productcosting', 'productcosting_Id','" . $_SESSION['useraccount'] . "'
                                                )";
                                                // echo$insert ;exit;
                mysqli_query($connection, $insert);
            }
        
    }
    pc_back($id, ($jobCardId > 0 && !$dcCount) ? 'Costing created. No direct cost items (item_directcost) found to load' : 'Costing created');
}

if ($action == 'initialize') {
    if (!$access['mod']) pc_back($id, 'You do not have permission to modify');
    mysqli_begin_transaction($c);
    $hd = pc_lock_draft($c, $id);
    $existing = (int)pc_val($c, "SELECT COUNT(*) FROM productcostingdt WHERE productcosting_id = $id", 0);
    if ($existing > 0) pc_fail($c, $id, 'This costing already has lines. Nothing was changed.');
    if (!count(pc_recipe_lines($c, $hd['Item_Code'], $hd['productcosting_costingdate'])))
        pc_fail($c, $id, 'No valid recipe found for this item and costing date.');
    pc_load_settings($c, $hd, $err);
    $factor = (float)pc_val($c, "SELECT IFNULL(productcostingdt_qty, 1) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'PARAM' AND productcostingdt_code = 'recipe_mix_factor'", 1);
    if ($err == '') pc_load_recipe($c, $hd, $factor > 0 ? $factor : 1, $err);
    if ($err == '') pc_recalc_store($c, $id, $err);
    if ($err != '') pc_fail($c, $id, 'Not initialized: ' . $err);
    mysqli_commit($c);
    pc_back($id, 'Recipe and cost parameters loaded');
}

if ($action == 'copy') {
    if (!$access['add']) pc_back($id, 'You do not have permission to add');
    mysqli_begin_transaction($c);
    $src = pc_row($c, "SELECT * FROM productcosting WHERE productcosting_id = $id");
    if (!$src) pc_fail($c, 0, 'Costing not found');
    $scen = trim(pc_get('copy_scenario'));
    if ($scen == '') $scen = $src['productcosting_scenario'];
    $rev = (int)pc_val($c, "SELECT IFNULL(MAX(productcosting_revision), 0) FROM productcosting WHERE Item_Code = " . pc_s($c, $src['Item_Code']) . " AND productcosting_scenario = " . pc_s($c, $scen) . " FOR UPDATE", 0) + 1;
    $skip = array('productcosting_id', 'productcosting_reference', 'productcosting_scenario', 'productcosting_revision', 'productcosting_copiedfrom', 'productcosting_status',
        'productcosting_approvedby', 'productcosting_approveddate', 'productcosting_confirmed', 'productcosting_confirmedBy', 'productcosting_createdby', 'productcosting_createddate', 'productcosting_modifiedby', 'productcosting_modifieddate');
    $cols = array();
    foreach (array_keys($src) as $k) if (!in_array($k, $skip)) $cols[] = $k;
    pc_exec($c, "INSERT INTO productcosting (" . implode(', ', $cols) . ", productcosting_scenario, productcosting_revision, productcosting_copiedfrom, productcosting_status, productcosting_createdby, productcosting_createddate)
        SELECT " . implode(', ', $cols) . ", " . pc_s($c, substr($scen, 0, 100)) . ", $rev, $id, 'DRAFT', " . pc_s($c, $user) . ", NOW() FROM productcosting WHERE productcosting_id = $id", $err);
    $new = (int)mysqli_insert_id($c);
    if ($err == '' && $new > 0) {
        pc_exec($c, "UPDATE productcosting SET productcosting_reference = " . pc_s($c, 'PC' . str_pad($new, 6, '0', STR_PAD_LEFT)) . " WHERE productcosting_id = $new", $err);
        $map = array();
        $dts = pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $id ORDER BY (productcostingdt_parent IS NOT NULL), productcostingdt_id");
        foreach ($dts as $d) {
            $f = array();
            foreach ($d as $k => $v) {
                if ($k == 'productcostingdt_id' || $k == 'productcosting_id') continue;
                $key = ($k == 'Item_Code' || $k == 'Currency_Code') ? $k : substr($k, strlen('productcostingdt_'));
                if ($key == 'parent') $v = ($v ? (isset($map[(int)$v]) ? $map[(int)$v] : null) : null);
                $f[$key] = ($v !== null && is_numeric($v) && !in_array($key, array('code', 'name', 'Item_Code', 'recipeitem', 'valuetext', 'remark', 'unit', 'unit2', 'rateunit', 'section'))) ? (float)$v : $v;
            }
            $map[(int)$d['productcostingdt_id']] = pc_insert_dt($c, $new, $f, $err);
        }
        pc_recalc_store($c, $new, $err);
    }
    if ($err != '') pc_fail($c, $id, 'Not copied: ' . $err);
    mysqli_commit($c);
    pc_back($new, "Copied as scenario '$scen' revision $rev (draft)");
}

if ($action == 'delete') {
    if (!$access['del']) pc_back($id, 'You do not have permission to delete');
    mysqli_begin_transaction($c);
    pc_lock_draft($c, $id);
    pc_exec($c, "DELETE FROM productcostingdt WHERE productcosting_id = $id", $err);
    pc_exec($c, "DELETE FROM productcosting WHERE productcosting_id = $id AND productcosting_status = 'DRAFT'", $err);
    if ($err != '') pc_fail($c, $id, 'Not deleted: ' . $err);
    mysqli_commit($c);
    pc_back(0, 'Draft costing deleted');
}

/* every remaining action changes a draft: first keep what was typed, then do the action, then recalculate */
$known = array('save', 'reloadrecipe', 'refreshprices', 'addmat', 'addpkg', 'addconv', 'addmachine', 'addmarket', 'delrow', 'topkg', 'tomat', 'deldc');
if (!in_array($action, $known)) pc_back($id, '');
if (!$access['mod']) pc_back($id, 'You do not have permission to modify');
mysqli_begin_transaction($c);
$hd = pc_lock_draft($c, $id);
$e = pc_apply_post($c, $hd, $user, $err);
if ($e != '') pc_fail($c, $id, 'Not saved: ' . $e);
$hd = pc_row($c, "SELECT * FROM productcosting WHERE productcosting_id = $id");
$msg = 'Saved';
$rowId = intval(pc_get('actionid'));
$date = $hd['productcosting_costingdate'];
$cur = $hd['Currency_Code'];

if ($action == 'save') {
    pc_save_directcost($c, $hd, $err);
    if ($err != '') pc_fail($c, $id, 'Not saved: ' . $err);
}
if ($action == 'deldc') {
    pc_exec($c, "DELETE FROM productcostingdt WHERE productcostingdt_id = " . intval($rowId) . " AND productcosting_id = $id AND productcostingdt_type = 'DC'", $err);
    if ($err != '') pc_fail($c, $id, 'Not deleted: ' . $err);
    $msg = 'Cost line removed';
}

if ($action == 'addmat' || $action == 'addpkg') {
    $item = strtoupper(pc_get('add_item'));
    $it = pc_item($c, $item);
    if (!$it) pc_fail($c, $id, 'Item ' . $item . ' does not exist');
    if (strtoupper($it['Item_Code']) == strtoupper($hd['Item_Code'])) pc_fail($c, $id, 'The finished good cannot be its own material');
    $used = pc_item_used($c, $id, $it['Item_Code'], $action == 'addpkg');
    if ($used != '') pc_fail($c, $id, $used);
    $f = pc_material_fields($c, $it, $date, $hd['productcosting_pricedate'], $cur);
    $f['Item_Code'] = $it['Item_Code'];
    $f['seq'] = (int)pc_val($c, "SELECT IFNULL(MAX(productcostingdt_seq), 0) FROM productcostingdt WHERE productcosting_id = $id", 0) + 10;
    $f['remark'] = 'Added on the costing (not in the recipe)';
    if ($action == 'addmat') {
        $f['type'] = 'MAT';
        $f['section'] = pc_in_list(pc_get('add_section'), pc_sections($hd['productcosting_mode']));
        if ($f['section'] == '') $f['section'] = null;
        $f['qty'] = 0.0;
        if ($f['itemtype'] == 'SFG') $f['sfgmode'] = 'AVG';
        $msg = $it['Item_Code'] . ' added to Materials: enter its quantity';
    } else {
        $sec = pc_in_list(pc_get('add_section'), pc_pkg_sections());
        unset($f['pct1'], $f['pct2']);
        $f += array('type' => 'PKG', 'section' => $sec != '' ? $sec : 'OTHER', 'basis' => ($sec == 'WRAPPER') ? 'PACKET' : (($sec == 'PPBAG') ? 'BAG' : 'CARTON'),
            'unit2' => $f['unit'], 'factor' => 1.0, 'qty' => null, 'pct3' => pc_waste_default($c, $sec, $date));
        $msg = $it['Item_Code'] . ' added to Packaging: enter its usage';
    }
    pc_insert_dt($c, $id, $f, $err);
}

if ($action == 'addmachine') {
    $machineId = (int)pc_get('add_item');
    $machine = $machineId > 0 ? pc_row($c, "SELECT id, Routing_code, Routing_name FROM routing WHERE id = $machineId AND IFNULL(Routing_Active, 1) = 1") : null;
    if (!$machine) pc_fail($c, $id, 'Select a valid, active machine');
    $code = 'MACHINE_' . $machineId;
    $exists = (int)pc_val($c, "SELECT COUNT(*) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'CONV' AND productcostingdt_code = " . pc_s($c, $code), 0);
    if ($exists) pc_fail($c, $id, 'This machine is already included');
    $setting = pc_row($c, "SELECT * FROM productcostingparam WHERE productcostingparam_scopecode = '' AND productcostingparam_code = " . pc_s($c, $code) .
        " AND productcostingparam_from <= " . pc_s($c, $date) . " ORDER BY productcostingparam_from DESC LIMIT 1");
    if (!$setting || (float)$setting['productcostingparam_qty'] <= 0 || $setting['productcostingparam_valuenum'] === null)
        pc_fail($c, $id, 'Set machine expense and expected output first in Direct Cost Parameters');
    // The machine output is in one unit (PCS, KG, ...): it is only valid for a costing in that same unit.
    $machineUnit = strtoupper(trim((string)$setting['productcostingparam_unit']));
    $costingUnit = strtoupper(trim(pc_unit_name($hd)));
    if ($machineUnit === '') pc_fail($c, $id, 'Set the output unit of this machine in Direct Cost Parameters first');
    if ($machineUnit !== $costingUnit) pc_fail($c, $id, 'This machine output is per ' . trim($setting['productcostingparam_unit']) . ' but this costing is per ' . pc_unit_name($hd) . ': it cannot be applied');
    $name = trim($machine['Routing_code'] . ' - ' . $machine['Routing_name']);
    pc_insert_dt($c, $id, array('type' => 'CONV',
        'seq' => (int)pc_val($c, "SELECT IFNULL(MAX(productcostingdt_seq),0) FROM productcostingdt WHERE productcosting_id = $id", 0) + 10,
        'code' => $code, 'section' => 'MACHINE', 'name' => substr($name, 0, 200),
        'method' => 'FIXED', 'basis' => 'CARTON', 'qty' => (float)$setting['productcostingparam_qty'],
        'unit' => $setting['productcostingparam_unit'], 'rate' => (float)$setting['productcostingparam_valuenum'],
        'Currency_Code' => $cur, 'factor' => 1.0,
        'remark' => 'Machine cost snapshot from Direct Cost Parameters'), $err);
    $msg = 'Machine rate loaded from Direct Cost Parameters';
}

if ($action == 'addconv') {
    $sec = pc_in_list(pc_get('add_section'), pc_conv_categories());
    $cats = pc_conv_categories();
    pc_insert_dt($c, $id, array('type' => 'CONV', 'seq' => (int)pc_val($c, "SELECT IFNULL(MAX(productcostingdt_seq), 0) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'CONV'", 0) + 10,
        'section' => $sec != '' ? $sec : 'OTHER', 'name' => $sec != '' ? $cats[$sec] : 'Other cost', 'method' => 'FIXED', 'basis' => 'SHIFT', 'rate' => 0.0,
        'Currency_Code' => $cur, 'factor' => 1.0, 'remark' => 'Added on the costing'), $err);
    $msg = 'Cost row added: set its method and amount';
}

if ($action == 'addmarket') {
    $code = strtoupper(pc_get('add_item'));
    if ($code == '') pc_fail($c, $id, 'Enter a market code');
    if (pc_val($c, "SELECT COUNT(*) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'MARKET' AND productcostingdt_code = " . pc_s($c, $code), 0) > 0) pc_fail($c, $id, "Market $code is already on this costing");
    $g = function ($k) use ($c, $code, $date) { $s = pc_setting($c, $code, $k, $date); return ($s && $s['num'] !== null) ? (float)$s['num'] : null; };
    $cu = pc_setting($c, $code, 'currency', $date);
    $tg = pc_setting_line($c, $hd['productcosting_linecode'], 'target_margin_pct', $date);
    pc_insert_dt($c, $id, array('type' => 'MARKET', 'seq' => (int)pc_val($c, "SELECT IFNULL(MAX(productcostingdt_seq), 0) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'MARKET'", 0) + 10,
        'code' => $code, 'name' => $code, 'Currency_Code' => $cu ? $cu['txt'] : null, 'factor' => $g('fx_per_unit'), 'pct1' => $g('tax_pct'), 'pct2' => $g('discount_pct'),
        'qty' => $g('sd_per_unit'), 'qty2' => $g('rounding_step'), 'flag' => ($g('prices_incl_tax') == 1 ? 1 : 0), 'pct3' => ($tg && $tg['num'] !== null) ? (float)$tg['num'] : null,
        'remark' => $cu ? 'From settings' : 'Not in settings'), $err);
    $msg = "Market $code added";
}

if ($action == 'delrow' || $action == 'topkg' || $action == 'tomat') {
    $r = pc_dt_of($c, $id, $rowId);
    if (!$r || $r['productcostingdt_type'] == 'PARAM' || ($r['productcostingdt_parent'] && $action != 'delrow')) pc_fail($c, $id, 'Line not found');
    if ($action == 'delrow') {
        pc_exec($c, "DELETE FROM productcostingdt WHERE productcosting_id = $id AND (productcostingdt_id = $rowId OR productcostingdt_parent = $rowId)", $err);
        $msg = 'Line removed';
    } elseif ($action == 'topkg' && $r['productcostingdt_type'] == 'MAT') {
        pc_exec($c, "DELETE FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_parent = $rowId", $err);
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_type = 'PKG', productcostingdt_section = 'OTHER', productcostingdt_basis = 'CARTON', productcostingdt_sfgmode = NULL,
                productcostingdt_unit2 = productcostingdt_unit, productcostingdt_factor = 1, productcostingdt_qty = NULL, productcostingdt_pct1 = NULL, productcostingdt_pct2 = NULL,
                productcostingdt_pct3 = 0, productcostingdt_amount = NULL, productcostingdt_amount2 = NULL, productcostingdt_amount3 = NULL
            WHERE productcostingdt_id = $rowId", $err);
        $msg = $r['Item_Code'] . ' moved to Packaging: enter its usage, basis and waste';
    } elseif ($action == 'tomat' && $r['productcostingdt_type'] == 'PKG') {
        $k = pc_kg_factor($c, $r['productcostingdt_unit2'], $r['Item_Code'], $date);
        pc_exec($c, "UPDATE productcostingdt SET productcostingdt_type = 'MAT', productcostingdt_section = NULL, productcostingdt_basis = NULL,
                productcostingdt_unit = productcostingdt_unit2, productcostingdt_factor = " . pc_n($k) . ", productcostingdt_qty = IFNULL(productcostingdt_recipeqty, 0),
                productcostingdt_pct3 = NULL, productcostingdt_amount = NULL, productcostingdt_amount2 = NULL, productcostingdt_amount3 = NULL,
                productcostingdt_sfgmode = CASE WHEN productcostingdt_itemtype = 'SFG' THEN 'AVG' ELSE NULL END
            WHERE productcostingdt_id = $rowId", $err);
        $msg = $r['Item_Code'] . ' moved to Materials: check its quantity per mix and section';
    }
}

if ($action == 'refreshprices') {
    $n = 0;
    foreach (pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type IN ('MAT', 'PKG') AND Item_Code IS NOT NULL") as $r) {
        $it = pc_item($c, $r['Item_Code']);
        if (!$it) continue;
        list($avg, $last) = pc_erp_price($c, $it, $hd['productcosting_pricedate'], $cur);
        $set = array("productcostingdt_priceorig = " . pc_n($avg), "productcostingdt_lastpurchase = " . pc_n($last), "productcostingdt_pricedate = " . pc_s($c, $hd['productcosting_pricedate']));
        // manual estimates and confirmed zeros are decisions of the user: they are kept, only the ERP reference is updated
        if (in_array($r['productcostingdt_review'], array('ERP', 'ZERO_PENDING'))) {
            $set[] = "productcostingdt_rate = " . pc_n($avg);
            $set[] = "productcostingdt_review = " . pc_s($c, $avg > 0 ? 'ERP' : 'ZERO_PENDING');
            $set[] = "productcostingdt_pricesource = 'ERP_AVG'";
            $n++;
        }
        pc_exec($c, "UPDATE productcostingdt SET " . implode(', ', $set) . " WHERE productcostingdt_id = " . (int)$r['productcostingdt_id'], $err);
    }
    $msg = "ERP prices refreshed on " . pc_date_show($hd['productcosting_pricedate']) . " for $n line(s); estimates and confirmed zeros were kept";
}

if ($action == 'reloadrecipe') {
    $keep = array();
    $expandItems = array();
    foreach (pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'MAT' AND productcostingdt_parent IS NULL") as $o) {
        $k = array('section' => $o['productcostingdt_section'], 'pct1' => $o['productcostingdt_pct1'] === null ? null : (float)$o['productcostingdt_pct1'],
            'pct2' => $o['productcostingdt_pct2'] === null ? null : (float)$o['productcostingdt_pct2'],
            'factor' => $o['productcostingdt_factor'] === null ? null : (float)$o['productcostingdt_factor']);
        if (in_array($o['productcostingdt_review'], array('ESTIMATED', 'CONFIRMED_ZERO')))
            $k += array('rate' => (float)$o['productcostingdt_rate'], 'review' => $o['productcostingdt_review'], 'pricesource' => $o['productcostingdt_pricesource'],
                'reviewby' => $o['productcostingdt_reviewby'], 'reviewdate' => $o['productcostingdt_reviewdate'], 'remark' => $o['productcostingdt_remark']);
        $keep[strtoupper($o['Item_Code'])] = $k;
        if ($o['productcostingdt_sfgmode'] == 'RECIPE') $expandItems[strtoupper($o['Item_Code'])] = 1;
    }
    pc_exec($c, "DELETE FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'MAT'", $err);
    $factor = (float)pc_val($c, "SELECT IFNULL(productcostingdt_qty, 1) FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'PARAM' AND productcostingdt_code = 'recipe_mix_factor'", 1);
    $n = pc_load_recipe($c, $hd, $factor > 0 ? $factor : 1, $err, $keep);
    foreach (pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $id AND productcostingdt_type = 'MAT' AND productcostingdt_parent IS NULL") as $p) {
        if (isset($expandItems[strtoupper($p['Item_Code'])])) {
            pc_exec($c, "UPDATE productcostingdt SET productcostingdt_sfgmode = 'RECIPE' WHERE productcostingdt_id = " . (int)$p['productcostingdt_id'], $err);
            pc_expand_sfg($c, $hd, $p, $err);
        }
    }
    if ($n == 0) pc_fail($c, $id, 'No valid recipe on ' . pc_date_show($date) . ': nothing was changed');
    $msg = "Recipe reloaded ($n line(s)); section, moisture, variance, kg factor, estimates and confirmed zeros kept per item; packaging lines unchanged";
}

$res = pc_recalc_store($c, $id, $err);
if ($err != '') pc_fail($c, $id, 'Not saved: ' . $err);

mysqli_commit($c);
pc_back($id, $msg);