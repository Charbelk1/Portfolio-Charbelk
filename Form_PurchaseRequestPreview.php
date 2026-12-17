<?php
session_start();


/////////////////////////////////////////////////////// 
//BLOCK USED TO REDIRECT TO COMPANY SPECIFIC REPORTS//
/////////////////////////////////////////////////////
 $curfolder = substr(getcwd(), strrpos(getcwd(), '\\') + 1);
 $curfolder = strtolower($curfolder);
 if ($curfolder == "contract")
 {
$pagename = basename($_SERVER['REQUEST_URI']);
$pagenamewithoutparams =  basename($_SERVER['PHP_SELF']);
$CompYear = explode('_',$_SESSION["dbName"]);
$companyname = strtoupper($CompYear[0]);
$clientrelatedpage = getcwd()  . "\\" .$companyname . "\\".$$pagenamewithoutparams  ;

 
if (file_exists($clientrelatedpage.$pagenamewithoutparams )) {
header("location:$companyname/$pagename");
} 

if (!file_exists($clientrelatedpage)) {
    mkdir($clientrelatedpage, 0777, true);
}
	
}
////////////////////////////////////////////////////////////////////////////////////////// 
///adjust include,css, javascript library etc... in cloned report ex ////////////////////
// $success = include "config.inc.php"; if (!$success) {include "../config.inc.php";}///
//js exemplage <script src = '../scriptname.js' >  </script>     //////////////////////
//////////////////////////////////////////////////////////////////////////////////////




if($_SESSION['dbName']==""){
header("location:../index.php");
}

$success = include "config.inc.php"; if (!$success) {include "../config.inc.php";}

$connection = mysql_connect($config['dbServer'],$config['dbUser'],$config['dbPass'],true,65536) or die("Could not connect to DB");
mysql_select_db($_SESSION['dbName'],$connection) or die("Could not find DB");

$query_setup  = "select company_name, company_memo, DecimalBase, Setup_VatPercentage, setup_invoiceremarks from setup";
$result_setup = mysql_query($query_setup, $connection); 
$row_setup    = mysql_fetch_array($result_setup);
extract($row_setup);
print <<<HERE
<html>
<head>
<title>PURCHASE REQUEST REPORT</title>
</head>
<body>
HERE;
$ItemNHIL = 0; $ItemGetFund = 0; $vat_per = 0; $calculation = 0; $vat_label = '';
$querydist="select 	vat_label as vat_label,ifnull(SUBSTRING_INDEX(distmethod , '|', 1), 0 ) AS ItemNHIL,ifnull(SUBSTRING_INDEX(distmethod , '|', -1),0)  AS ItemGetFund, ifnull(vat_per,0) as vat_per, ifnull(calculation,0) as calculation from multiplevat_setup where vat_id = (select multivat_id from prequest where PRqst_id= ".$_GET['PrequestId'].")";
$resultdist=mysql_query($querydist,$connection) or die(mysql_error());
while($rowdist=mysql_fetch_array($resultdist)){
	extract($rowdist);
}
$query = " Select PRqst_id, PRqst_Reference, Date_Format(PRqst_Date,'%d/%m/%Y') As PRqstDate, ".
	         " Date_Format(PRqst_RequestDate,'%d/%m/%Y') As RequestDate, PRqst_RequestBy, PRqst.Currency_code As CurrencyCode, ".
			 " null As SupplierCode, null As SupplierName, null, ".
			 " null, null, PRqst_Remark, PRqst.Project_Code As ProjectCode, Project_Name, PRqst.Costcent_code As Costcentcode, Costcent_name,  ".
			 " null, if(ifNull(PRqst_Import,0)=0, 'Local', 'Export') As PRqstCategory, ".
			 " if(ifNull(PRqst.PRqst_Status,'A')='A','Approved',if(ifNull(PRqst.PRqst_Status,'A')='P','Pending',if(ifNull(PRqst.PRqst_Status,'A')='R','Rejected','Canceled'))) As PRqstStatus, ".
			 " Status_Remark, if(PRqst_confirmed=1,'Yes','No') As PRqstConfirmed, PRqst_DeliveryPlace, PRqst_DeliveryContact,  ".
			 " Round(ifNull(PRqst_Taxable,0), ".$DecimalBase.") As PRqstTaxable, Round(ifNull(PRqst_NoneTaxable,0), ".$DecimalBase.") As PRqstNoneTaxable, ".
			 " Round(ifNull(PRqst_Total,0), ".$DecimalBase.") As GrossTotal, ".
			 " Round(ifNull(PRqst_DiscountPer,0), ".$DecimalBase."), Round(ifNull(PRqst_DiscountAmount,0), ".$DecimalBase.") As PRqstDiscountAmount,  ".
			 " ifNull(PRqst_VATChckbx,0) As PRqst_VatChkbx, Round(ifNull(PRqst_Vat,0), ".$DecimalBase.") As PRqst_VAT, ".
			 " Round((IfNull(PRqst_Total,0) + (IfNull(PRqst_Total,0)*5/100) + IfNull(PRqst_Vat,0) - IfNull(PRqst_DiscountAmount,0) + (ifNull(PRqst_Tax1,0) + ifNull(PRqst_Tax2,0) + ifNull(PRqst_Tax3,0) + ifNull(PRqst_Tax4,0) + ifNull(PRqst_Tax5,0))), ".$DecimalBase.") As PRqst_NetTotal,  ".
			 " Round((ifNull(PRqst_Tax1,0) + ifNull(PRqst_Tax2,0) + ifNull(PRqst_Tax3,0) + ifNull(PRqst_Tax4,0) + ifNull(PRqst_Tax5,0)), ".$DecimalBase.") As PRqst_TotalTaxes, ifnull(Prqst_Tax1, 0) as Prqst_Tax1  ".
			 " From Prequest as PRqst ".
			 " Left Join Project on PRqst.Project_Code = Project.Project_Code ".
			 " Left Join CostCent on PRqst.Costcent_code = CostCent.CostCent_Code ".
	         " Where PRqst_ID = ".$PrequestId;
			 
	//echo$query;		 
	$result=mysql_query($query,$connection) or die(mysql_error());

	while($rows=mysql_fetch_array($result)){
		extract($rows);
	}

	////////////////// SUPPLIER INFO //////////////////
	$SupplierCode = ''; $SupplierName = ''; $SupplierAddress = '';
	$Supplier_Telephone1 = ''; $Supplier_Telephone2 = ''; $Supplier_VAT = 0; $SupplierVatNo = '';
	$resreq = mysql_query("select * from prequest where PRqst_ID = ".intval($PrequestId), $connection);
	if ($resreq && ($rowreq = mysql_fetch_assoc($resreq))) {
		$rowreq = array_change_key_case($rowreq, CASE_LOWER);
		$SupplierCode = isset($rowreq['supplier_code']) ? $rowreq['supplier_code'] : '';
	}
	if ($SupplierCode != '') {
		$ressup = mysql_query("select * from Suppliers where Ledger_Number = '".mysql_real_escape_string($SupplierCode, $connection)."'", $connection);
		if ($ressup && ($rowsup = mysql_fetch_assoc($ressup))) {
			$rowsup = array_change_key_case($rowsup, CASE_LOWER);
			$SupplierName        = isset($rowsup['ledger_name'])      ? $rowsup['ledger_name']      : '';
			$SupplierAddress     = isset($rowsup['supplier_address']) ? $rowsup['supplier_address'] : '';
			$Supplier_Telephone1 = isset($rowsup['supplier_telephone1']) ? $rowsup['supplier_telephone1'] : '';
			$Supplier_Telephone2 = isset($rowsup['supplier_telephone2']) ? $rowsup['supplier_telephone2'] : '';
			$Supplier_VAT        = isset($rowsup['supplier_vat'])     ? $rowsup['supplier_vat']     : 0;
			$SupplierVatNo       = isset($rowsup['supplier_vatno'])   ? $rowsup['supplier_vatno']   : '';
		}
	}
echo "<table width=800>
<tr>
<td width=50%><img src='LogoFile.php' width=180 /></td>
<td width=50% style='text-align: center; font-family: Arial; font-size: 40px;  color: #a6a6a6;'>Purchase Request</td>
</tr>
</table>
<table width=800>
<tr style='height: 20px'>
<td></td>
</tr>
</table>
<table width=800>
<tr>
<td width=500 style='font-family: Arial; font-size: 14px'><i><b><u>$company_name</u></b></i>
<br><b>
<pre>$company_memo</pre>
</td>
<td style='width: 300px; vertical-align: top;'>
<table width=100%>
<tr>
<td style='text-align: right; font-weight: bold; font-size: 12px; font-family: Arial; width:120px'>DATE:</td>
<td style='width: 20px'></td>
<td style='width: 160px; font-family: Arial; font-size: 13px'>$PRqstDate</td>
</tr>
<tr>
<td style='text-align: right; font-weight: bold; font-size: 12px; font-family: Arial; width:120px'>Invoice #:</td>
<td style='width: 20px'></td>
<td style='width: 160px; font-family: Arial; font-size: 13px'>$PRqst_Reference</td>
</tr>
<tr>
<td style='text-align: right; font-weight: bold; font-size: 12px; font-family: Arial; width:120px'>Supplier ID:</td>
<td style='width: 20px'></td>
<td style='width: 160px; font-family: Arial; font-size: 13px'>$SupplierCode</td>
</tr>
</table>
</td>
</tr>
<tr style='height: 15px'>
<td></td>
</tr>
</table>
<table width=800>
<tr>
<td style='font-weight: bold; font-size: 13px; font-family: Arial'>Bill From:</td>
</tr>
</table>
<table width=800>
<tr>
<td style='font-size: 13px; font-family: Arial' width=55>Name</td>
<td style='font-size: 13px; font-family: Arial' width=745>: $SupplierName</td>
</tr>
<tr>
<td style='font-size: 13px; font-family: Arial' width=55>Address</td>
<td style='font-size: 13px; font-family: Arial' width=745>: $SupplierAddress</td>
</tr>
<tr>
<td style='font-size: 13px; font-family: Arial' width=55>Phone</td>
<td style='font-size: 13px; font-family: Arial' width=745>: ".trim($Supplier_Telephone1." ".$Supplier_Telephone2)."</td>
</tr>";
if($Supplier_VAT == 1 && $SupplierVatNo != ''){
echo"<tr>
<td style='font-size: 13px; font-family: Arial' width=55>VAT #</td>
<td style='font-size: 13px; font-family: Arial' width=745>: $SupplierVatNo</td>
</tr>";
}
echo "<tr style='height: 15px'>
<td colspan=2></td>
</tr>";
echo "<tr>
<td colspan=2 style='font-size: 13px; font-family: Arial; font-weight: bold'>Comments or special instructions:</td>
</tr>";
echo "<tr style='height: 15px'>
<td colspan=2></td>
</tr>";
echo"</table>";
echo "<table width=800 style='border-collapse:collapse'>";
echo "<tr >";
	echo "   <th align='left' style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; background: #d0d0d0'>Code</th>";
	echo "   <th align='left' style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 285px; background: #d0d0d0 '>Description</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 50px; background: #d0d0d0 '>Qty</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; background: #d0d0d0 '>Unit Price</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; background: #d0d0d0 '>Disc.</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; background: #d0d0d0 '>Total Price</th>";
	echo "</tr>";
	$bright='border-right:black solid 1px;';
	$brleft='border-left:black solid 1px;';
	$brtop='border-top:black solid 1px;';
	$brbottom='border-bottom:black solid 1px;';
	$querydt = " Select PRqstDt.PRqstDt_ID, PRqstDt.Item_CodePacked, PRqstDt.Item_code As ItemCode, Items.Item_Description As ItemDescription, if(Items.Item_NonStock=1, PRqstDt_Remark, '') As PRqstDtRemark, ".
			   " PRqstDt.Warehouse_Code  As WarehouseCode, PRqstDt_Remark, PRqstDt_Quantity, Round(PRqstDt_Price, ".$DecimalBase.") As PRqstDtPrice, Round(PRqstDt_PriceTTC, ".$DecimalBase.")  As PRqstDtPriceTTC, ".
			   " Round(PRqstDt_Discount, ".$DecimalBase.") As PRqstDtDiscountPer, ".
			   " Round(((PRqstDt_Quantity*PRqstDt_Price)-((PRqstDt_Quantity*PRqstDt_Price*ifNull(PRqstDt_Discount,0))/100)), ".$DecimalBase.") As PRqstDtTotal, ".
			   " Round(((PRqstDt_Quantity*PRqstDt_PriceTTC)-((PRqstDt_Quantity*PRqstDt_PriceTTC*ifNull(PRqstDt_Discount,0))/100)), ".$DecimalBase.") As PRqstDtTotalTTC, width, PRqstDt.item_length as item_length, height ".
			   " From prequestdt as PRqstDt Left Join Items on PRqstDt.Item_code = Items.Item_code ".
			   " Where PRqstDt.PRqst_id = ".$PrequestId;
	$resultdt = mysql_query($querydt, $connection);
	$total_beforediscount=0;
	$total_discountamount=0;
	$total_discountamount_oninvoice=0;
	while($rowdt = mysql_fetch_array($resultdt)){
		extract($rowdt);
		$total_beforediscount = $total_beforediscount + ($PRqstDt_Quantity*$PRqstDtPrice);
		$total_discountamount = $total_discountamount + ($PRqstDt_Quantity*$PRqstDtPrice);
		$total_discountamount_oninvoice = $total_discountamount_oninvoice + ($PRqstDt_Quantity*$PRqstDtPrice);
		
		echo "<tr >";
	echo "   <th align='left' style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; vertical-align: top; '>$ItemCode</th>";
	echo "   <th align='left' style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 285px; vertical-align: top;'>$ItemDescription</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 50px; vertical-align: middle; '>$PRqstDt_Quantity</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; vertical-align: middle; text-align: right;'>".number_format($PRqstDtPrice, $DecimalBase)."</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; vertical-align: middle; text-align: right;'>$PRqstDtDiscountPer %</th>";
	echo "	 <th align='center'  style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; vertical-align: middle; text-align: right;'>".number_format($PRqstDtTotal, $DecimalBase)."</th>";
	echo "</tr>";

	$queryitemdt = "select ifnull(ItemParam_name,prequestAttributes.ItemParam_Code), PrequestAttr_value from prequestAttributes
	left join itemsparam on itemsparam.ItemParam_Code=prequestAttributes.ItemParam_Code
	where prqstdt_id=$PRqstDt_ID and ifnull(PrequestAttr_value,'') !='';";
$resitemdt = mysql_query($queryitemdt,$connection);
$numitems = mysql_num_rows($resitemdt);


$t=0;
while($rowitemdt = mysql_fetch_array($resitemdt)){


echo "<tr><td  align='right' style='font-size: 11pt;$brleft;$bright;$brbottom' valign='top'></td>
<td style='font-size: 11pt;$bright;$brbottom;' colspan=1>$rowitemdt[0] &nbsp;&nbsp;&nbsp;
$rowitemdt[1]</td>
<td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>"; 
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'></td>";
echo "  <td align='right' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>"; 

echo"</tr>";


}

	if($width != '' && $width != 0){
echo "<tr>";

echo "	<td align='right' style='font-size: 12px;$brleft;$bright;$brbottom' valign='top'>&nbsp;</td>";
echo "  <td align='left' style='font-size: 12px;$brbottom ' colspan=1 valign='top'>Item Width </td>";
echo "  <td align='left' style='font-size: 12px;$bright;$brbottom ' colspan=1 valign='top'>$width </td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>"; 
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'></td>";

echo "</tr>";
}
if($item_length != '' && $item_length != 0){
echo "<tr>";

echo "	<td align='right' style='font-size: 12px;$brleft;$bright;$brbottom' valign='top'>&nbsp;</td>";
echo "  <td align='left' style='font-size: 12px;$brbottom ' valign='top'>Item Length </td>";
echo "  <td align='left' style='font-size: 12px;$bright;$brbottom ' valign='top'>$item_length </td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>"; 
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'></td>";

echo "</tr>";
}
if($height != '' && $height != 0){
echo "<tr>";
echo "	<td align='right' style='font-size: 12px;$brleft;$bright;$brbottom' valign='top'>&nbsp;</td>";
echo "  <td align='left' style='font-size: 12px;$brbottom ' valign='top'>Item Height </td>";
echo "  <td align='left' style='font-size: 12px;$bright;$brbottom ' valign='top'>$height </td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>";
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'>&nbsp;</td>"; 
echo "  <td align='center' style='font-size: 14px;$bright;$brbottom ' colspan = '1'  valign='top'></td>";

echo "</tr>";
}
	}
	//echo $total_discountamount_oninvoice;

	// Taxation (same logic as Form_PurchasePreview.php)
	$Subtotal      = $total_beforediscount - $PRqstDiscountAmount;
	$nhil_amt      = $Subtotal*$ItemNHIL/100;
	$getfund_amt   = $Subtotal*$ItemGetFund/100;
	$covid_amt     = $Prqst_Tax1;
	$taxable_supply = $Subtotal + $nhil_amt + $getfund_amt + $covid_amt;
	if ($vat_per > 0) {
		// calculation = 1 : VAT on the taxable supply (levies included), otherwise VAT on the subtotal only
		$vat_amt = ($calculation == 1) ? $taxable_supply*$vat_per/100 : $Subtotal*$vat_per/100;
		$vat_label_pct = $vat_per;
	} else {
		$vat_amt = $PRqst_VAT;
		$vat_label_pct = $Setup_VatPercentage;
	}
	$total_afterdiscount = $taxable_supply + $vat_amt;

	$lblstyle = "border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; background: #d0d0d0; text-align: right; border-bottom: none; border-top: none; font-weight: bold";
	$valstyle = "border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; vertical-align: middle; text-align: right; border-bottom: none; border-top: none";

	echo "<tr>
	<td colspan=5 style='$lblstyle; border-top: solid 1px #000000'>Gross Total</td>
	<td style='$valstyle; border-top: solid 1px #000000'>".number_format($total_beforediscount, $DecimalBase)."</td>
	</tr>
	<tr>
	<td colspan=5 style='$lblstyle'>Discount</td>
	<td style='$valstyle'>".number_format($PRqstDiscountAmount, $DecimalBase)."</td>
	</tr>";
	if ($ItemGetFund > 0) {
		echo "<tr>
		<td colspan=5 style='$lblstyle'>GET FUND ($ItemGetFund %)</td>
		<td style='$valstyle'>".number_format($getfund_amt, $DecimalBase)."</td>
		</tr>";
	}
	if ($ItemNHIL > 0) {
		echo "<tr>
		<td colspan=5 style='$lblstyle'>NHIL ($ItemNHIL %)</td>
		<td style='$valstyle'>".number_format($nhil_amt, $DecimalBase)."</td>
		</tr>";
	}
	if ($covid_amt > 0) {
		echo "<tr>
		<td colspan=5 style='$lblstyle'>Covid levy (1%)</td>
		<td style='$valstyle'>".number_format($covid_amt, $DecimalBase)."</td>
		</tr>";
	}
	echo "<tr>
	<td colspan=5 style='$lblstyle'>Taxable Supply</td>
	<td style='$valstyle'>".number_format($taxable_supply, $DecimalBase)."</td>
	</tr>
	<tr>
	<td colspan=5 style='$lblstyle'>VAT $vat_label_pct%</td>
	<td style='$valstyle'>".number_format($vat_amt, $DecimalBase)."</td>
	</tr>
	<tr>
	<td colspan=5 style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 76px; background: #d0d0d0; text-align: right; font-weight: bold; border-top: none'>NET Total</td>
	<td style='border: solid 1px #000000; font-family: Arial; font-size: 13px; padding: 5px; width: 100px; vertical-align: middle; text-align: right;  border-top: none'>".number_format($total_afterdiscount, $DecimalBase)."</td>
	</tr>";
	echo "
	<tr style='height: 35px'>
	<th colspan=6></th>
	</tr>
	</tr>
	<tr>
	<td colspan=6 style='font-size: 13px; font-weight: none; font-family: Arial'>$setup_invoiceremarks</td>
	</tr>
	<tr style='height: 45px'>
	<th colspan=6></th>
	</tr>
	<tr>
	<th colspan=6 style='font-size: 14px; font-family: Arial'>THANK YOU FOR YOUR BUSINESS!</th>
	</tr>
	";
echo"</table>";
print <<<HERE
<script>
window.print();
</script>
</body>
</html>
HERE;
?>