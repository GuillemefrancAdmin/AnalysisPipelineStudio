<?
/********************************************************************************

	Fichier :	remote_commentaire.php
	Description   : Sert à rappatrier le commentaire à l'admission selon le code de commentaire saisi
	 			 Fonction avec le programme principale : commentaire_adm.html
	Date 	    : 18 janvier 2011
	Auteurs       : Dan Savoie
	Modifications : 

********************************************************************************/

// ******************************************************************
// *		Initialisation des paramètres initiaux de la page  	   *
// ******************************************************************

// Header à ajouter en début de page
ob_start();

// Inclure le fichier de configuration
include("../config/config.php");

//Sélection des bases de données
$besoinSigare=1;

//inclure les fichiers importants apres le header
include ($debut_page);


// ******************************************************
// *		Affichage de la page				      *
// ******************************************************

$code_comment = $_REQUEST["code_comment"];
$retour_comment = '';
$retour_nb_comment = 0;
$retour_reference_code = '';
$retour_ind_delai_obl    = '';
$retour_delai_base		= '';
$retour_ind_comment		= '';
$retour_ind_delai		= ''; 
 
//Construction de la requête de récupération des commentaires
$sql =  "SELECT desc_comment_adm, code_comment_adm_nouv
		 FROM commentaire_adm 
		WHERE Upper(code_comment_adm) = Upper('".$code_comment."')";
$sigare->executeSql($sql);
If ($sigare->recordSuivant())
{
	$retour_comment 		= $sigare->Record["desc_comment_adm"];
	$retour_reference_code   = $sigare->Record["code_comment_adm_nouv"];	
	
	If (Trim($retour_reference_code) != '' )
	{
		$le_code = $retour_reference_code;
	}
	Else
	{
		$le_code = $code_comment;
	}
		
	//Aller chercher les infos du nouveau code puisque est déjà une référence de l'ancien code
	$sql = "SELECT ind_delai_obl, code_delai_base, ind_comment_visible, ind_delai_visible
			FROM commentaire_adm 
		    WHERE Upper(code_comment_adm) = Upper('".$le_code."')";
	$sigare->executeSql($sql);
	If ($sigare->recordSuivant())
	{
		$retour_ind_delai_obl    = $sigare->Record["ind_delai_obl"];	
		$retour_delai_base		= $sigare->Record["code_delai_base"];	
		$retour_ind_comment		= $sigare->Record["ind_comment_visible"];	
		$retour_ind_delai		= $sigare->Record["ind_delai_visible"];	
	}
	
	
	//Sert à aller chercher le nombre d'occurences du commentaires utilisés
	$sql = "SELECT Count(code_comment_adm) as nb_comment 
			FROM a_comment_adm 
		    WHERE Upper(code_comment_adm) = Upper('".$code_comment."')";
	$sigare->executeSql($sql);
	If ($sigare->recordSuivant())
	{
		$retour_nb_comment = $sigare->Record["nb_comment"];
	}
}
Else
{
	 $retour_comment = "CODE INVALIDE";
}


//Sert a appeler la function contenu dans $_REQUEST["retour"] avec le paramètres "table_retour"
$script  = "<script language='javascript'>";
$script .='table_retour = new Array();';
$script .='table_retour["desc_comment"]     = "'.$retour_comment.'";';
$script .='table_retour["nb_comment"]       = "'.$retour_nb_comment.'";';
$script .='table_retour["code_reference"]   = "'.$retour_reference_code.'";';
$script .='table_retour["ind_delai_obl"]    = "'.$retour_ind_delai_obl.'";';
$script .='table_retour["delai_base"]       = "'.$retour_delai_base.'";';
$script .='table_retour["ind_comment"]      = "'.$retour_ind_comment.'";';
$script .='table_retour["ind_delai"]   	    = "'.$retour_ind_delai.'";';
$script .= "window.parent." . $_REQUEST["retour"] . "(table_retour)\n;";
$script .= "</script>";

print $script;


// ******************************************************
// *			Fin de l'affichage de la page			 *
// ******************************************************


// Fermeture des bases de données
include($ferme_base);

// Impression de l'output
ob_end_flush();
?>