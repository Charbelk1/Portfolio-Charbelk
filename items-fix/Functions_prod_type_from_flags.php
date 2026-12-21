<?php
/* Replacement for the three functions below in the shared functions file (the one that defines prod_rq / prod_gate / proddiv_*).
   Delete the old prod_type_sql(), prod_item_type() and prod_save_type() and paste these in their place.
   The Item Type of an ITEM is derived from the item checkboxes (Item_Pack, Item_SemiFinished, Item_Production),
   the same rule the Items form uses to save it. items.items_type is no longer read.
   The type of a production DOCUMENT (Production_ItemType) is unchanged. */

function prod_type_sql($a = 'Items', $col = 'items_type')
{
	if ($col === 'items_type')
		return "(CASE WHEN IFNULL($a.Item_Pack,0)=1 THEN 'PACKING' WHEN IFNULL($a.Item_SemiFinished,0)=1 THEN 'SEMIFINISHED' WHEN IFNULL($a.Item_Production,0)=1 THEN 'FINISHEDGOOD' ELSE 'RAWMATERIAL' END)";
	return "UPPER(TRIM(IFNULL($a.$col,'')))";
}

/* Item Type of an item, upper case: null when the item does not exist. */
function prod_item_type($c, $code)
{
	$code = mysqli_real_escape_string($c, $code);
	$r = mysqli_query($c, "SELECT " . prod_type_sql('Items') . " FROM Items WHERE Item_Code='$code' LIMIT 1");
	$row = $r ? mysqli_fetch_row($r) : null;
	return $row ? (string)$row[0] : null;
}

/* Saves the Item Type on a new production header and verifies it (only change: the item type now comes from the checkboxes). */
function prod_save_type($c, $table, $id, $mode, $srcId = 0)
{
	$want = prod_type_of_mode($mode);
	$t = strtolower($table) === 'production' ? 'production' : 'temp_production';
	$id = (float)$id;
	if ($id <= 0) return 'The Item Type of the document could not be saved. Nothing was created.';
	if ((float)$srcId > 0) {
		$have = prod_doc_type($c, $srcId);
	} else {
		$r = mysqli_query($c, "SELECT " . prod_type_sql('i') . " FROM $t p JOIN Items i ON i.Item_Code = p.Item_Code WHERE p.Production_ID = $id");
		$row = $r ? mysqli_fetch_row($r) : null;
		$have = $row ? (string)$row[0] : null;
	}
	if ($have === null) return 'The Item Type of the document could not be determined: no output item. Nothing was created.';
	if ($have !== $want) return 'The output item cannot be used in ' . prod_title($mode) . '. ' . prod_type_msg($have, $mode) . ' Nothing was created.';
	if (!mysqli_query($c, "UPDATE $t SET Production_ItemType = '$want' WHERE Production_ID = $id AND TRIM(IFNULL(Production_ItemType,'')) = ''")) return 'The Item Type of the document could not be saved. Nothing was created.';
	$r = mysqli_query($c, "SELECT UPPER(TRIM(IFNULL(Production_ItemType,''))) FROM $t WHERE Production_ID = $id");
	$row = $r ? mysqli_fetch_row($r) : null;
	return ($row && $row[0] === $want) ? '' : 'The Item Type of the document could not be saved. Nothing was created.';
}
