<?
/***********************************************************************************************************************
	
  Gestion des notifications
 
  $RCSfile: notification.php,v $
  $Revision: 1.11 $
  $Date: 2010/03/01 21:14:18 $
 
  @author Mathieu Landry
  @copyright Service des technologie de l'information UQAC 2012
                                                                                                                                
  Description: Gestion des notifications du portail étudiant
  
  Modifications:

************************************************************************************************************************/

// Inclure le fichier de configuration
include("../../config/config.php");
include($fonctions_date);

//Sélection des bases de données
$besoinSigare=1;

//titre et lien de la page
$titrePage="Gestions des notifications du portail étudiant";

// Inclure le header
$fic_css_section = $fic_css_new;
include($header);

//inclure les fichiers importants apres le header
include ($debut_page);

//inclure le menu
include($c_menu);

// Inclusion de Jquery et blockui
?>

<link rel="stylesheet" type="text/css" media="screen" href="jquery/css/jqueryui-1.8.18.css">
<script type="text/javascript" src="jquery/js/jquery-1.7.2.js"></script>
<script type="text/javascript" src="jquery/js/jqueryui-1.8.18.min.js"></script>

<script src="blockui/js/blockui.js" type="text/javascript" charset="utf-8"></script>

<div id="blockui-div" style="text-align: left; padding: .5em .5em .55em; display:none">
	<div style="clear: both; margin-top: 1em;">
	<div style="padding: .5em .5em .55em; position: relative; vertical-align: middle; display: inline-block;"><img src="100wait.gif"></div>
	<div style="font-size: 12px; font-weight: bold; vertical-align: middle; position: relative; text-align: justify; display: inline-block; width: 350px;">Veuillez patienter pendant le traitement de la requête.</div>
	</div>
</div>

<script type="text/javascript" charset="utf-8">
    /* Pour BUG IE */
    if(typeof String.prototype.trim !== 'function') {
      String.prototype.trim = function() {
        return this.replace(/^\s+|\s+$/g, ''); 
      }
    }
    /* Pour BUG IE */
    

</script>
	

<div style="text-align: center;">
<h1><?=$titrePage;?></h1>

<form name="edit" target="_blank" method="post" >
<input type="hidden" name="edContent">
<input type="hidden" name="action">
<input type="hidden" name="notification_id">

<?php
	// Si il n'y a pas de notification_id, c'est une nouvelle notification
	if(!isset($_GET["notification_id"])) {
		$_GET["notification_id"] = 0;
	}
?>

<script language="Javascript">
	var modele0 = ' ';
	<?php 
	$x=1;
	if(isset($notification_modele)) { 
		foreach($notification_modele as $nom => $txt) {
			echo "var modele". $x ." = '". str_replace("\r\n", "", addslashes($txt)) ."';\n"; 
			$x++;
		}
	}
	?>

	// Enregistrement d'une notification
	function enregistrerNotification() {
		document.edit.action.value = 'Enregistrer';

		 $.blockUI({ message: $('#blockui-div'),
				 css: { 
						 width: '500px',
						 border: '2px solid black',
						 padding: '15px', 
						backgroundColor: '#FFF', 
						 '-webkit-border-radius': '10px', 
						 '-moz-border-radius': '10px', 
						 color: '#000' 
					 }
			 }); 

		var str = $("form").serialize();
		var jqXHR = $.ajax({
			type: "POST",
			data: str,
			url: "actionNotification.php",
			statusCode: {
				404: function() { alert('La page Ajax appellé n\'existe pas.'); }
			},
			success: function( data, textStatus, jq ) { },
			error: function ( jq, textStatus, errorThrown ) { alert('Erreur Ajax: '+ textStatus);}
		});

		// Si la connexion Ajax réussi
		jqXHR.success( function(msg) { 	
			$.unblockUI();
			if(msg != "") {
				alert(msg);
			}
			else
				window.location.href='listeNotifications.php';
		});
	}
	// Redirige vers les conditions d'affichage
	function modifierCondition(condition_id) {
		window.location.href='conditionAffichage.php?condition_id='+condition_id;
	}
</script>

<?php
	$sql = "SELECT n.*, ifnull(c.condition_id,0) as condition_id
			FROM notification n
			LEFT JOIN notification_condition nc
			ON  n.notification_id = nc.notification_id
			LEFT JOIN condition c
			ON  nc.condition_id = c.condition_id WHERE n.notification_id = ". $_GET["notification_id"];
				$sigare->executeSql($sql);
	$sigare->recordSuivant();
	
	$sigare->executeSql($sql);
	$sigare->recordSuivant();	
	

	if(!isset($sigare->Record["notification_id"])) {
		$notification_id = 0;
		$condition_id = 0;
		$notification_type_id = 0;
	}
	else {
		$notification_id = $sigare->Record["notification_id"];
		$condition_id = $sigare->Record["condition_id"];
		$notification_type_id = $sigare->Record["notification_type_id"];		
	}
?>

<table>
<tr>
	<td style="text-align: left;" nowrap>Identification notification:</td>
	<td style="text-align: left;">
		<input id="notification_id" name="notification_id" type="hidden" value="<?php echo $notification_id; ?>">
		<input id="nom" name="nom" type="text" value="<?php echo $sigare->Record["nom"]; ?>" style="width: 100px;">
	</td>
</tr>	
<tr>
	<td style="text-align: left;" nowrap>Titre notification:</td>
	<td style="text-align: left;">
		<input id="titre" name="titre" type="text" value="<?php echo $sigare->Record["titre"]; ?>" style="width: 600px;">
	</td>
</tr>

<tr>
	<td style="text-align: left;" nowrap>Description notification:</td>
	<td style="text-align: left;">
		<textarea name="description" style="width: 600px; height: 50px"><?php echo trim($sigare->Record["description"]); ?></textarea>
	</td>
</tr>
<tr>
	<td style="text-align: left;" nowrap>Hyperlien vers le détail:</td>
	<td style="text-align: left;">
		<input type="text" name="hyperlien" style="width: 800px; height: 16px" value='<?php echo trim($sigare->Record["hyperlien"]); ?>'/>
	</td>
</tr>

<tr>
	<td style="text-align: left;" nowrap>Priorité d'affichage:</td>
	<td style="text-align: left;">
		<select name="ordrenotification">
			<option value="1" <?php echo ($sigare->Record["ordreaffichage"] == 1 ? "SELECTED" : ""); ?>>1</option>
			<option value="2" <?php echo ($sigare->Record["ordreaffichage"] == 2 ? "SELECTED" : ""); ?>>2</option>
			<option value="3" <?php echo ($sigare->Record["ordreaffichage"] == 3 ? "SELECTED" : ""); ?>>3</option>
			<option value="4" <?php echo ($sigare->Record["ordreaffichage"] == 4 ? "SELECTED" : ""); ?>>4</option>
			<option value="5" <?php echo ($sigare->Record["ordreaffichage"] == 5 || $sigare->Record["ordreaffichage"] == '' ? "SELECTED" : ""); ?>>5</option>
			<option value="6" <?php echo ($sigare->Record["ordreaffichage"] == 6 ? "SELECTED" : ""); ?>>6</option>
			<option value="7" <?php echo ($sigare->Record["ordreaffichage"] == 7 ? "SELECTED" : ""); ?>>7</option>
			<option value="8" <?php echo ($sigare->Record["ordreaffichage"] == 8 ? "SELECTED" : ""); ?>>8</option>
			<option value="9" <?php echo ($sigare->Record["ordreaffichage"] == 9 ? "SELECTED" : ""); ?>>9</option>
			<option value="10" <?php echo ($sigare->Record["ordreaffichage"] == 10 ? "SELECTED" : ""); ?>>10</option>
		</select>
	</td>
</tr>
<tr>
	<td style="text-align: left;" nowrap>Période d'affichage (aaaa-mm-jj):</td>
	<td style="text-align: left;">
		Du
		<input 
			id="dateDebut" 
			name="dateDebut" 
			type="text" 
			value="<?php echo (substr($sigare->Record["datedebut"], 0, 10) != '0001-01-01' ? substr($sigare->Record["datedebut"], 0, 10) : ""); ?>" 
			style="width: 100px;">
		au
		<input 
			id="dateFin" 
			name="dateFin" 
			type="text" 
			value="<?php echo (substr($sigare->Record["datefin"], 0, 10) != '0001-01-01' ? substr($sigare->Record["datefin"], 0, 10) : ""); ?>" 
			style="width: 100px;">
		(inclusivement)
	</td>
</tr>
<tr valign="top">
	<td style="text-align: left;" nowrap>Liste des codes permanents:</td>
	<td style="text-align: left;">
<textarea name="listeCdperm" style="width: 200px; height: 400px">
<?php 
$sql = "SELECT * FROM notification_etudiant WHERE notification_id = ". $notification_id ." ORDER BY cdperm ASC";
$sigare->executeSql($sql);

while($sigare->recordSuivant()) {	
	echo trim($sigare->Record["cdperm"]) ."\n";
}
?>
</textarea>
	</td>
</tr>

<tr valign="top">
	<td style="text-align: left;" nowrap>Type de notification:</td>
	<td style="text-align: left;">
<?php 
$sql = "SELECT * FROM notification_type ORDER BY nom";
$sigare->executeSql($sql);
$x=0;
while($sigare->recordSuivant()) {	
	$notification_type[$x]["notification_type_id"]	= $sigare->Record["notification_type_id"];
	$notification_type[$x]["code"]		= $sigare->Record["code"];
	$notification_type[$x]["nom"]		= $sigare->Record["nom"];
	$x++;
}
?>
	<select name="notification_type">
<?php

	echo $notification_type_id;

	foreach($notification_type as $n=>$v) {
		echo "<option value=\"". $v["notification_type_id"] ."\" ". 
			(isset($notification_type_id) && $notification_type_id == $v["notification_type_id"] ? "SELECTED" : "") .">". $v["nom"] .
			"</option>";
	}
?>
	</select>
	</td>
</tr>

<tr valign="top">
	<td style="text-align: left;" nowrap>Autres conditions d'affichages:</td>
	<td style="text-align: left;">
<?php 
$sql = "SELECT * FROM condition ORDER BY nom";
$sigare->executeSql($sql);
$x=0;
while($sigare->recordSuivant()) {	
	$condition[$x]["condition_id"]		= $sigare->Record["condition_id"];
	$condition[$x]["nom"]		= $sigare->Record["nom"];
	$condition[$x]["requete"]		= $sigare->Record["requete"];
	$x++;
}
?>
	<select name="condition">
		<option value="0">Choisir une condition d'affichages</option>
<?php
	foreach($condition as $n=>$v) {
		echo "<option value=\"". $v["condition_id"] ."\" ". 
			(isset($condition_id) && $condition_id == $v["condition_id"] ? "SELECTED" : "") .">". $v["nom"] .
			"</option>";
	}
?>
	</select>
	<br>
<?php 
	if($_SESSION["matricule"] == "g031z") { 
?>
		<br>

			<input type="button" value="Modifier les conditions d'affichages (g031z seulement)" onclick="modifierCondition(document.edit.condition.value);">

		<br>
<?php 
	}
?>
	</td>
</tr>
<tr >
	<td colspan="2" style="border:0">
		<br>
		<center>
		<div id="editor"><?php echo $sigare->Record["texte_html"]; ?></div>
		</center>

		<input type="button" value="Enregistrer" onclick="enregistrerNotification();">
		<input type="button" value="Annuler" onclick="location.href = 'listeNotifications.php';">

	</td>
</tr>


</table>
<br><br>



</form>

<script>
	/* French initialisation for the jQuery UI date picker plugin. */
	/* Written by Keith Wood (kbwood@virginbroadband.com.au) and Stéphane Nahmani (sholby@sholby.net). */
	jQuery(function($){
		$.datepicker.regional['fr'] = {clearText: 'Effacer', clearStatus: '',
			closeText: 'Fermer', closeStatus: 'Fermer sans modifier',
			prevText: '<Préc', prevStatus: 'Voir le mois précédent',
			nextText: 'Suiv>', nextStatus: 'Voir le mois suivant',
			currentText: 'Courant', currentStatus: 'Voir le mois courant',
			monthNames: ['Janvier','Février','Mars','Avril','Mai','Juin',
			'Juillet','Août','Septembre','Octobre','Novembre','Décembre'],
			monthNamesShort: ['Jan','Fév','Mar','Avr','Mai','Jun',
			'Jul','Aoû','Sep','Oct','Nov','Déc'],
			monthStatus: 'Voir un autre mois', yearStatus: 'Voir un autre année',
			weekHeader: 'Sm', weekStatus: '',
			dayNames: ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'],
			dayNamesShort: ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam'],
			dayNamesMin: ['Di','Lu','Ma','Me','Je','Ve','Sa'],
			dayStatus: 'Utiliser DD comme premier jour de la semaine', dateStatus: 'Choisir le DD, MM d',
			dateFormat: 'dd/mm/yy', firstDay: 0, 
			initStatus: 'Choisir la date', isRTL: false};
		$.datepicker.setDefaults($.datepicker.regional['fr']);
	});

	$(function() {
		$( "#dateDebut" ).datepicker({ dateFormat: "yy-mm-dd" });
		$( "#dateFin" ).datepicker({ dateFormat: "yy-mm-dd" });
	});
</script>
</div>
<?
/*******************************************************************
		Fin de l'affichage de la page
********************************************************************/
//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);


?>