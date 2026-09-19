<?

$table_mois = array ("janvier","février","mars","avril","mai","juin","juillet","août","septembre","octobre","novembre","décembre");	    
$trimArray= array("1","1","1","1","2","2","2","2","3","3","3","3");
$aujourdhui = date("j bb Y à g:i a");
$indMois= date("n");
$moisAff=$table_mois[$indMois-1];
$aujourdhui=ereg_replace("bb",$moisAff,$aujourdhui);
$trimScol=date("Y").$trimArray[$indMois-1];
$_SESSION["trimScol"]=$trimScol;

// Inclure la classe ODBC
include ($base_odbc);

if(isset($base_mssql))
	include($base_mssql);

/***********************************************************************************************************************
Sigare
***********************************************************************************************************************/
// Ajouter la variable $besoinSigare = 0
// dans les fichiers ou on n'utilise pas cette base
// ou le nombre d'instance qu'on utilise $besoinSigare = 2, $besoinSigare = 3, etc.

if (!isset($besoinSigare))
	$besoinSigare = 0;


for ($x = 1; $x <= $besoinSigare; $x++)
{
	$base_vxchb2_tmp = $base_vxchb2;
	if ($x > 1)
		$base_vxchb2_tmp .= $x;

	$$base_vxchb2_tmp = new base_sigare;
	$$base_vxchb2_tmp->ouvreBase();
}

/***********************************************************************************************************************
BIQ - SqlServer
***********************************************************************************************************************/
// Ouverture de base_mysql_biq
if($besoinSigareBiq)
{
	//$$base_mysql_biq = new base_mysql_biq;
	//$$base_mysql_biq->ouvreBase();
	$$base_mssql_biq = new base_mssql_biq;
	$$base_mssql_biq->ouvreBase();
}

?>