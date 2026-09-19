<?
/**********************************************************************
		Global                     
**********************************************************************/

include("../scripts.config.php");

/**********************************************************************
			Variables lors des tests de programmation
**********************************************************************/

// variable qui permet l'envoi des mail ou non (T or F)
$conf["errormail"]["enabled"] = $is_prod;

/***********************************************************************
		Active Directory (AD)						
***********************************************************************/

// AD employe
$conf["ad"]["domain"] = "uqac.ca";
$conf["ad"]["container"] = "OU=Unites organisationnelles,DC=uqac,DC=ca";
$conf["ad"]["user"] = $compte_ad_user;
$conf["ad"]["pwd"] = $compte_ad_password;

// AD etudiant
$conf["adetu"]["domain"] = "etu.uqac.ca";
$conf["adetu"]["container"] = "DC=etu,DC=uqac,DC=ca";

/************************************************************************
	Autres variables importantes pour le programme
************************************************************************/

// Langage de conversion pour les fonctions php
setlocale (LC_ALL, 'fr_CA');

//mail pour les message d'erreur
$conf["errormail"]["title"] = "Erreur de synchronisation des comptes (ActiveDirectory -> Sigare/Ingres)";
$conf["errormail"]["adresse"] = "bottin@uqac.ca";

?>