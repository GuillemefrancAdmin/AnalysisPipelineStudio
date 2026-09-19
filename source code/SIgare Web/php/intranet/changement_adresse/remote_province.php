<?
/********************************************************************************

	Fichier :	remote_province.php
	Description :	Cette page liste les provinces
	Date :		04 avril 2005
	Auteurs:	Nicolas Proulx
	Modifications :

********************************************************************************/

// ******************************************************************
// *		Initialisation des paramètres initiaux de la page   *
// ******************************************************************

//démarrage du buffer
ob_start();

//Ne pas revalider la cache
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");             // Date du passé
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // toujours modifié
header("Cache-Control: no-cache, must-revalidate");           // HTTP/1.1
header("Pragma: no-cache");

//inclure le fichier de configurations
include "../config/config.php";

//Sélection des bases de données
$besoinAxpchcMysql=false;
$besoinSigare=1;

//Inclure le header
include($header);

//Inclure les fichiers importants apres le header
include ($debut_page);

//Titre de la page
$titrePage = "Changement d'adresse";

// ******************************************************
// *		Affichage de la page			*
// ******************************************************

$pays = $_REQUEST["pays"];

//construction de la requete de récupération des provinces
$sql =  "select desc_prov, code_prov from province ";

if($pays == "001") //Canada
	$sql .=	"where (code_prov > '001' and code_prov < '050') ";

if($pays == "050") //USA
	$sql .=	"where (code_prov > '050' and code_prov < '160') ";
	
if($pays != "001" && $pays != "050") //Autre
	$sql .=	"where code_prov = '".$pays."' ";

$sql .=	"order by desc_prov";

$i=0;	
$sigare->executeSql($sql);

while($sigare->recordSuivant())
{
	$code_prov = $sigare->Record["code_prov"];
					  	
	$desc_prov = trim($sigare->Record["desc_prov"]);
	$desc_prov = ucfirst(strtolower($desc_prov));
	
	$tableprov[$i][0] = $code_prov;
	$tableprov[$i][1] = $desc_prov;
	$i++;
}

$nbProv = $i;	
$script = "";
$script = "<script language='javascript'>\n";
$script .= "tableprov=new Array(".$nbProv.");\n";

for ($i = 0; $i < $nbProv; $i++) 
{
	$script.="tableprov[".($i)."]=new Array(\"".$tableprov[$i][0]."\",\"".$tableprov[$i][1]."\");\n";
}

$script .= "window.parent." . $_REQUEST["retour"]."(tableprov);\n";
$script .= "</script>\n";

print $script;

// ******************************************************
// *			Fin de l'affichage de la page	*
// ******************************************************


// Fermeture des bases de données
include($ferme_base);

// Impression de l'output
ob_end_flush();
?>