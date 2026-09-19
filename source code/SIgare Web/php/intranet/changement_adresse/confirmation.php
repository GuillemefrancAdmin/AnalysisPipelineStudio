<?php
/********************************************************************************

	Fichier :	confirmation.php
	Description :	Demande un confirmation des données à l'utilisateur
	Date :		11 avril 2005
	Auteurs:	Martin Pilote
	Modifications :
	
	29-01-07  S.L.	Standardisation
	

********************************************************************************/

// ******************************************************************
// *		Initialisation des paramètres initiaux de la page   *
// ******************************************************************

//démarrage du buffer
ob_start();

//démarrage de la session
session_start();

//Titre de la page
$titrePage = "Changement d'adresse";

//Ne pas revalider la cache
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");             // Date du passé
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // toujours modifié
header("Cache-Control: no-cache, must-revalidate");           // HTTP/1.1
header("Pragma: no-cache");

//inclure le fichier de configurations
include "../config/config.php";

$menu = false;

//inclure les fonctions
include("include/fonctions.php");

//Sélection des bases de données
$besoinAxpchcMysql=false;
$besoinSigare=1;

//Inclure le header
include($header);

//Inclure les fichiers importants apres le header
include ($debut_page);


include ("../changement_adresse/validation.php");

$_SESSION["rue_infoperso"] = trim(stripslashes($_POST["rue_infoperso"]));
$_SESSION["code_postal_infoperso"] = trim($_POST["code_postal_infoperso"]);
$_SESSION["province_boite_infoperso"] = trim(stripslashes($_POST["province_boite_infoperso"]));
$_SESSION["municipalite_boite_infoperso"] = trim(stripslashes($_POST["municipalite_boite_infoperso"]));
$_SESSION["tel_infoperso_1"] = trim($_POST["tel_infoperso_1"]);
$_SESSION["tel_infoperso_2"] = trim($_POST["tel_infoperso_2"]);
$_SESSION["couriel_infoperso"] = trim($_POST["couriel_infoperso"]);
$_SESSION["pays_infoperso"] = trim($_POST["pays_infoperso"]);
$_SESSION["province_liste_infoperso"] = trim($_POST["province_liste_infoperso"]);
$_SESSION["municipalite_liste_infoperso"] = trim($_POST["municipalite_liste_infoperso"]);
$_SESSION["courriel_emploie_infoperso"] = trim($_POST["courriel_emploie_infoperso"]);
$_SESSION["cell_infoperso_1"] = trim($_POST["cell_infoperso_1"]);
$_SESSION["cell_infoperso_2"] = trim($_POST["cell_infoperso_2"]);

// ******************************************************
// *		Affichage de la page			*
// ******************************************************
?>


<html>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
	<title></title>
</head>

<body>	 
<p class="titre" align="center">Confirmation</p>

<form name="form1" action="../changement_adresse/sauvegarde.php" method="post">

<table width="100%" >
<tr>
	<td align="center">
	<table width="400" class="borduretout">
	<tr>
		<td align="center">
		<table border="0" width="100%">
		<tr><td colspan="2" class="soustitre bgcontenu borduretout"><h3>Informations personnelles</h3></td></tr>
		<?php
		// No civique
		if(!empty($_SESSION["no_civique_infoperso"]))
			echo "<tr><td width=\"200\">No civique : </td><td>".$_SESSION["no_civique_infoperso"]."</td></tr>";
		
		
		// Appartement
		if(!empty($_SESSION["appartement_infoperso"]))
			echo "<tr><td width=\"200\">Appartement : </td><td>".$_SESSION["appartement_infoperso"]."</td></tr>";
		
		
		// Nom de la rue
		if(!empty($_SESSION["rue_infoperso"]))
			echo "<tr><td width=\"200\">Rue : </td><td>".str_replace("\'", "'",$_SESSION["rue_infoperso"])."</td></tr>";
		
		
		// Code Postal
		if(!empty($_SESSION["code_postal_infoperso"]))
			echo "<tr><td width=\"200\">Code_postal : </td><td>".$_SESSION["code_postal_infoperso"]."</td></tr>";
		
		
		// Pays
		if(!empty($_SESSION["pays_infoperso"]))
		{
			$sql  = "select desc_prov from province ".
				"where code_prov = '".$_SESSION["pays_infoperso"]."'";
			$sigare->executeSql($sql);		
			$sigare->recordSuivant();
			$desc_prov = $sigare->Record["desc_prov"];

			echo "<tr><td width=\"200\">Pays : </td><td>".$desc_prov."</td></tr>";
		}
		
		
		// Province si sélectionner dans la liste
		if(!empty($_SESSION["province_liste_infoperso"]))
		{
			$sql  = "select desc_prov from province ".
				"where code_prov = '".$_SESSION["province_liste_infoperso"]."'";
			$sigare->executeSql($sql);		
			$sigare->recordSuivant();
			$desc_prov = $sigare->Record["desc_prov"];

			echo "<tr><td width=\"200\">Province : </td><td>".$desc_prov."</td></tr>";
		}
		
		
		// Province si entrée dans la boite
		if(!empty($_SESSION["province_boite_infoperso"]))
			echo "<tr><td width=\"200\">Province : </td><td>".str_replace("\'", "'",$_SESSION["province_boite_infoperso"])."</td></tr>";
		
		
		// Ville si sélectionner dans la liste
		if(!empty($_SESSION["municipalite_liste_infoperso"]))
		{
			$sql  = "select desc_munic from municipalite ".
				"where code_munic = '".$_SESSION["municipalite_liste_infoperso"]."'";
			$sigare->executeSql($sql);		
			$sigare->recordSuivant();
			$desc_munic = ucfirst(strtolower($sigare->Record["desc_munic"]));

			echo "<tr><td width=\"200\">Municipalite : </td><td>".$desc_munic."</td></tr>";
		}
		
		// ville si sélectionner dans la liste
		if(!empty($_SESSION["municipalite_boite_infoperso"]))
			echo "<tr><td width=\"200\">Municipalite : </td><td>".str_replace("\'", "'",$_SESSION["municipalite_boite_infoperso"])."</td></tr>";
		
		
		// Téléphone
		if(!empty($_SESSION["tel_infoperso_1"]))
			echo "<tr><td width=\"200\">Téléphone : </td><td>(".$_SESSION["tel_infoperso_1"].") ".substr($_SESSION["tel_infoperso_2"],0,3)."-".substr($_SESSION["tel_infoperso_2"],3,4)."</td></tr>";
			
		// Cellulaire
		if(!empty($_SESSION["cell_infoperso_1"]))
			echo "<tr><td width=\"200\">Cellulaire : </td><td>(".$_SESSION["cell_infoperso_1"].") ".substr($_SESSION["cell_infoperso_2"],0,3)."-".substr($_SESSION["cell_infoperso_2"],3,4)."</td></tr>";
		
		
		// Courriel
		if(!empty($_SESSION["couriel_infoperso"]))
			echo "<tr><td width=\"200\">Courriel : </td><td>".$_SESSION["couriel_infoperso"]."</td></tr>";
			
		// Courriel au travail
		if(!empty($_SESSION["courriel_emploie_infoperso"]))
			echo "<tr><td width=\"200\">Courriel au travail : </td><td>".$_SESSION["courriel_emploie_infoperso"]."</td></tr>";
		
		
		?>
		</table>
		</td>
	</tr>
	<tr>
		<td>&nbsp;</td>
	</tr>
	<tr>
		<td>&nbsp;</td>
	</tr>
	</table>
	</td>

</tr>
</table>
<br>
<p align="center">
        <input type="button" onclick="document.location.href='index.php';" value="Retour">
        &nbsp;&nbsp
        <input type="submit" value="Valider">
</p>

</form>
</body>
</html>

<?php
// ******************************************************
// *			Fin de l'affichage de la page	*
// ******************************************************
// 
//fermeture des base de données
include($ferme_base);
?>