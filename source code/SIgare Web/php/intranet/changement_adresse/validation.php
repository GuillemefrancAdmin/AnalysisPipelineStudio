<?
/********************************************************************************

	Fichier :	validation.php
	Description :	Valide les information du formulaire
	Date :		11 avril 2005
	Auteurs:	Martin Pilote
	Modifications :
	
	29-01-07  S.L. Standardisation

********************************************************************************/

// Sauvegarde des information dans des variables session
$_SESSION["no_civique_infoperso"] = isset($_REQUEST["no_civique_infoperso"])?$_REQUEST["no_civique_infoperso"]:"";
$_SESSION["appartement_infoperso"] = isset($_REQUEST["appartement_infoperso"])?$_REQUEST["appartement_infoperso"]:"";
$_SESSION["rue_infoperso"] = isset($_REQUEST["rue_infoperso"])?str_replace("\'","'",$_REQUEST["rue_infoperso"]):"";
$_SESSION["code_postal_infoperso"] = isset($_REQUEST["code_postal_infoperso"])?strtoupper($_REQUEST["code_postal_infoperso"]):"";
$_SESSION["pays_infoperso"] = isset($_REQUEST["pays_infoperso"])?$_REQUEST["pays_infoperso"]:"";
$_SESSION["province_liste_infoperso"] = isset($_REQUEST["province_liste_infoperso"])?$_REQUEST["province_liste_infoperso"]:"";
$_SESSION["province_boite_infoperso"] = isset($_REQUEST["province_boite_infoperso"])?str_replace("\'","'",$_REQUEST["province_boite_infoperso"]):"";
$_SESSION["municipalite_liste_infoperso"] = isset($_REQUEST["municipalite_liste_infoperso"])?$_REQUEST["municipalite_liste_infoperso"]:"";
$_SESSION["municipalite_boite_infoperso"] = isset($_REQUEST["municipalite_boite_infoperso"])?str_replace("\'","'",$_REQUEST["municipalite_boite_infoperso"]):"";
$_SESSION["tel_infoperso_1"] = isset($_REQUEST["tel_infoperso_1"])?$_REQUEST["tel_infoperso_1"]:"";
$_SESSION["tel_infoperso_2"] = isset($_REQUEST["tel_infoperso_2"])?$_REQUEST["tel_infoperso_2"]:"";
$_SESSION["couriel_infoperso"] = isset($_REQUEST["couriel_infoperso"])?$_REQUEST["couriel_infoperso"]:"";
$_SESSION["courriel_emploie_infoperso"] = isset($_REQUEST["courriel_emploie_infoperso"])?$_REQUEST["courriel_emploie_infoperso"]:"";


//*******************************************************************************
//	Validation des données personnelles					*
//*******************************************************************************


// No civique
if(isset($_SESSION["no_civique_infoperso"]) and !empty($_SESSION["no_civique_infoperso"]))
	$valide["no_civique_infoperso"] = ValideEntier($_SESSION["no_civique_infoperso"]);
else
	$valide["no_civique_infoperso"] = true;


//Code Postal	
if (empty($_SESSION["code_postal_infoperso"]))
	$valide["code_postal_infoperso"] = false;
else
{	
	//Valide le format de saisi
	$type_cp = ValideCodePostal($_SESSION['pays_infoperso'],$_SESSION["code_postal_infoperso"]);
		
	if(!empty($type_cp))
		$valide["code_postal_infoperso"] = false;
	else
		$valide["code_postal_infoperso"] = true;
}


// Pays
$valide["pays_infoperso"] = (!empty($_SESSION["pays_infoperso"]) ? true : false);


// No d'appartement
if(!empty($_SESSION["appartement_infoperso"]))
	$valide["appartement_infoperso"] = ValideAlphaNum($_SESSION["appartement_infoperso"]);
else
	$valide["appartement_infoperso"] = true;


// Nom de la rue
if(!empty($_SESSION["rue_infoperso"]))
	$valide["rue_infoperso"] = ValideAlphaNum($_SESSION["rue_infoperso"]);
else
	$valide["rue_infoperso"] = false;


// Province
if(empty($_SESSION["province_liste_infoperso"]) && empty($_SESSION["province_boite_infoperso"]))
	$valide["province_infoperso"] = false;
elseif(!empty($_SESSION["province_liste_infoperso"]))
	$valide["province_infoperso"] = (!empty($_SESSION["province_liste_infoperso"]) ? true : false);
elseif(!empty($_SESSION["province_boite_infoperso"]))
	$valide["province_infoperso"] = ValideAlphaNum($_SESSION["province_boite_infoperso"]);
else
	$valide["province_infoperso"] = true;


// Ville
if(empty($_SESSION["municipalite_liste_infoperso"]) && empty($_SESSION["municipalite_boite_infoperso"]))
	$valide["municipalite_infoperso"] = false;
elseif(!empty($_SESSION["municipalite_liste_infoperso"]))
	$valide["municipalite_infoperso"] = (!empty($_SESSION["municipalite_liste_infoperso"]) ? true : false);
elseif(!empty($_SESSION["municipalite_boite_infoperso"]))
	$valide["municipalite_infoperso"] = ValideAlphaNum($_SESSION["municipalite_boite_infoperso"]);
else
	$valide["municipalite_infoperso"] = true;


//Telephone Residence
if(!empty($_SESSION['tel_infoperso_1']) || !empty($_SESSION['tel_infoperso_2']))
{	
	//Numérique
	if (!ValideEntier($_SESSION['tel_infoperso_1']) || 
	    !ValideEntier($_SESSION['tel_infoperso_2']))
	{
		$valide["tel_infoperso"] = false;
	}
	else
	{
		//Valide le format de saisi
		$type_tel = ValideTelephone($_SESSION['pays_infoperso'],$_SESSION['tel_infoperso_1'],$_SESSION['tel_infoperso_2']);
		
		if(!empty($type_tel))
			$valide["tel_infoperso"] = false;
		
		//Indicatif
		elseif(!empty($_SESSION['tel_infoperso_1']) && empty($_SESSION['tel_infoperso_2']))
			$valide["tel_infoperso"] = false;
		else
			$valide["tel_infoperso"] = true;
	}
}
else
	$valide["tel_infoperso"] = true;


// Courriel
if(!empty($_SESSION["couriel_infoperso"]))
	$valide["couriel_infoperso"] = ValideCourriel($_SESSION["couriel_infoperso"]);
else
	$valide["couriel_infoperso"] = true;

// Courriel au travail
if(!empty($_SESSION["courriel_emploie_infoperso"]))
	$valide["courriel_emploie_infoperso"] = ValideCourriel($_SESSION["courriel_emploie_infoperso"]);
else
	$valide["courriel_emploie_infoperso"] = true;

//Date de naissance
if(!empty($_SESSION["jour_infoperso"]) || !empty($_SESSION["mois_infoperso"]) || !empty($_SESSION["annee_infoperso"]))
{
	$annee_actuelle = date("Y");
	if(!ValideDate($_SESSION["jour_infoperso"],$_SESSION["mois_infoperso"],$_SESSION["annee_infoperso"]) ||
	   ($annee_actuelle - $_SESSION["annee_infoperso"]) > 100 || ($annee_actuelle - $_SESSION["annee_infoperso"]) < 10)
	{
		$valide["date_naiss_infoperso"] = false;
	}
	else
		$valide["date_naiss_infoperso"] = true;
}
else
	$valide["date_naiss_infoperso"] = true;


// ******************************************************
// *	Fin des validations				*
// ******************************************************

$_SESSION['valide'] = $valide;
foreach($valide as $key => $value)
{
	// Vérifie la présence d'une erreur
	if($value == false)
	{
		// Retour a la saisie des données
		header("Location: index.php");
		
		//arret du buffer et affichage de la page
		ob_end_flush();
		exit;
	}
	
}

?>