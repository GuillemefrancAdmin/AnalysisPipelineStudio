<?php

ini_set('display_errors', 0);
// Inclure le fichier de configuration
include("../../config/config.php");
include($fonctions_date);
$redirection_bd = false;

//Sélection des bases de données
$besoinSigare=1;
$sqlSelectClauseValids = array("select etudiant.* from","select e.* from","select distinct etudiant.* from","select distinct e.* from");

//inclure les fichiers importants apres le header
include ($ouvre_base);

function validateDate($date)
{
	$arr_date = explode('-', $date);
	$isValid = (count($arr_date) == 3 && checkdate($arr_date[1], $arr_date[2], $arr_date[0]));
	if (!$isValid)
		echo $date, " n'est pas une date valide";	
	return $isValid;
}

function validateSelectClause($sql, $selectClauses){		
	foreach ($selectClauses as &$clause) {				
		if (substr(strtolower($sql), 0, strlen($clause)) === $clause){
			return true;
		}
	}
	return false;
}
 

if($_POST["action"] == "Enregistrer") 
{

	$notification_id			= $_POST["notification_id"];
	$ordrenotification		= $_POST["ordrenotification"];
	$nom = str_replace("'", "''", utf8_decode(stripslashes($_POST["nom"])));
	$dateDebutnotification	= $_POST["dateDebut"];
	$dateFinnotification	= $_POST["dateFin"];
	$listeCdpermTxt		= $_POST["listeCdperm"];
	$titre= str_replace("'", "''", utf8_decode(stripslashes($_POST["titre"])));	
	$notification_type = $_POST["notification_type"];
	$description = str_replace("'", "''", utf8_decode(stripslashes($_POST["description"])));
	$hyperlien = str_replace("'", "''", utf8_decode(stripslashes($_POST["hyperlien"])));
	$condition = $_POST["condition"];
	
/* 	echo $notification_id;
	echo $ordrenotification;
	echo $nom ;
	echo $dateDebutnotification;
	echo $dateFinnotification;
	echo $listeCdpermTxt;
	echo $titre;	
	echo $notification_type ;
	echo $description ;
	echo $hyperlien ;
	echo $condition ;
	
	*/
/*
	if($dateDebutnotification == "")	
		$dateDebutnotification	= "0001-01-01";
	
	if($dateFinnotification == "")		
		$dateFinnotification	= "0001-01-01";
*/	

	if ($dateDebutnotification != "" && $dateFinnotification != "")
	{
		if (!validateDate($dateDebutnotification) || !validateDate($dateFinnotification)){
			exit();
		}
	}
	else
	{
		echo utf8_encode("Vous devez entrer une date de début et une date de fin valide.");
		exit();
	}	
	
	if (strlen($titre) > 150){
		echo utf8_encode("Le titre ne doit pas contenir plus de 150 caractères. ");
		exit();
	}
	
	if (strlen($description) > 250){
		echo utf8_encode("La description ne doit pas contenir plus de 250 caractères. ");
		exit();
	}
	
	if (strlen($hyperlien) > 250){
		echo utf8_encode("L'Hyperlien ne doit pas contenir plus de 250 caractères. ");
		exit();
	}	
	
	// Vallidation de l'hyperlien
	if ($hyperlien !== "" && filter_var($hyperlien, FILTER_VALIDATE_URL) === FALSE) {
		echo utf8_encode("Vous devez entrer un Hyperlien valide. ");
		exit();
	}		
		
	// Nouvelle notification
	if($notification_id == 0) {

		// nom
		if($nom == "") {
			echo "Vous devez entrer un identifiant pour la notification.";
			exit();
		}
		
		$sql = "SELECT notification_id FROM notification WHERE nom = '". $nom ."';";
		$sigare->executeSql($sql);
		$sigare->recordSuivant();
		if(isset($sigare->Record["notification_id"])) {
			echo "L'identifiant de la notification existe déjà";
			exit();
		}
				
		// Liste de code permanent
		$listeCdpermTmp = explode("\n", $listeCdpermTxt);
		
		// Enregistrement de la notification
		$sql = "INSERT INTO notification(nom, titre,description,hyperlien,notification_type_id, datedebut, datefin, ordreaffichage) 
				VALUES('". $nom ."', '". $titre ."','". $description ."','". $hyperlien ."', ". $notification_type  ." , '". mettre_date_format_vx($dateDebutnotification) ." 00:00:00', '". mettre_date_format_vx($dateFinnotification) ." 23:59:59', ". $ordrenotification .");";
		if(!$sigare->executeSql($sql)) {
			echo "Erreur";
			echo $sql;
			exit();
		}
		
		$sql = "SELECT notification_id FROM notification ORDER BY notification_id DESC";
		$sigare->executeSql($sql);
		$sigare->recordSuivant();
		$notification_id = $sigare->Record["notification_id"];
		
		// Enregistrement de la liste de code permanent
		if(is_array($listeCdpermTmp)) {
			foreach($listeCdpermTmp as $no=>$cdperm) {
				if(trim($cdperm) != "") {
					$sql = "INSERT INTO notification_etudiant(notification_id, cdperm) VALUES(". $notification_id .", '". $cdperm ."');";
					$sigare->executeSql($sql);
				}
			}
		}
		
		// Gestion de la condition
		if(isset($condition)) {
			$sql = "DELETE FROM notification_condition WHERE notification_id = ". $notification_id;
			$sigare->executeSql($sql);	
			
			if($condition != 0)
			{
				$sql = "INSERT INTO notification_condition (notification_id,condition_id)VALUES(". $notification_id .", ". $condition .");";
				$sigare->executeSql($sql);	
			}
		}
		

		exit();
	} else {
		$sql = "SELECT * FROM notification WHERE notification_id = ". $notification_id;
		$sigare->executeSql($sql);
		$sigare->recordSuivant();
			
		// nom
		if($nom == "") {
			echo utf8_encode("Vous devez entrer un identifiant pour la notification.");
			exit();
		}
		
		$sql = "SELECT notification_id FROM notification WHERE nom = '". $nom ."' AND notification_id != ". $notification_id;
		$sigare->executeSql($sql);
		$sigare->recordSuivant();
		
		if(isset($sigare->Record["notification_id"])) {
			echo utf8_encode("L'identifiant de la notification existe déjà");
			exit();
		}
		
		// notification existente

		$sql = "DELETE FROM notification_etudiant WHERE notification_id = ". $notification_id;
		$sigare->executeSql($sql);
		
		// Liste de code permanent
		$listeCdpermTmp = explode("\n", $listeCdpermTxt);
			
		// Mise à jour de la notification
						
		$sql = "Update notification
				set nom = '". $nom ."', 
				titre = '". $titre ."', 
				description = '". $description ."', 				
				hyperlien = '". $hyperlien ."',
				notification_type_id = ". $notification_type  .",
				datedebut = '". mettre_date_format_vx($dateDebutnotification) ." 00:00:00', 
				datefin = '". mettre_date_format_vx($dateFinnotification) ." 23:59:59', 
				ordreaffichage = ". $ordrenotification ." where notification_id = ". $notification_id .";";	
		
		
		if(!$sigare->executeSql($sql)) {
			echo "Erreur";
			echo $sql;
			exit();
		}
		
		// Enregistrement de la liste de code permanent
		if(is_array($listeCdpermTmp)) {
			foreach($listeCdpermTmp as $no=>$cdperm) {
				if(trim($cdperm) != "") {
					$sql = "INSERT INTO notification_etudiant(notification_id, cdperm) VALUES(". $notification_id .", '". $cdperm ."');";
					$sigare->executeSql($sql);
				}
			}
		}
		
		// Gestion de la condition
		if(isset($condition)) {
			$sql = "DELETE FROM notification_condition WHERE notification_id = ". $notification_id;
			$sigare->executeSql($sql);	
			
			if($condition != 0)
			{
				$sql = "INSERT INTO notification_condition (notification_id,condition_id)VALUES(". $notification_id .", ". $condition .");";
				$sigare->executeSql($sql);	
			}
		}
		
		
		exit();
	}
}

if($_POST["action"] == "supprimerNotification") {
	$notification_id	= $_POST["notification_id"];
	$nom	= $_POST["nom"];
	
	$sql = "DELETE FROM notification WHERE notification_id = ". $notification_id;
	$sigare->executeSql($sql);
	
	$sql = "DELETE FROM notification_etudiant WHERE notification_id = ". $notification_id;
	$sigare->executeSql($sql);
	
	$sql = "DELETE FROM notification_condition WHERE notification_id = ". $notification_id;
	$sigare->executeSql($sql);	
	
	exit();
}

if($_POST["action"] == "EnregistrerCondition") {
	if($_POST["condition"] == 0) {
		// Recherche du dernier ID des conditions
		$sql = "SELECT condition_id FROM condition ORDER BY condition_id DESC";
		$sigare->executeSql($sql);
		$sigare->recordSuivant();
		$condition_id = $sigare->Record["condition_id"]+1;
		
		// Validation des champs
		if($_POST["titreCondition"] == "") {
			echo utf8_encode("Vous devez entrer un titre à la condition.");
			exit();
		}				
		
		if($_POST["sqlCondition"] == ""){
			echo utf8_encode("Vous devez entrer une requete SQL à la condition.");
			exit();
		}							
		
		if(!validateSelectClause($_POST["sqlCondition"], $sqlSelectClauseValids )){
			echo utf8_encode("La requête sql doit débuter par ".join(' ou ', $sqlSelectClauseValids).". ");	
			exit();			
		}
			
		// Validation de la requete SQL
		$titreCondition		= utf8_decode(str_replace("'", "''", stripslashes($_POST["titreCondition"])));
		$sqlCondition		= utf8_decode(str_replace("\r\n", " ", stripslashes($_POST["sqlCondition"])));
		
		$sql = str_replace("\$cdperm", "LANM28088200", str_replace("\$sessionParam", "20111", str_replace("\$today", date("ymd"), $sqlCondition)));
        $sql = str_replace("\$sessionOfficielle", "20111", $sql);
		// Insertion de la nouvelle condition
		$sql = "INSERT INTO condition(nom, requete) VALUES('". $titreCondition ."', '". str_replace("'", "''", stripslashes($sqlCondition)) ."');";
		$sigare->executeSql($sql);
	}
	elseif(isset($_POST["condition"]) && $_POST["condition"] != 0) {
		// Validation des champs
		if($_POST["titreCondition"] == "") {
			echo utf8_encode("Vous devez entrer un titre à la condition.");
			exit();
		}
		if($_POST["sqlCondition"] == "") {
			echo utf8_encode("Vous devez entrer une requete SQL à la condition.");
			exit();
		}
		
		if(!validateSelectClause($_POST["sqlCondition"], $sqlSelectClauseValids )){
			echo utf8_encode("La requête sql doit débuter par ".join(' ou ', $sqlSelectClauseValids).". ");	
			exit();			
		}
		
		// Validation de la requete SQL
		$titreCondition		= utf8_decode(str_replace("'", "''", stripslashes($_POST["titreCondition"])));
		$sqlCondition		= utf8_decode(str_replace("\r\n", " ", stripslashes($_POST["sqlCondition"])));
		
		$sql = str_replace("\$cdperm", "LANM28088200", str_replace("\$sessionParam", "20111", str_replace("\$today", date("ymd"), $sqlCondition)));
        $sql = str_replace("\$sessionOfficielle", "20111", $sql);

		// Insertion de la nouvelle condition
		$sql = "UPDATE condition SET nom = '". $titreCondition ."', requete = '". str_replace("'", "''", stripslashes($sqlCondition)) ."' WHERE condition_id = ". $_POST["condition"];
		$sigare->executeSql($sql);
	}
}

if($_POST["action"] == "SupprimerCondition") {
	if($_POST["condition"] == 0) {
		echo utf8_encode("Il n'y a aucune condition à supprimer.");
		exit();
	}
	
	$sql = "DELETE FROM condition WHERE condition_id = ". $_POST["condition"];
	$sigare->executeSql($sql);

	$sql = "DELETE FROM notification_condition WHERE condition_id = ". $_POST["condition"];
	$sigare->executeSql($sql);	

	
	exit();
}

?>