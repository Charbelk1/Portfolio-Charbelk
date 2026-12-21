<?php

session_start();
header("Content-type: text/html; charset=".$_SESSION['encodingmode']);
if($_SESSION['dbName']==""){
header("location:../index.php");
}


include("config.inc.php");

$connection = mysqli_connect($config['dbServer'],$config['dbUser'],$config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
	

if(	$_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8'){
	mysqli_query($connection, "SET NAMES 'utf8'"); 
	mysqli_query($connection, 'SET CHARACTER SET utf8'); 
	mysqli_set_charset($connection, 'utf8');
}

if($formnbr == 1){
	include("function.inc.php");
	$PRef2 = $_GET['PRef2'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	$SearchDealer = $_GET['SearchDealer'];	 
	echo "[BRK]";
	List_Agents_orderbycode2($PRef2,$SearchDealer, $startrange, $perpage, $_SESSION['params'], $connection);
}

if($formnbr == 2){
	include("function.inc.php");
	$PRef = $_GET['PRef'];
	$filter_by_per = $_GET['filter_by_per'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	List_Agents_orderbycode1($PRef, $filter_by_per, $startrange, $perpage, $_SESSION['params'], $connection);
}

if($formnbr == 3){
	include("function.inc.php");
	$PItem_Description = $_GET['PItem_Description'];
	$PExact = $_GET['PExact'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	List_SorItems($PItem_Description, $PExact, $startrange, $perpage, $_SESSION['params'], $connection);
}
if($formnbr == 4){
	include("function.inc.php");
	$PItem_Description = $_GET['PItem_Description'];
	 
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	Form_ListItems($PItem_Description, $startrange, $perpage, $_SESSION['params'], $connection);
}

if($formnbr == 5){
	include("function.inc.php");
	$PLedger_Name = $_GET['PLedger_Name'];
	$SearchDealer = $_GET['SearchDealer'];	 
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	select_ledger($PLedger_Name,$SearchDealer, $startrange, $perpage, $_SESSION['params'], $connection);
}
if($formnbr == 7){
	
	$PLedger_Name = $_GET['PLedger_Name'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	List_Supplier($PLedger_name, $startrange, $perpage, $_SESSION['params'], $connection);
}
if($formnbr == 8){
	$PItem_Description = $_GET['PItem_Description'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	select_item($PItem_Description, $startrange, $perpage, $_SESSION['params'], $connection);
}
if($formnbr == 9){
	include("function.inc.php");
	$PLedger_Name = $_GET['PLedger_Name'];
	$is_percentage = $_GET['is_percentage'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage'];
	echo "[BRK]";
	List_SorClient($PLedger_Name, $is_percentage, $startrange, $perpage, $_SESSION['params'], $connection);
}
if($formnbr == 10){
	include("function.inc.php");
	$PLedger_Name = $_GET['PLedger_Name'];
	$is_percentage = $_GET['is_percentage'];
	$startrange = $_GET['startrange'];
	$perpage = $_GET['perpage']; 
	echo "[BRK]";
	List_SorKeyline($PLedger_Name, $is_percentage, $startrange, $perpage, $params, $connection);
}
if (!function_exists('ConvertCurrency')) {
function ConvertCurrency($FromCurr, $ToCurr, $FromDate, $Amount, $connection)
{
	$query = "SELECT ifNull(convertcurfunc('".$FromCurr."', '".$ToCurr."', '".$FromDate."', 0, 0, '', '', ifNull($Amount,0)),0) From Dual ";
	$result = mysqli_query($connection, $query);
	$row = mysqli_fetch_row($result);
	//echo $query;exit;
	Return	$row[0];

}
}
function List_Agents_orderbycode($PRef2, $startrange, $perpage, $params, $connection){
	$str 					= $params['str'];
	$Module_BelongsToGroup	= $params['Module_BelongsToGroup'];
	$FI_BelongsToGrp		= $params['FI_BelongsToGrp'];
	$ledgerinclude			= $params['ledgerinclude'];
	$numrow					= $params['numrow'];
	$filter_CrDb			= $params['filter_CrDb'];
	$TransType				= $params['TransType'];
	$CashBank				= $params['CashBank'];
	$ModuleCashBank			= $params['ModuleCashBank'];
	$grid_color1			= $params['grid_color1'];
	$grid_color2			= $params['grid_color2'];
	
	echo"<table border='0' style='table-layout:fixed' width=100%>

	  <col width=3%>
	  <col width=15%>
	  <col width=76%>";
	echo"  <tr bgcolor='#CCD8E6'>
	  
		<td  height='25' align='left'  colspan=2><span class='style25'>Code </span></td>
		<td  height='25' align='center'><span class='style25'>Name </span></td>
		
	  </tr>";
		

	
if ($str == 4 || $str==5) {
	$querysearch="select ledger.ledger_number,ledger_name,Ledger_grpdet, ledger.currency_code from ledger";
	 
	$querysearch=$querysearch." where Ledger_grpdet=0";
	
	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";
	
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";
	
	$PRef = cleanSrchStr($PRef);
	$PRef2 = cleanSrchStr($PRef2);
	$querysearch=$querysearch." and (if('$PRef' = '', 1=1,ledger_number like ".GetSQLValueString('%'.$PRef.'%','text').") and if('$PRef' = '', 1=1,ledger_name like ".GetSQLValueString('%'.$PRef2.'%','text').") ) order by ledger_number";
}
	
else{ 
	if ($str == 1 || $str==7)
		$querysearch="select ledger_number,ledger_name from ledger where Ledger_grpdet=0 and ledger_type=1";
	else if ($str == 2 || $str == 3  || $str ==18 || $str ==19 )
		$querysearch="select ledger_number,ledger_name,ledger_type from ledger where Ledger_grpdet=1 ";	
	else if ($str ==27 || $str == 22 || $str == 33 || $str == 36 || $str == 37 || $str == 34 || $str == 31 || $str == 24 || $str == 26 || $str == 28 || $str == 29 || $str == 30 || $str == 32 || $str == 35 || $str ==9 || $str ==10 || $str ==11 || $str ==12 || $str ==13 || $str ==14 || $str ==15 || $str ==16 || $str ==17 || $str ==25){
		$querysearch="select ledger.ledger_number,ledger.ledger_name,ledger_type,ledger.currency_code from ledger ";
		if($showCustomer==1 &&  ($str == 22 || $str == 31) ) { 
		 
		}			
		if(($str == 22  || $str == 31) && $numrow >0)  
			$querysearch=$querysearch." inner join ledgerFilter on ( ledger.ledger_number between fromledgercode and toledgercode or (
									ledger.ledger_number like concat(fromledgercode,'%') or ledger.ledger_number like  concat(toledgercode,'%')))  
									and filter_type='$TransType' and filter_CrDb='".$filter_CrDb."' ";
		$querysearch=$querysearch." where Ledger_grpdet=0  ";
	} 
	else if($str == 8)
		$querysearch="select ledger_number,ledger_name,ledger_type,ledger.currency_code from ledger where 1=1";
	else if ($str == 6 || $str==20 || $str==21)
		$querysearch="select ledger_number,ledger_name from ledger where 1 = 1 ";
	else if ($str == 23) {
		$querysearch="select ledger.ledger_number,ledger.ledger_name,ledger_type,ledger.currency_code from ledger ";
	
		if ($ModuleCashBank == 1 && $CashBank != "" && $TransType != "") {
			$querysearch .= " Inner Join JourTypeButton on Ledger.Ledger_Number Between JourTypeButton.Ledger_NumberFrom and JourTypeButton.Ledger_NumberTo ".
							" And JourType_code = '".$TransType."' ".
							" And ifNull(JourTypeButton_CashBank,0) = $CashBank ";
		}
		if(($str == 23 ) && $numrow >0)  
			$querysearch=$querysearch." inner join ledgerFilter on ( ledger.ledger_number between fromledgercode and toledgercode or (
									ledger.ledger_number like concat(fromledgercode,'%') or ledger.ledger_number like  concat(toledgercode,'%'))) 
									and filter_type='$TransType' and filter_CrDb='".$filter_CrDb."' ";
		$querysearch .= " where Ledger_grpdet=0 ";
	}

	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";	
	
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";


	$PRef = cleanSrchStr($PRef);
	$PRef2 = cleanSrchStr($PRef2);
	$querysearch=$querysearch." and (if('$PRef2' = '', 1=1,
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2')
	) or if('$PRef2' = '', 1=1, 
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2')
	 )
	) order by ledger.ledger_number";

 
	

}

  //echo$querysearch; 
$resultsearch=mysqli_query($connection, $querysearch) or die(mysqli_error($connection) );
$totalrows = mysqli_num_rows($resultsearch);
	
if ($startrange=='')
	$startrange = 0;
if ($perpage=='')
	$perpage = 20;
		
$querysearch = $querysearch." limit ".$startrange.",".$perpage;
$resultsearch=mysqli_query($connection, $querysearch) or die(mysqli_error($connection) );		


while($rows=mysqli_fetch_array($resultsearch)){
		
	extract($rows);
	$ct+=1;

	if($ct%2==0)
		$Color="style='background-color:".$grid_color1."'";
	else			
		$Color="style='background-color:".$grid_color2."'";	
			




$desc=ereg_replace("'","%27",$rows[1]);

  echo"<tr $Color>
		<td align='left' colspan=2><a onclick=\"fillfield('$rows[0]','$desc','$rows[2]','$rows[3]');\" href='#'>$rows[0]</a></td>
	    <td ><a onclick=\"fillfield('$rows[0]','$desc','$rows[2]','$rows[3]');\" href='#'>$rows[1]</a></td>
    </tr>";
	
}
	
echo"   <tr><td colspan='3'>&nbsp;</td></tr>
		<tr><td colspan=3><table width='100%' border=0><tr><td width='260'>&nbsp;</td><td width='150' align='center'>";
		
	$diff= $startrange - $perpage;
	
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
	
	echo"</td><td width='150' align='center'>";
	
	
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
		
	echo"</td><td width='170'>&nbsp;</td></tr>"; 		
		
	echo "</table>";
}

function List_Agents_orderbycode2($PRef2,$SearchDealer, $startrange, $perpage, $params, $connection){
	$str 					= $params['str'];
	$Module_BelongsToGroup	= $params['Module_BelongsToGroup'];
	$FI_BelongsToGrp		= $params['FI_BelongsToGrp'];
	$ledgerinclude			= $params['ledgerinclude'];
	$numrow					= $params['numrow'];
	$filter_CrDb			= $params['filter_CrDb'];
	$TransType				= $params['TransType'];
	$CashBank				= $params['CashBank'];
	$ModuleCashBank			= $params['ModuleCashBank'];
	$grid_color1			= $params['grid_color1'];
	$grid_color2			= $params['grid_color2'];
	
	echo"<table border='0' style='table-layout:fixed' width=100%>

	  <col width=3%>
	  <col width=15%>
	  <col width=76%>";
	echo"  <tr bgcolor='#CCD8E6'>
	  
		<td  height='25' align='left'  colspan=2><span class='style25'>Code </span></td>
		<td  height='25' align='center'><span class='style25'>Name </span></td>
		
	  </tr>";


if ($str == 4 || $str==5) {
	$querysearch="select ledger.ledger_number,ledger_name,Ledger_grpdet, ledger.currency_code from ledger";
	
	$querysearch=$querysearch." where Ledger_grpdet=0";
	
	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";
	
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";
	
	$PRef = cleanSrchStr($PRef);
	$PRef2 = cleanSrchStr($PRef2);

	$querysearch=$querysearch." and (if('$PRef' = '', 1=1,ledger_number like ".GetSQLValueString('%'.$PRef.'%','text').") and if('$PRef' = '', 1=1,ledger_name like ".GetSQLValueString('%'.$PRef2.'%','text').") ) order by ledger_number";
}
	
else{ 
	if ($str == 1 || $str==7)
		$querysearch="select ledger_number,ledger_name from ledger where Ledger_grpdet=0 and ledger_type=1";
	else if ($str == 2 || $str == 3  || $str ==18 || $str ==19 )
		$querysearch="select ledger_number,ledger_name,ledger_type from ledger where Ledger_grpdet=1 ";	
	else if ($str ==27 || $str == 22 || $str == 33 || $str == 36 || $str == 37 || $str == 34 || $str == 31 || $str == 24 || $str == 26 || $str == 28 || $str == 29 || $str == 30 || $str == 32 || $str == 35 || $str ==9 || $str ==10 || $str ==11 || $str ==12 || $str ==13 || $str ==14 || $str ==15 || $str ==16 || $str ==17 || $str ==25){
		$querysearch="select ledger.ledger_number,ledger.ledger_name,ledger_type,ledger.currency_code from ledger ";
		if(($str == 22 || $str == 31) ) { 
			if($SearchDealer==1)
			$querysearch = $querysearch . "inner join customer on ledger.ledger_number = customer.ledger_number ";
			
		}			
		if(($str == 22  || $str == 31) && $numrow >0)  
			$querysearch=$querysearch." inner join ledgerFilter on ( ledger.ledger_number between fromledgercode and toledgercode or (
									ledger.ledger_number like concat(fromledgercode,'%') or ledger.ledger_number like  concat(toledgercode,'%')))  
									and filter_type='$TransType' and filter_CrDb='".$filter_CrDb."' ";
		$querysearch=$querysearch." where Ledger_grpdet=0  ";
	} 
	else if($str == 8)
		$querysearch="select ledger_number,ledger_name,ledger_type,ledger.currency_code from ledger where 1=1";
	else if ($str == 6 || $str==20 || $str==21)
		$querysearch="select ledger_number,ledger_name from ledger where 1 = 1 ";
	else if ($str == 23) {
		$querysearch="select ledger.ledger_number,ledger.ledger_name,ledger_type,ledger.currency_code from ledger ";
	
		if ($ModuleCashBank == 1 && $CashBank != "" && $TransType != "") {
			$querysearch .= " Inner Join JourTypeButton on Ledger.Ledger_Number Between JourTypeButton.Ledger_NumberFrom and JourTypeButton.Ledger_NumberTo ".
							" And JourType_code = '".$TransType."' ".
							" And ifNull(JourTypeButton_CashBank,0) = $CashBank ";
		}
		if(($str == 23 ) && $numrow >0)  
			$querysearch=$querysearch." inner join ledgerFilter on ( ledger.ledger_number between fromledgercode and toledgercode or (
									ledger.ledger_number like concat(fromledgercode,'%') or ledger.ledger_number like  concat(toledgercode,'%'))) 
									and filter_type='$TransType' and filter_CrDb='".$filter_CrDb."' ";
		$querysearch .= " where Ledger_grpdet=0 ";
	}

	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";	
	
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";


	$PRef = cleanSrchStr($PRef); 
	$PRef2 = cleanSrchStr($PRef2);
	if($SearchDealer==1)
	$querysearch= $querysearch." and (
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_card,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_telephone1,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_telephone2,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2%')
		or
		customer.customer_card like upper('%$PRef2%')
		 ) ";
		 else
	$querysearch=$querysearch." and (if('$PRef2' = '', 1=1,
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2')
	) or if('$PRef2' = '', 1=1, 
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef2')
	 )
	) order by ledger.ledger_number";

 
	

}

 // echo$querysearch; 
$resultsearch=mysqli_query($connection, $querysearch ) or die(mysqli_error($connection) );
$totalrows = mysqli_num_rows($resultsearch);
	
if ($startrange=='')
	$startrange = 0;
if ($perpage=='')
	$perpage = 20;
		
$querysearch = $querysearch." limit ".$startrange.",".$perpage;
$resultsearch=mysqli_query($connection, $querysearch ) or die(mysqli_error($connection) );		


while($rows=mysqli_fetch_array($resultsearch)){
		
	extract($rows);
	$ct+=1;

	if($ct%2==0)
		$Color="style='background-color:".$grid_color1."'";
	else			
		$Color="style='background-color:".$grid_color2."'";	
			




$desc=preg_replace("'","%27",$rows[1]);

  echo"<tr $Color>
		<td align='left' colspan=2><a onclick=\"fillfield('$rows[0]','$desc','$rows[2]','$rows[3]');\" href='#'>$rows[0]</a></td>
	    <td ><a onclick=\"fillfield('$rows[0]','$desc','$rows[2]','$rows[3]');\" href='#'>$rows[1]</a></td>
    </tr>";
	
}
	
echo"   <tr><td colspan='3'>&nbsp;</td></tr>
		<tr><td colspan=3><table width='100%' border=0><tr><td width='260'>&nbsp;</td><td width='150' align='center'>";
		
	$diff= $startrange - $perpage;
	
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
	
	echo"</td><td width='150' align='center'>";
	
	
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
		
	echo"</td><td width='170'>&nbsp;</td></tr>"; 		
		
	echo "</table>";
}

function List_Agents_orderbycode1($PRef, $filter_by_per, $startrange, $perpage, $params, $connection){
	$str 					= $params['str'];
	$Module_BelongsToGroup	= $params['Module_BelongsToGroup'];
	$FI_BelongsToGrp		= $params['FI_BelongsToGrp'];
	$ledgerinclude			= $params['ledgerinclude'];
	$numrow					= $params['numrow'];
	$filter_CrDb			= $params['filter_CrDb'];
	$TransType				= $params['TransType'];
	$CashBank				= $params['CashBank'];
	$ModuleCashBank			= $params['ModuleCashBank'];
	$grid_color1			= $params['grid_color1'];
	$grid_color2			= $params['grid_color2']; 
	
	echo"<table border='0' style='table-layout:fixed' width=100%>

	  <col width=3%>
	  <col width=15%>
	  <col width=76%>";
	echo "<tr bgcolor='#CCD8E6'>
	  		<td  height='25' align='left'   colspan=2><span class='style25'>Code </span></td>
			<td  height='25' align='center'><span class='style25'>Name </span></td>
		 </tr>";	
if ($str == 4 || $str==5) {
	$querysearch="select ledger.ledger_number,ledger_name,Ledger_grpdet, ledger.currency_code, ledger_activity from ledger";
		
	$querysearch=$querysearch." where Ledger_grpdet=0";
	
	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";
	$PRef = cleanSrchStr($PRef);
	$PRef2 = cleanSrchStr($PRef2);
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";
	$querysearch=$querysearch." and (
	
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef%')
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef%')
	
	) order by ledger_number";
}
	
else{
	if ($str == 1 || $str==7)
		$querysearch="select ledger_number,ledger_name from ledger where Ledger_grpdet=0 and ledger_type=1";
	else if ($str == 2 || $str == 3  || $str ==18 || $str ==19 )
		$querysearch="select ledger_number,ledger_name,ledger_type from ledger where Ledger_grpdet=1 ";	
	else if ($str == 22 || $str == 27 || $str == 24 || $str == 26 || $str ==8 || $str ==9 || $str ==10 || $str ==11 || $str ==12 || $str ==13 || $str ==14 || $str ==15 || $str ==16 || $str ==17 || $str ==25)
		$querysearch="select ledger_number,ledger_name,ledger_type,ledger.currency_code, ledger_activity from ledger where Ledger_grpdet=0 ";
	else if ($str == 6 || $str==20 || $str==21)
		$querysearch="select ledger_number,ledger_name from ledger where 1 = 1 ";
	else if ($str == 23) {
		$querysearch="select ledger_number,ledger_name,ledger_type,ledger.currency_code from ledger ";
		
		if ($ModuleCashBank == 1 && $CashBank != "" && $TransType != "") {
			$querysearch .= " Inner Join JourTypeButton on Ledger.Ledger_Number Between JourTypeButton.Ledger_NumberFrom and JourTypeButton.Ledger_NumberTo ".
							" And JourType_code = '".$TransType."' ".
							" And ifNull(JourTypeButton_CashBank,0) = $CashBank ";
		}
		
		$querysearch .= " where Ledger_grpdet=0 ";
	}

	if ($Module_BelongsToGroup == 1)			 
		$querysearch= $querysearch." And ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	if($ledgerinclude== 1)
		$querysearch=$querysearch." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "              and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "            ) ";

	if($ledgerinclude== 0)
		$querysearch=$querysearch." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
								  "                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
								  "                  and ledger.ledger_number like concat(ledgerstk.ledger_number,'%') ".
								  "                ) ";	
	
	$querysearch=$querysearch." And ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), Date_Format(now(),'%Y%m%d')) >= Date_Format(now(),'%Y%m%d')) )  ";
	if($filter_by_per == 1){
	$PRef = cleanSrchStr($PRef);
	$PRef2 = cleanSrchStr($PRef2);
	$querysearch=$querysearch." and (
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef')
		) order by ledger_number";
	}
	else{
		$querysearch=$querysearch." and (
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PRef')
		) order by ledger_number";
	}


}	
// echo$querysearch;
$resultsearch=mysqli_query($connection, $querysearch ) or die(mysqli_error($connection) );
$totalrows = mysqli_num_rows($resultsearch);
	
if ($startrange=='')
	$startrange = 0;
if ($perpage=='')
	$perpage = 20;
		
$querysearch = $querysearch." limit ".$startrange.",".$perpage;
$resultsearch=mysqli_query($connection, $querysearch ) or die(mysqli_error($connection) );		


while($rows=mysqli_fetch_array($resultsearch)){
		
	extract($rows);
	$ct+=1;
	
	if($ct%2==0)
		$Color="style='background-color:".$grid_color1."'";
	else			
		$Color="style='background-color:".$grid_color2."'";	
			




$desc=preg_replace("'","%27",$rows[1]);

  echo"<tr $Color>";
  
  print<<<HERE
      <td align='left' colspan=2><a onclick="fillfield('$rows[0]','$desc','$rows[2]','$rows[3]','$rows[4]');" href='#'>$rows[0]</a></td>
	  
      <td ><a onclick="fillfield('$rows[0]','$desc','$rows[2]','$rows[3]','$rows[4]');" href='#'>$rows[1]</a></td>
     
    </tr>

HERE;
}	
		
echo"   <tr><td colspan='3'>&nbsp;</td></tr>
		<tr><td colspan=3><table width='100%' border=0><tr><td width='260'>&nbsp;</td><td width='150' align='center'>";
	
	$diff= $startrange - $perpage;
	
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
	
	echo"</td><td width='150' align='center'>";
	
	
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
		
	echo"</td><td width='170'>&nbsp;</td></tr>";
	echo "</table>";
	
}


function List_SorItems ($PItem_Description, $PExact, $startrange, $perpage, $params, $connection){
 
	$index		 			= $params['index'];
	$PItem_Code 			= $params['PItem_Code'];
	$groupexist				= $params['groupexist'];
	$ledgerinclude			= $params['ledgerinclude'];
	$subgroupexist			= $params['subgroupexist'];
	$warehousecode			= $params['warehousecode'];
	$ItemType				= $params['ItemType'];
	$ItemGroup				= $params['ItemGroup'];
	$TransDate				= $params['TransDate'];
	$appendcostcenter		= $params['appendcostcenter'];
	$module_autodiscount	= $params['module_autodiscount'];
	$frm					= $params['frm'];
	$base1					= $params['base1'];
	$CurrCode				= $params['CurrCode'];
	$FromDate				= $params['FromDate'];
	$grid_color1			= $params['grid_color1'];
	$grid_color2			= $params['grid_color2']; 
	$PLedger_number 		= $_GET['PLedger_number'];
	
echo " <table width='760' border='0' cellspacing='1' align='center' style='table-layout:fixed'>
	<col width=25>
	<col width=150>
	<col width=220>
	<col width=150>
	<col width=70>
	<col width=130>
	<col width=130>";	
echo" <tr bgcolor='#E5E5E5'>
        <td ><span class='style2'>&nbsp</span></td>
		<td ><span class='style2'>Item Code </span></td>
        <td ><span class='style2'>Item Description </span></td>
		<td align='center'><span class='style2'>Remark</span></td>
		<td align='center'><span class='style2'>Unit</span></td>
		<td align='center'><span class='style2'> Group</span></td>
		<td align='center'><span class='style2'> Subgroup</span></td>";
	  
echo" </tr>";

$query = " select Distinct Items.Item_Code as Item_Code, Items.Item_Description, Items.Currency_code, Items.item_lastcostprice, Items.item_lastcostpricebase1
		, Items.item_lastcostpricebase2, if(Items.Item_Vat !='', 1, 0) As ItemVat, ".
			    " Items.Item_UnitSalesDesc, Items.Group_Code, Group_Name, Items.SubGroup_Code, SubGroup_Name ";
				

$query = $query." ,Item_SellingPrice1Base1,Item_SellingPrice1Base2 ";
$query = $query." ,Item_Unit,Item_Package, Item_WarehouseCode, Items.Item_Remark as Item_Remark ,
				item_allowfloat,Item_ModifySellingPrice from Items ".
				" Left Join Grouping on Grouping.Group_code = Items.Group_code ".
				" Left Join SubGroup on SubGroup.SubGroup_Code = Items.SubGroup_Code ";

				if ($ItemType == 'Assemble'){
					$query = $query." inner join packdt on packdt.item_code = items.item_code ";
				} 					 
//if ($ItemType == 'Assemble') { $query = $query." where 1=1   and  (items.item_longdescription = 'Synrez-FG' or items.item_longdescription ='Synrez-FG-RM') "; }  
//else 
$query = $query." where 1=1   "; 
$wild=$PExact;

$PItem_Code = cleanSrchStr($PItem_Code);
$PItem_Description = cleanSrchStr($PItem_Description); 

if($PItem_Code!= '') $query = $query." and (upper(Items.Item_Code) like upper('$PItem_Code') or Items.Item_Barcode like '$PItem_Code' or Items.Item_Barcode2 like '$PItem_Code' or Items.Item_Barcode3 like '$PItem_Code')";
if($search_subgroup != ""){	$query = $query." and items.SubGroup_Code like '%$search_subgroup%'"; }	
if($PItem_Description!= '') $query = $query." and if('$PItem_Description' = '', 1=1,
UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Items.Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description') 
or   
UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Items.Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description') 
or
UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Items.Item_Code ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description') 
or
UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Items.Item_Barcode ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description') 
 ) ";
	
// if ($groupexist > 0)
//     $query = $query. " and items.group_code In (select group_code from ".$_SESSION['dbLabel'].".loginstk where user_account='".$_SESSION['useraccount']."' and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') 
// 					and if('$warehousecode'='',1=1,loginstk.warehouse_code = '$warehousecode'))  ";
// if ($subgroupexist > 0)
// 	$query = $query. " and items.subgroup_code In (select subgroup_code from ".$_SESSION['dbLabel'].".loginstk where user_account='".$_SESSION['useraccount']."' and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') 
// 						and if('$warehousecode'='',1=1,loginstk.warehouse_code = '$warehousecode'))  ";

$query = $query.	
       " and (('".$ItemType."' = 'Trading'      and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Promotion,0) = 0 and ifNull(Items.Item_Visible,0) = 1) or ".
		"      ('".$ItemType."' = 'Packed'       and ifNull(Items.Item_Pack,0) = 1 and ifNull(Items.Item_Promotion,0) = 0 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0 and ifNull(Items.Item_NonStock,0) = 0) or ".
		"      ('".$ItemType."' = 'PromoPacked'  and ifNull(Items.Item_Pack,0) = 1 and ifNull(Items.Item_Promotion,0) = 1 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0 and ifNull(Items.Item_NonStock,0) = 0) or ".
		"      ('".$ItemType."' = 'PromoTrading' and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Promotion,0) = 1 and ifNull(Items.Item_Visible,0) = 1) or ".
		"      ('".$ItemType."' = 'Production'   and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 1 or ifNull(Items.Item_SemiFinished,0) = 1 or ifNull(Items.Item_ReverseProduction,0) = 1) and ifNull(Items.Item_NonStock,0) = 0) or  ".
		"      ('".$ItemType."' = 'NonStock'     and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0  and ifNull(Items.Item_NonStock,0) = 1) or ".
		"      ('".$ItemType."' = 'SEMIFINISHED' and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 1) or ".
		"      ('".$ItemType."' = 'FINISHEDGOOD' and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Production,0) = 1 and ifNull(Items.Item_SemiFinished,0) = 0) or ".
		"      ('".$ItemType."' = 'PACKING'      and ifNull(Items.Item_Pack,0) = 1 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0) or ".
		"      ('".$ItemType."' = 'Assemble'     and 1 = 1) or  ". // restricted by the packdt inner join above, not by item-type flags
		"      ('".$ItemType."' = 'RawMaterial'  and ifNull(Items.Item_Pack,0) = 0 and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0) or  ".
		"      ('".$ItemType."' = 'All' and 1 = 1) ) ".
		" and ((ifNull(Items.item_active,0) = 1 and 1 = 1) Or (ifNull(Items.item_active,0) = 0 and ifNull(Date_Format(Items.item_inactivedate,'%Y%m%d'), $TransDate) >= $TransDate) )  ".
		" and (('".$ItemGroup."' != '' and Items.Group_code = '".$ItemGroup."') or ('".$ItemGroup."' = '' and 1 = 1)) ";
		
	
$query = $query.  $appendcostcenter;
// echo"test_".$PLedger_number;
// if($frm==7){
// $queryex="select count(*) from items where ledger_number=$PLedger_number";
// $resultsexx=mysqli_query($queryex,$connection) or die(mysqli_error($connection) );
// $rowss = mysqli_fetch_array($resultsexx);

// if($rowss[0]>0){
// 	$query = $query." and ledger_number= $PLedger_number "; 
// }
	
// }
	//echo $query;//exit;
	// end by rod
	if ($PItem_Description != '') {
		$query = $query." order by Items.Item_Description  ";
	} else {
		$query = $query." order by Items.Item_Code  ";
	}
		//echo $query;// exit;
		
		$resultsearch=mysqli_query($connection, $query ) or die(mysqli_error($connection) );
	$totalrows = mysqli_num_rows($resultsearch);
	
	if ($startrange=='') $startrange = 0;
	if ($perpage=='')	 $perpage = 500;
		
	$query = $query." limit ".$startrange.",".$perpage;
	
	 // echo $query; 
	$result1=mysqli_query($connection, $query ) or die(mysqli_error($connection) );
	$ct = 0;
	while($rows=mysqli_fetch_array($result1)){
		extract($rows);

		$ct+=1;

		if($frm==7 && $module_autodiscount==1){
		
		$DiscountPerc = GetDiscountValue($Item_Code,$ClientCode,$connection);
		 
		
		}
		
		if($ct%2==0)
		{
			$Color="style='color:#0000FF;background-color:".$grid_color1."'";
		} else {
			$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
		}
		
		$vItemCode = rawurlencode($Item_Code);
		//$itemSellingPrice = ConvertCurrency($base1, $CurrCode, $FromDate, $Item_SellingPrice1Base1, $connection);
		echo "<tr  $Color > 
				<td align='center'><label><span><img src='img/scroll-down-1.png' title='Show Details'  width='20' height='20' border='0' onMouseOver=\"style.cursor='pointer'\" onclick=\"ShowItemQtyByWarehouse('getitemqtybywh','slidingDiv$ct','".$Item_Code."','$warehousecode','".$TransDate1."');\" style='vertical-align:bottom;'/></span></label>
				</td>
				<td align='left' ><span class='style4'>
				<a style='text-decoration: none;' href='List_SorItems.php?vcurr=$vcurr&itemSellingPrice=$itemSellingPrice&Item_SellingPrice1Base1=$Item_SellingPrice1Base1&DiscountPerc=$DiscountPerc&Item_Unit=$Item_Unit&Item_Package=$Item_Package&Item_SellingPrice1Base2=$Item_SellingPrice1Base2&lcode=$vItemCode&frm=$frm&index=$index&ItemType=$ItemType&ItemSort=$ItemSort&ItemGroup=$ItemGroup&ItemWh=$Warehouse_Code&itemWarehoouse=$Item_WarehouseCode&TransDate=$TransDate1&rmadt_id=$rmadt_id&rmadtrpc_id=$rmadtrpc_id&itemAF=$item_allowfloat&itemMS=$Item_ModifySellingPrice'>$Item_Code</a>
				</span>	<div id='slidingDiv$ct' class='slidingDiv slidingDivHide'></div></td>
				<td align='left' ><span class='style4'><a style='text-decoration: none;' href='List_SorItems.php?vcurr=$vcurr&itemSellingPrice=$itemSellingPrice&Item_SellingPrice1Base1=$Item_SellingPrice1Base1&DiscountPerc=$DiscountPerc&Item_Unit=$Item_Unit&Item_Package=$Item_Package&Item_SellingPrice1Base2=$Item_SellingPrice1Base2&lcode=$vItemCode&frm=$frm&index=$index&ItemType=$ItemType&ItemSort=$ItemSort&ItemGroup=$ItemGroup&ItemWh=$Warehouse_Code&itemWarehoouse=$Item_WarehouseCode&TransDate=$TransDate1&rmadt_id=$rmadt_id&rmadtrpc_id=$rmadtrpc_id&itemAF=$item_allowfloat&itemMS=$Item_ModifySellingPrice'>
					$Item_Description</a></span></td>
				<td align='left' ><span class='style4'>$Item_Remark</span></td>
				<td align='center'><span class='style4'>".$Item_UnitSalesDesc."</span></td>
				<td align='left'><span class='style4'>".$Group_Code."</span></td>
				<td align='left'><span class='style4'>".$SubGroup_Code."</span></td>";


		echo "</tr>";


	}
	
	echo"<tr><td colspan='6'>&nbsp;</td></tr>
		 <tr><td colspan='6'><table width='100%' border=0><tr><td width='270'>&nbsp;</td><td width='110' align='center'>";
		
	$diff= $startrange - $perpage;
		
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
		
	echo"</td><td width='110' align='center'>";
		
		
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
			
	echo"</td><td width='270'>&nbsp;</td></tr>";	
	echo "</table>";
}

function Form_ListItems ($PItem_Description,   $startrange, $perpage, $params, $connection){
	$FI_ShowCostPrice	= $params['FI_ShowCostPrice'];
	$base1			= $params['base1']; 
	$base2			= $params['base2']; 
	$fromwarehouse	= $params['fromwarehouse']; 
	$PItem_Code		= $params['PItem_Code']; 
	$td				= $params['td']; 
	$ItemType		= $params['ItemType']; 
	$towarehouse	= $params['towarehouse']; 
	$index			= $params['index']; 
	$fromproject	= $params['fromproject']; 
	$toproject		= $params['toproject']; 
	$actionmode		= $params['actionmode']; 
	$transfer_id	= $params['transfer_id']; 
	$transfer_date1	= $params['transfer_date1']; 
	$TransType		= $params['TransType']; 
	$transfer_date	= $params['transfer_date']; 
	$item			= $params['item']; 
	$groupexist		= $params['groupexist']; 
	$grid_color1	= $params['grid_color1'];
	$grid_color2	= $params['grid_color2']; 
	
	echo "<table width='900' border='0' align='center'>";
	echo" <tr bgcolor='#E5E5E5'>
		  <td width='110'><span class='style2'>Item Code </span></td>
		  <td width='411' colspan='2'><span class='style2'>Item Description </span></td>
			<td width='108'><span class='style2'>Remark</span></td>
		  <td width='108'><span class='style2'>Group Code </span></td>
		  <td width='108'><span class='style2'>Qty Exists </span></td>
     ";
	if($FI_ShowCostPrice == 1) {
	  
	  echo'<td width="108"><span class="style2">Currency </span></td>
      <td width="108"><span class="style2">Last Cost Price </span></td>
      <td width="108"><span class="style2"> '.$base1.' </span></td>
      <td width="108"><span class="style2"> '.$base2.' </span></td>';
	}
	else {
		  
	echo'<td width="0"><span class="style2"> </span></td>
      <td width="0"><span class="style2"> </span></td>
      <td width="0"><span class="style2"> </span></td>
      <td width="0"><span class="style2">  </span></td>';
	}
	  
    echo "</tr>";
	
	

	if ($td==''){
	$query1="select q1.Item_Code,q1.Item_Description,q1.Group_code,q1.SubGroup_Code,q1.qtyexists,q1.Item_Pack
			,q1.Currency_code, q1.item_lastcostprice, q1.item_lastcostpricebase1, q1.item_lastcostpricebase2, Items.Item_Remark as Item_Remark 
			from (
			select DISTINCT(Item_Code),Item_Description,Group_code,SubGroup_Code,QtyExistsWSorder(Item_Code,'".$fromwarehouse."',now(),0,'TR',null,null) as qtyexists
			,Item_Pack,items.Currency_code, item_lastcostprice, item_lastcostpricebase1, item_lastcostpricebase2
			from items
			where (item_withserialno = 0 or item_withserialno ='')
			and item_active = 1
			)q1
			where q1.qtyexists > 0 ";
	if ($PItem_Code !='')
	$query1 = $query1 ." 
	and(
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(item_code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or   
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Remark ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	)";
	if ($PItem_Description !='')
	$query1 = $query1 ."and(
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(item_code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or   
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Remark ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	)";
	}
	else
	{
	$query1="select q1.Item_Code,q1.Item_Description,q1.Group_code,q1.SubGroup_Code,q1.qtyexists,q1.Item_Pack
		,q1.Currency_code, q1.item_lastcostprice, q1.item_lastcostpricebase1, q1.item_lastcostpricebase2,Items.Item_Remark as Item_Remark
		from (
		select DISTINCT(Item_Code),Item_Description,Group_code,SubGroup_Code,QtyExistsWSorder(Item_Code,'".$fromwarehouse."',now(),0,'TR',null,null) as qtyexists
		,Item_Pack,items.Currency_code, item_lastcostprice, item_lastcostpricebase1, item_lastcostpricebase2
		from items,transferdt
		where (item_withserialno = 0 or item_withserialno ='' or item_withserialno is null )
		and transferdt.item_code = items.item_code
		and transfer_id in (select transfer_id from transfer where transfer_id in(".$td."))
		and item_withserialno = 0
		and item_active = 1
		)q1
		where q1.qtyexists > 0 ";
	if ($PItem_Code !='')
	$query1 = $query1 ."and(
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(item_code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or   
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Remark ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	)";
	if ($PItem_Description !='')
	$query1 = $query1 ."and(
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(item_code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or   
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Remark ,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PItem_Code') 
	)";
	}


	if ($td==''){
	$query1="select Item_Code,Item_Description,Group_code,SubGroup_Code,Item_Pack
		,Currency_code, item_lastcostprice, item_lastcostpricebase1, item_lastcostpricebase2, Items.Item_Remark as Item_Remark
		from items where 1=1 ";

	$query1 = $query1." and item_active = 1";
	if ($PItem_Description !=''){
	$query1 = $query1 ." and (item_code like '%".$PItem_Description."%'";
	$query1 = $query1 ." or Item_Description like '%".$PItem_Description."%')";}

	if ($ItemType=='')
		$ItemType = 'AllItems';

	if ($ItemType!='AllItems')
	$query1 = $query1." and ((('".$ItemType."' = 'FinishGoodPack')  and ifNull(Items.Item_Production,0) = 1 and ifNull(Items.Item_SemiFinished,0) = 0  ) or  ".
			"    (('".$ItemType."' = 'SemiFinishSingle' or '".$ItemType."' = 'SemiFinishPack')  and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 1  ) or  ".
			"    ('".$ItemType."' = 'Production'   and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 1 or ifNull(Items.Item_SemiFinished,0) = 1 or ifNull(Items.Item_ReverseProduction,0) = 1) and ifNull(Items.Item_NonStock,0) = 0)".
			" or (('".$ItemType."' = 'rawmaterials') and ifNull(Items.Item_Visible,0) = 0 and ifNull(Items.Item_Pack,0) = 0  and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 1  ) ".
			" or (('".$ItemType."' = 'FinsihGoodSingle') and ifNull(Items.Item_Pack,0) = 0  and ifNull(Items.Item_Production,0) = 1 and ifNull(Items.Item_SemiFinished,0) = 0  ) ".
			" or ('".$ItemType."' = 'AllItems'  and 1 = 1 ) ".
			") ";

	//echo $query1;
	}
	else
	{
	$query1="select DISTINCT(transferdt.Item_Code),Item_Description,Group_code,SubGroup_Code,Item_Pack
		,Currency_code, item_lastcostprice, item_lastcostpricebase1, item_lastcostpricebase2, Items.Item_Remark as Item_Remark
		from items,transferdt
		where (item_withserialno = 0 or item_withserialno ='' or item_withserialno is null )
		and transferdt.item_code = items.item_code
		and transfer_id in (select transfer_id from transfer where transfer_id in(".$td."))
		and item_withserialno = 0
		and item_active = 1";
	if ($PItem_Code !='')
	$query1 = $query1 ." and item_code like '%".$PItem_Code."%'";
	if ($PItem_Description !='')
	$query1 = $query1 ." and (Item_Description like '%".$PItem_Description."%' or Items.Item_Remark like '%".$PItem_Description."%' or Items.Item_code like '%".$PItem_Description."%')  ";

	if ($ItemType=='')
		$ItemType = 'AllItems';

	if ($ItemType!='AllItems')
	$query1 = $query1." and ((('".$ItemType."' = 'FinishGoodPack')  and ifNull(Items.Item_Production,0) = 1 and ifNull(Items.Item_SemiFinished,0) = 0  ) or  ".
			"      (('".$ItemType."' = 'SemiFinishSingle' or '".$ItemType."' = 'SemiFinishPack')  and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 1  ) or  ".
			"      ('".$ItemType."' = 'Production'   and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 1 or ifNull(Items.Item_SemiFinished,0) = 1 or ifNull(Items.Item_ReverseProduction,0) = 1) and ifNull(Items.Item_NonStock,0) = 0)".
			" or (('".$ItemType."' = 'rawmaterials') and ifNull(Items.Item_Visible,0) = 0 and ifNull(Items.Item_Pack,0) = 0  and ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 1  ) ".
			" or (('".$ItemType."' = 'FinsihGoodSingle') and ifNull(Items.Item_Pack,0) = 0  and ifNull(Items.Item_Production,0) = 1 and ifNull(Items.Item_SemiFinished,0) = 0  ) ".
			" or ('".$ItemType."' = 'AllItems'  and 1 = 1 ) ".
			") ";

	}

		if ($startrange=='' || $PItem_Code != '')
			$startrange = 0;
		if ($perpage=='')
			$perpage = 20;
			
	if ($groupexist > 0)
		$query1 = $query1. " and items.group_code In (select group_code from ".$_SESSION['dbLabel'].".loginstk where user_account='".$_SESSION['useraccount']."' and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') )  ";

		
		$resultsearch=mysqli_query($connection, $query1 ) or die(mysqli_error($connection) );
		$totalrows = mysqli_num_rows($resultsearch);
			
	$query1 = $query1." limit ".$startrange.",".$perpage;


		// echo $query1;
	$result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );

	while($rows=mysqli_fetch_array($result1)){
	extract($rows);

	$ct+=1;

	if($ct%2==0)
	{
		$Color="style='font-size:12px;color:#0000FF;background-color:".$grid_color1."'";
		
		}else{
			
		$Color="style='font-size:12px;color:#0000FF;background-color:".$grid_color2."'";	
	}

			
		if ($Item_Pack==1)
			{
				
					
					$min_sorder_qty = 0;
					$min_available_qty = 9999999999;
					$min_exists_qty = 9999999999;
					$available_qty = 0;
					$exist_qty = 0;
				
				$queryPack = "SELECT Item_CodePackDt, PackDt_Quantity FROM packdt WHERE Item_Code = '".$Item_Code."' And ifNull(PackDt_CostPercentage,0) != 0 ";
				$resultPack = mysqli_query($connection, $queryPack);
				
				while($cur = mysqli_fetch_row($resultPack)){
				
				
				
				
				$Qry_QtyExists = " SELECT ifnull(QtyExists('".$cur[0]."', '".$fromwarehouse."', '".$transfer_date."', 0, 'TR', '', ''),0) As QtyExists ";
				
				//echo $Qry_QtyExists."<br><br>";							
				
				$resultex = mysqli_query($connection, $Qry_QtyExists);
				$sub_result3 = mysqli_fetch_row($resultex);
			
				$exist_qty = ($sub_result3[0] / $cur[1]); 
				if ($exist_qty < $min_exists_qty && $exist_qty != 0){
					$min_exists_qty = $exist_qty;
				}
				
				}
				$min_exists_qty = floor($min_exists_qty);
			}
		else
			{
			
			$Qry_QtyExists = " SELECT ifnull(QtyExists('".$Item_Code."', '".$fromwarehouse."', '".$transfer_date."', 0, 'TR', '', ''),0) As QtyExists ";
				
			//echo $Qry_QtyExists."<br><br>";				  
			$resultex = mysqli_query($connection, $Qry_QtyExists);
			$rex = mysqli_fetch_row($resultex);		
			$min_exists_qty = $rex[0];
			
			}
			
		echo "<tr $Color>
			<td align='left'><a href='Form_ListItems.php?index=$index&item=$item&icode=$Item_Code&quantity1=$qtyexists&qtyexist=$min_exists_qty&TransType=$TransType'><span class='style4'>$Item_Code</span></a></td>
			<td colspan='2'><a href='Form_ListItems.php?index=$index&item=$item&icode=$Item_Code&quantity1=$qtyexists&qtyexist=$min_exists_qty&TransType=$TransType'><span class='style4'>$Item_Description</span></a></td>
			<td align='center'><span class='style4'>$Item_Remark</span></td>
			<td align='center'><span class='style4'>$Group_code</span></td>
			<td><span class='style4'>".number_format($min_exists_qty,2)."</span></td> ";
		
		if ($FI_ShowCostPrice==1) 
		echo"<td align='center'><span class='style4'>".$Currency_code."</span></td>
					<td align='right'><span class='style4'>".number_format($item_lastcostprice, $DecimalBase)."</span></td>
					<td align='right'><span class='style4'>".number_format($item_lastcostpricebase1, $DecimalBase1)."</span></td>
					<td align='right'><span class='style4'>".number_format($item_lastcostpricebase2, $DecimalBase2)."</span></td>";
		else echo"<td align='center'><span class='style4'></span></td>
					<td align='right'><span class='style4'></span></td>
					<td align='right'><span class='style4'></span></td>
					<td align='right'><span class='style4'></span></td>";
		echo "</tr>";
	}

	echo"<tr><td >&nbsp;</td></tr>
		 <tr><td colspan=10 width='100%' ><table width='100%' border=0><tr><td width='160' >&nbsp;</td><td  width='160' align='center'>";
		
	$diff= $startrange - $perpage;
	//echo $startrange." ".$perpage;	
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='pointer'\"  onclick=\"SetPrvPage('".htmlentities($fromwarehouse)."','".htmlentities($towarehouse)."','".$index."','".htmlentities($fromproject)."','".htmlentities($toproject)."','".$actionmode."','".$transfer_id."','".$transfer_date1."','".$td."','".$prvstartrange."','".$perpage."','".$TransType."')\">";
	}
	else
		echo "&nbsp;";
		
	echo"</td><td width='150' align='center'>";
		
		//echo $startrange." ".$totalrows;
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
	//	echo "<br>".$startrange." ".$totalrows;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='pointer'\" onclick=\"SetNextPage('".htmlentities($fromwarehouse)."','".htmlentities($towarehouse)."','".$index."','".htmlentities($fromproject)."','".htmlentities($toproject)."','".$actionmode."','".$transfer_id."','".$transfer_date1."','".$td."','".$startrange."','".$perpage."','".$TransType."')\">";
	} else
		echo "&nbsp;";
			
	echo"</td><td width='170'>&nbsp;</td></tr>";
	echo "</table></td></tr>";
	echo "</table>";
}
function select_ledger($PLedger_Name,$SearchDealer, $startrange, $perpage, $params, $connection){
	$salesmenexist			= $params['salesmenexist'];
	$costcentermasterexist	= $params['costcentermasterexist'];
	$projectmasterexist		= $params['projectmasterexist'];
	$accountoption			= $params['accountoption'];
	$ledgerinclude			= $params['ledgerinclude'];
	$Module_BelongsToGroup	= $params['Module_BelongsToGroup'];
	$item					= $params['item'];
	$index					= $params['index'];
	$FI_BelongsToGrp		= $params['FI_BelongsToGrp'];
	$grid_color1			= $params['grid_color1'];
	$grid_color2			= $params['grid_color2'];
	
	// <td><span class="style2">Ledger Number </span></td>
	echo ' <table width="750" border="0" align="center">
			<tr bgcolor="#E5E5E5">
				<td colspan="3"><span class="style2">Ledger Name </span></td>
			</tr>';
	
if ($salesmenexist==0)
{
$query1=" select Ledger.Ledger_number, Ledger.Ledger_name from ledger ";

	if (($costcentermasterexist > 0 or $projectmasterexist > 0  ) and $accountoption==4)
	$query1 = $query1 . "inner join clients on ledger.ledger_number = clients.ledger_number ";
	//sophie
	if($SearchDealer==1)
	$query1 = $query1 . "inner join customer on ledger.ledger_number = customer.ledger_number ";

	//maroun
	if ($costcentermasterexist > 0 and $accountoption==4) {	
			$query1 = $query1 ."  and clients.CostCenter_Code in ( select distinct Mastercostcenter from ".$_SESSION['dbLabel'].".loginstk ".
			  				   "			  where loginstk.user_account='".$_SESSION['useraccount']."'  and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') ".
							   "              and (Mastercostcenter is not null and Mastercostcenter != '') ) ";
									}
	//maroun								
	if ($projectmasterexist > 0 and $accountoption==4) {	
			$query1= $query1 ."   and clients.project_code in ( select distinct Masterproject from ".$_SESSION['dbLabel'].".loginstk ".
														 "			   where loginstk.user_account='".$_SESSION['useraccount']."'  and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') ".
														 "             and (Masterproject is not null and Masterproject != '')) ";
								}
		$PLedger_Name = cleanSrchStr($PLedger_Name);
	if($SearchDealer==1)
	$query1= $query1." where (
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_card,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_telephone1,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_telephone2,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
		or
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer.customer_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
		or
		customer.customer_card like upper('%$PLedger_Name%')
		 ) ";
	else
    $query1= $query1." where (
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Ledger.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Ledger.Ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
	 ) ";
	$query1= $query1." and Ledger.ledger_grpdet=0 ";
	//echo $query1;//exit;
if($ledgerinclude== 1)
	$query1=$query1." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerrepstk ".
							  "              where ledgerrepstk.user_account='".$_SESSION['useraccount']."' ".
							  "              and ledger.ledger_number like concat(ledgerrepstk.ledger_number,'%') ".
							  "            ) ";

if($ledgerinclude== 0)
	$query1=$query1." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerrepstk ".
							  "                  where ledgerrepstk.user_account='".$_SESSION['useraccount']."' ".
							  "                  and ledger.ledger_number like concat(ledgerrepstk.ledger_number,'%') ".
							  "                ) ";
							  
	if ($Module_BelongsToGroup == 1)				
		$query1= $query1." and ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
	

							   
	$query1= $query1." order by Ledger.ledger_number ";
		//echo $query1;exit;

}		
else
//maroun
{
	$PLedger_Name = cleanSrchStr($PLedger_Name);
	$query1=" select ledger.Ledger_number, ledger.Ledger_name from ledger inner join clients on ledger.ledger_number = clients.ledger_number".
        " where (
		
		UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Ledger.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
	or
	UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Ledger.Ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name%')
	  ) ";
	$query1 = $query1 . " and clients.Salesmen_Code in 
		(	select distinct clientsalesmen from ".$_SESSION['dbLabel'].".loginstk  where user_account = '".$_SESSION['useraccount']."'
			and (clientsalesmen <>'' and clientsalesmen is not null)
		)";	
				//maroun
	if ($costcentermasterexist > 0  and $accountoption==4) {	
			$query1 = $query1 ." and clients.CostCenter_Code in ( select distinct Mastercostcenter from ".$_SESSION['dbLabel'].".loginstk ".
			  				   "			  where loginstk.user_account='".$_SESSION['useraccount']."'  and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') ".
							   "              and (Mastercostcenter is not null and Mastercostcenter != '') ) ";
									}
	//maroun								
	if ($projectmasterexist > 0  and $accountoption==4) {	
			$query1= $query1."  and clients.project_code in 		( select distinct Masterproject from ".$_SESSION['dbLabel'].".loginstk ".
														 "			   where loginstk.user_account='".$_SESSION['useraccount']."'  and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') ".
														 "             and (Masterproject is not null and Masterproject != '')) ";
														 
								}
	 
	
	
if($ledgerinclude== 1)
	$query1=$query1." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerrepstk ".
							  "              where ledgerrepstk.user_account='".$_SESSION['useraccount']."' ".
							  "              and ledger.ledger_number like concat(ledgerrepstk.ledger_number,'%') ".
							  "            ) ";

if($ledgerinclude== 0)
	$query1=$query1." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerrepstk ".
							  "                  where ledgerrepstk.user_account='".$_SESSION['useraccount']."' ".
							  "                  and ledger.ledger_number like concat(ledgerrepstk.ledger_number,'%') ".
							  "                ) ";
							  
	$query1 = $query1 .	" and ifnull(Ledger_grpdet,0) = 0 ";
	
	if ($Module_BelongsToGroup == 1)				
		$query1= $query1." and ifNull(ledger.Ledger_BelongsToGroup,0) >= ifNull($FI_BelongsToGrp,0) ";
		
	$query1 = $query1 . " order by ledger.ledger_number ";
	
	
}		

		
	 //echo $query1;// 	exit;

	 
$result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );

while($rows=mysqli_fetch_array($result1)){
extract($rows);

$ct+=1;

if($ct%2==0)
{
	$Color="style='color:#0000FF;background-color:".$grid_color1."'";
	
	}else{
		
	$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
}

	echo "
    <tr $Color>
    
      <td align='left' colspan='3'><a href='select_ledger.php?lcode=$Ledger_number&item=$item&index=$index'>$Ledger_name</a></td>
    </tr>";

}		
	echo "</table>";		
}

function List_Supplier($PLedger_name, $startrange, $perpage, $params, $connection){
	session_start();
	$FI_BelongsToGrp = $params['FI_BelongsToGrp'];
	$TransDate = $params['TransDate'];
	$item = $params['item'];
	$frm = $params['frm'];
	$grid_color1 = $params['grid_color1'];
	$grid_color2 = $params['grid_color2'];
	// restrict Ledgers
	$queryledgerstk = "select ledger_number from ".$_SESSION['dbLabel'].".ledgerstk where upper(user_account) = upper('".$_SESSION['useraccount']."') and  Upper(company_name) = Upper('".$_SESSION['dbName']."') ";
	$resultstk=mysqli_query($connection, $queryledgerstk) or die(mysqli_error($connection) );
	$stkJoin = '';
	if(mysqli_num_rows($resultstk) > 0){
	$stkJoin  = "and (";
	$x = 0;
	while($rowstk = mysqli_fetch_array($resultstk)){
		 
		if($x > 0) $stkJoin .= " or " ;
		$stkJoin .= " ledger.ledger_number like '".$rowstk[0]."%' or ledger.ledger_number = '".$rowstk[0]."'  ";
		$x++;
	}
	$stkJoin .= " ) ";
	}
	// End restrict Ledgers
	echo "<table width=800><col width=180px><col width=520px><col width=100px>
		<tr bgcolor='#E5E5E5'>
		  <td><span class='style2'>Supplier Number </span></td>
		  <td><span class='style2'>Supplier Name </span></td>
		  <td><span class='style3'></span></td>
		</tr>";
	$query1=" select ledger.Ledger_number, ledger.Ledger_name, suppliers.Supplier_PaymentTerms, suppliers.Supplier_VAT, suppliers.Currency_Code as Currency_Code, ifnull(supplier_export,0) as supplier_export ".
		" from suppliers inner join ledger on suppliers.ledger_number = ledger.ledger_number ".
        " where (ledger.Ledger_number like '".$PLedger_name."%' or ledger.Ledger_name like '%".$PLedger_name."%' )".
		" and supplier_BelongsToGroup>=$FI_BelongsToGrp   ".
		" and ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(ledger.Ledger_inactivedate, $TransDate) >= $TransDate) )  $stkJoin ".
		" order by ledger.Ledger_number ";
		
	$resultsearch=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	$totalrows = mysqli_num_rows($resultsearch);
		
	if ($startrange=='') $startrange = 0;
	if ($perpage=='')	 $perpage = 20;
			
	$query1 = $query1." limit ".$startrange.",".$perpage;
	//echo $query1;
	$result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	while($rows=mysqli_fetch_array($result1)){
		extract($rows);

		$ct+=1;

		if($ct%2==0)
		{
			$Color="style='color:#0000FF;background-color:".$grid_color1."'";
			
			}else{
				
			$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
		}
	echo "<tr $Color>
		  <td align='left'><a href='List_Supplier.php?lcode=$Ledger_number&item=$item&frm=$frm&cur_code=$Currency_Code&localexport=$supplier_export'>$Ledger_number</a></td>
		  <td ><a href='List_Supplier.php?lcode=$Ledger_number&item=$item&frm=$frm&cur_code=$Currency_Code&localexport=$supplier_export'>$Ledger_name</a></td>
		  <td>&nbsp;</td>
		</tr>";

	}	
		
	
echo"<tr><td colspan='4'><table width='100%' border=0><tr><td width='270'>&nbsp;</td><td width='130' align='center'>";
		
$diff= $startrange - $perpage;
		
if (($diff) >= 0 ){
	$prvstartrange = $startrange - $perpage;
	echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
}
else
	echo "&nbsp;";
		
echo"</td><td width='130' align='center'>";
		
		
if ($startrange <= $totalrows){
	$startrange = $startrange + $perpage;
	if  ($startrange <= $totalrows)
		echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
} else
	echo "&nbsp;";
			
echo"</td><td width='270'>&nbsp;</td></tr>";	
	echo "</table>";	
}

function select_item($PItem_Description, $startrange, $perpage, $params, $connection){
	$itemtype 		= $params['itemtype'];
	$item 			= $params['item'];
	$index 			= $params['index'];
	$grid_color1 	= $params['grid_color1'];
	$grid_color2 	= $params['grid_color2'];
	
	echo "<table width=850 border=0><col width=150px><col width=550px><col width=100px>
			<tr bgcolor='#E5E5E5'>
			  <td><span class='style2'>Item Code </span></td>
			  <td ><span class='style2'>Item Description </span></td>
			  <td><span class='style2'> Group Code</span></td>
			</tr>";
	$PItem_Description = cleanSrchStr($PItem_Description);
	$query1=" select Item_Code, Item_Description, Group_code, Item_UnitSalesDesc as unitdesc from items ".
			" where (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description')
			or
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description')
			 )".
			" and (('".$itemtype."' = 'productionFG' and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 1 or ifNull(Items.Item_SemiFinished,0) = 1 or ifNull(Items.Item_ReverseProduction,0) = 1) ) or ".
			"	   ('".$itemtype."' = 'productionRM' and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0) ) or ".
			"      ('".$itemtype."' = ''  and 1 = 1))  ";
		
	$query2=" select Item_Code, Item_Description, Group_code, Item_UnitSalesDesc as unitdesc from items ".
			" where (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Code,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description')
			or
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(Item_Description,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PItem_Description')
			 )".
			" and items.group_code In (select group_code from ".$_SESSION['dbLabel'].".loginstk where user_account='".$_SESSION['useraccount']."' and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') )  ".
			" and (('".$itemtype."' = 'productionFG' and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 1 or ifNull(Items.Item_SemiFinished,0) = 1 or ifNull(Items.Item_ReverseProduction,0) = 1) ) or ".
			"	   ('".$itemtype."' = 'productionRM' and ifNull(Items.Item_Pack,0) = 0 and (ifNull(Items.Item_Production,0) = 0 and ifNull(Items.Item_SemiFinished,0) = 0) ) or ".
			"      ('".$itemtype."' = ''  and 1 = 1))  ";
	 if ($item == '5') {
		$query1 = $query1." and item_code in (select item_code from packdt)"; 
		$query2 = $query2." and item_code in (select item_code from packdt) "; 
	} 
	$querygroup=" select distinct group_code,group_name ".
				" from grouping where group_code in (select group_code from ".$_SESSION['dbLabel'].".loginstk where user_account='".$_SESSION['useraccount']."' and Upper(loginstk.company_name) = Upper('".$_SESSION['dbName']."') ) ".
				" order by group_code";
	$resultgroup = mysqli_query($connection, $querygroup) or die(mysqli_error($connection) );
	$groupexist   = mysqli_num_rows($resultgroup); 
	// echo $query1;
	// echo $query2;


	if ($groupexist == 0)
	  $result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	else
	  $result1=mysqli_query($connection, $query2) or die(mysqli_error($connection) );

	$totalrows = mysqli_num_rows($result1);
		
	if ($startrange=='') $startrange = 0;
	if ($perpage=='')	 $perpage = 20;
		
	$query1 = $query1." limit ".$startrange.",".$perpage; 
	$query2 = $query2." limit ".$startrange.",".$perpage; 

	if ($groupexist == 0)
	  $result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	else
	  $result1=mysqli_query($connection, $query2) or die(mysqli_error($connection) );

	while($rows=mysqli_fetch_array($result1)){
		extract($rows);

	$ct+=1;

	if($ct%2==0)
	{
		$Color="style='color:#0000FF;background-color:".$grid_color1."'";
		
		}else{
			
		$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
	}
	echo "<tr $Color>
		  <td align='left'><a href='select_item.php?lcode=$Item_Code&item=$item&index=$index'>$Item_Code</a></td>
		  <td align='left' ><a href='select_item.php?lcode=$Item_Code&item=$item&index=$index'>$Item_Description</a></td>
		  <td align='left'>$Group_code</td>
		</tr>";
	
	}
	echo "</table>";
	echo"<tr><td colspan='3'>&nbsp;</td></tr>
		 <tr><td colspan='3'><table width='100%' border=0><tr><td width='270'>&nbsp;</td><td width='110' align='center'>";
		
	$diff= $startrange - $perpage;
		
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
		
	echo"</td><td width='110' align='center'>";
		
		
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
			
	echo"</td><td width='270'>&nbsp;</td></tr>";
}

function List_SorClient($PLedger_Name, $is_percentage, $startrange, $perpage, $params, $connection){
	$FI_BelongsToGrp = $params['FI_BelongsToGrp'];
	$ledgerinclude 	= $params['ledgerinclude'];
	$ledgerexist 	= $params['ledgerexist'];
	$frm 			= $params['frm'];
	$item 			= $params['item'];
	$invoicing_id 	= $params['invoicing_id'];
	$TransDate 		= $params['TransDate'];
	$grid_color1 	= $params['grid_color1'];
	$grid_color2 	= $params['grid_color2'];
	$returnMode 	= isset($params['returnMode']) ? $params['returnMode'] : 'popup';
	
	echo "<table border=0 width=100%><col width=25%><col width=55%><col width=20%>
			<tr bgcolor='#E5E5E5'>
			  <td><span class='style2'>Client Number </span></td>
			  <td><span class='style2'>Client Name </span></td>
			  <td><span class='style2'>Salesman</span></td>
			</tr>";
	$query1=" select ledger.Ledger_number, ledger.Ledger_name, clients.Client_PaymentTerms, clients.Client_CreditLimit, clients.Client_VAT, clients.Salesmen_Code, clients.currency_code as currency_code, ".
		" clients.client_telephone1 as ClientTelephone, client_Email as ClientEmail, client_technicalemail as TechnicalEmail, clients.Client_EndofMonthPay, clients.Client_PaymentTerms, clients.Client_PaymentMode, ".
		" clients.Client_paymentTerms2, clients.Client_CashMode,ledger.project_code as project_code		".
		"  from clients inner join ledger on clients.ledger_number = ledger.ledger_number ".
        " where 1 = 1 ";
		
		
		
	$PLedger_Name = cleanSrchStr($PLedger_Name);
	if($is_percentage == 1){
		if($PLedger_Name!=""){
			$query1 = $query1." AND (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name')
			or 
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.Ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name'))";
		}
	}
	else{
		if($PLedger_Name!=""){
			$query1 = $query1."  AND (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.Ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PLedger_Name')
			or 
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(ledger.Ledger_name,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PLedger_Name')) ";
		}
	}

	$query1 = $query1." and ((ifNull(ledger.Ledger_inactive,0) = 0 and 1 = 1) Or (ifNull(ledger.Ledger_inactive,0) = 1 and ifNull(Date_Format(ledger.Ledger_inactivedate,'%Y%m%d'), $TransDate) >= $TransDate) )  ";
	$query1 = $query1." and ledger_BelongsToGroup>=$FI_BelongsToGrp ";		
			
	if($ledgerinclude== 1 && $ledgerexist > 0) {
		$query1 = $query1." And Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
									"              where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
									"              and (ledger_number is not null and ledger_number != '') ".
									"              and CLIENTS.LEDGER_NUMBER like concat(ledgerstk.ledger_number,'%') ".
									"            ) ";
	}
	if($ledgerinclude== 0 && $ledgerexist > 0){
		$query1 = $query1." And Not Exists ( select 1 from ".$_SESSION['dbLabel'].".ledgerstk ".
									"                  where ledgerstk.user_account='".$_SESSION['useraccount']."' ".
									"          	       and (ledger_number is not null and ledger_number != '') ".
									"                  and CLIENTS.LEDGER_NUMBER like concat(ledgerstk.ledger_number,'%') ".
									"                ) ";	
	}
			$query1 = $query1." order by ledger.Ledger_number ";	  
			
		//ECHO  $query1;//exit;
	$resultsearch=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	$totalrows = mysqli_num_rows($resultsearch);
		
	if ($startrange=='') $startrange = 0;
	if ($perpage=='')	 $perpage = 20;
			
	$query1 = $query1." limit ".$startrange.",".$perpage;
		
	$result1=mysqli_query($connection, $query1) or die(mysqli_error($connection) );
	
	while($rows=mysqli_fetch_array($result1)){
		extract($rows);
		$Ledger_name1 = str_replace("'", "%27", $Ledger_name);
		$ct+=1;

		if($ct%2==0)
		{
			$Color="style='color:#0000FF;background-color:".$grid_color1."'";
			
			}else{
				
			$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
		}

		echo "<tr $Color>
				<td align='left'><span class='style3'><a href='List_SorClient1.php?lcode=$Ledger_number&Ledger_name=$Ledger_name1&frm=$frm&item=$item&curCode=$currency_code&project_code=$project_code&ClientTelephone=$ClientTelephone&ClientEmail=$ClientEmail&TechnicalEmail=$TechnicalEmail&invoicing_id=$invoicing_id&Client_EndofMonthPay=$Client_EndofMonthPay&Client_PaymentTerms=$Client_PaymentTerms&Client_PaymentMode=$Client_PaymentMode&Client_paymentTerms2=$Client_paymentTerms2&Client_CashMode=$Client_CashMode&returnMode=$returnMode'>$Ledger_number</a></span></td>
				<td><span class='style3'><a href='List_SorClient1.php?lcode=$Ledger_number&Ledger_name=$Ledger_name1&frm=$frm&item=$item&curCode=$currency_code&project_code=$project_code&ClientTelephone=$ClientTelephone&ClientEmail=$ClientEmail&TechnicalEmail=$TechnicalEmail&invoicing_id=$invoicing_id&Client_EndofMonthPay=$Client_EndofMonthPay&Client_PaymentTerms=$Client_PaymentTerms&Client_PaymentMode=$Client_PaymentMode&Client_paymentTerms2=$Client_paymentTerms2&Client_CashMode=$Client_CashMode&returnMode=$returnMode'>$Ledger_name</a></span></td>
				<td><span class='style3'>$Salesmen_Code</span></td>
			</tr>";
		
		
	}
		
	echo"<tr><td colspan='3'>&nbsp;</td></tr>
		 <tr><td colspan='3'><table width='100%' border=0><tr><td width='270'>&nbsp;</td><td width='130' align='center'>";
			
	$diff= $startrange - $perpage;
			
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
			
	echo"</td><td width='130' align='center'>";
			
			
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
				
	echo"</td><td width='270'>&nbsp;</td></tr>";
	echo "</table>";
}

function cleanSrchStr($val){
	// if(strlen($val) <=4){
		// $RetVal = cleanSrchStr($val);
		// return $RetVal;
	// }
	$RetVal = preg_replace('/[^A-Za-z0-9\-]/', '%', $val);
	$RetVal = preg_replace('/-+/', '%', $RetVal);
	$RetVal = preg_replace('/ /', '%', $RetVal);
	return $RetVal.'%';
} 

function List_SorKeyline($PLedger_Name, $is_percentage, $startrange, $perpage, $params, $connection){
	$FI_BelongsToGrp = $params['FI_BelongsToGrp'];
	$ledgerinclude 	= $params['ledgerinclude'];
	$ledgerexist 	= $params['ledgerexist'];
	$frm 			= $params['frm'];
	$item 			= $params['item'];
	$invoicing_id 	= $params['invoicing_id'];
	$TransDate 		= $params['TransDate'];
	$grid_color1 	= $params['grid_color1'];
	$grid_color2 	= $params['grid_color2'];
	
	echo "<table border=0 width=100%>
			<tr bgcolor='#E5E5E5'>
			  <td><span class='style2'>Keyline Reference </span></td>
			</tr>";
	$query1=" select Keyline_Id,Keyline_Reference,Keyline_Sequence_Copy,keyline_copy ".
		"  from keyline inner join clients on clients.ledger_number = keyline.Client_code ".
        " where 1 = 1 ";
		
		
		
	$PLedger_Name = cleanSrchStr($PLedger_Name);
	// echo$PLedger_Name ;exit;
	if($is_percentage == 1){
		if($PLedger_Name!=""){
			$query1 = $query1." AND (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(clients.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name')
			or 
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(clients.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('%$PLedger_Name'))";
		}
	}
	else{
		if($PLedger_Name!=""){
			$query1 = $query1."  AND (
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(clients.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PLedger_Name')
			or 
			UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(clients.ledger_number,'!',''),'@',''),'#',''),'$',''),'%',''),'^',''),'&','&'),'*',''),' ',''),'-','')) like upper('$PLedger_Name')) ";
		}
	}
	
			
			$query1 = $query1." order by clients.ledger_number ";	  
			
		//ECHO  $query1;//exit;
	$resultsearch=mysqli_query($connection,$query1) or die(mysqli_error($connection));
	$totalrows = mysqli_num_rows($resultsearch);
		
	if ($startrange=='') $startrange = 0;
	if ($perpage=='')	 $perpage = 20;
			
	$query1 = $query1." limit ".$startrange.",".$perpage;
		
	$result1=mysqli_query($connection,$query1) or die(mysqli_error($connection));
	
	while($rows=mysqli_fetch_array($result1)){
		extract($rows);
		$Ledger_name1 = str_replace("'", "%27", $Ledger_name);
		$ct+=1;
		if($ct%2==0)
		{
			$Color="style='color:#0000FF;background-color:".$grid_color1."'";
			
			}else{
				
			$Color="style='color:#0000FF;background-color:".$grid_color2."'";	
		}

		$KeyLine_Reference=$rows[1];
		if ($rows[2] >= 1){
			$KeyLine_Reference =$rows[1]. "#" . $rows[3];
		}

		echo "<tr $Color>
				<td><span class='style3'><a href='List_SorKeyline.php?lcode=$Keyline_Id&frm=$frm'>$KeyLine_Reference</a></span></td>
			</tr>";
		
		
	}
		
	echo"<tr><td colspan='3'>&nbsp;</td></tr>
		 <tr><td colspan='3'><table width='100%' border=0><tr><td width='270'>&nbsp;</td><td width='130' align='center'>";
			
	$diff= $startrange - $perpage;
			
	if (($diff) >= 0 ){
		$prvstartrange = $startrange - $perpage;
		echo"<img src='img/arrowleft.jpg' title='Previous' onMouseOver=\"style.cursor='hand'\"  onclick=SetPrvPage('".$prvstartrange."','".$perpage."')>";
	}
	else
		echo "&nbsp;";
			
	echo"</td><td width='130' align='center'>";
			
			
	if ($startrange <= $totalrows){
		$startrange = $startrange + $perpage;
		if  ($startrange <= $totalrows)
			echo"<img src='img/arrowright.jpg' title='Next' onMouseOver=\"style.cursor='hand'\" onclick=SetNextPage('".$startrange."','".$perpage."')>";
	} else
		echo "&nbsp;";
				
	echo"</td><td width='270'>&nbsp;</td></tr>";
	echo "</table>";
}

?>