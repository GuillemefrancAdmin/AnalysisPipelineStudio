<?
/***********************************************************************************************************************
	
  Gestion des notifications
 
  $RCSfile: conditionAffichage.php,v $
  $Revision: 1.11 $
  $Date: 2010/03/01 21:14:18 $
 
  @author Mathieu Landry
  @copyright Service des technologie de l'information UQAC 2012
                                                                                                                                
  Description: Permet de gérer les conditions d'affichage des notifications
  
  Modifications:

************************************************************************************************************************/

// Inclure le fichier de configuration
include("../../config/config.php");

//Sélection des bases de données
$besoinSigare=1;

//titre et lien de la page
$titrePage="Gestions des conditions d'affichage";

// Inclure le header
$fic_css_section = $fic_css_new;
include($header);

//inclure les fichiers importants apres le header
include ($debut_page);

//inclure le menu
include($c_menu);
?>
<script src="jquery/js/jquery-1.7.2.js" type="text/javascript" charset="utf-8"></script>

<div style="text-align: center;">
<h1><?=$titrePage;?></h1>

<hr>
<br><br>

<?php
	if(!isset($_GET["condition_id"])) {
		$_GET["condition_id"] = 0;
	}

	$sql = "SELECT * FROM condition ORDER BY nom";
	$sigare->executeSql($sql);
	while($sigare->recordSuivant()) {
		$listeCondition[] = $sigare->Record;
		if($_GET["condition_id"] == $sigare->Record["condition_id"])
			$condition = $sigare->Record;
	}
?>
<form name="edit" method="post" action="">
<input type="hidden" name="action">
<script language="Javascript">
	// Enregistrer une condition
	function enregistrerCondition() {
		document.edit.action.value = 'EnregistrerCondition';

		var str = $("form").serialize();
		var jqXHR = $.ajax({
			type: "POST",
			data: str,
			url: "actionNotification.php",
			async: false,
			statusCode: {
				404: function() { alert('La page Ajax appellé n\'existe pas.'); }
			},
			success: function( data, textStatus, jq ) { },
			error: function ( jq, textStatus, errorThrown ) { alert('Erreur Ajax: '+ textStatus);}
		});

		// Si la connexion Ajax réussi
		jqXHR.success( function(msg) { 
			if(msg != "") {
				alert(msg);
			}
			else
				window.location.reload();
		});
	}
	// Supprimer une condition
	function supprimerCondition() {
		if(confirm('Désirez vous vraiment supprimer cette condition d\'affichage')) {
			document.edit.action.value = 'SupprimerCondition';

			var str = $("form").serialize();
			var jqXHR = $.ajax({
				type: "POST",
				data: str,
				url: "actionNotification.php",
				async: false,
				statusCode: {
					404: function() { alert('La page Ajax appellé n\'existe pas.'); }
				},
				success: function( data, textStatus, jq ) { },
				error: function ( jq, textStatus, errorThrown ) { alert('Erreur Ajax: '+ textStatus);}
			});

			// Si la connexion Ajax réussi
			jqXHR.success( function(msg) { 
				if(msg != "") {
					alert(msg);
				}
				else
					window.location.reload();
			})
		}
	}
</script>
	<select name="condition" onchange="location.href='conditionAffichage.php?condition_id='+this.value">
		<option value="">Nouvelle Condition</option>
	<?php
		foreach($listeCondition as $n=>$v) {
			echo "<option value=\"". $v["condition_id"] ."\" ". 
				($_GET["condition_id"] == $v["condition_id"] ? "SELECTED" : "") .">". $v["nom"] .
				"</option>";
		}
	?>
	</select>
	<br><br>

	<table>
	<tr valign="top">
		<td style="text-align: left;" nowrap>Titre de la condition:</td>
		<td style="text-align: right;">
			<input name="titreCondition" type="text" value="<?php echo $condition["nom"]; ?>" style="width:600px;">
		</td>
	</tr>
	<tr valign="top">
		<td style="text-align: left;" nowrap>SQL:</td>
		<td>
			<textarea name="sqlCondition" style="height: 100px; width: 600px;"><?php echo $condition["requete"]; ?></textarea>
		</td>
	</tr>
	<tr valign="top">
		<td style="text-align: left;" nowrap>Notes:</td>
		<td style="text-align: left;">
			Les variables $cdperm, $today et $sessionParam peuvent être utilisées dans la requête SQL.<br><br>
			<b>$cdperm</b> représente l'étudiant du dossier étudiant<br>
			<b>$today</b> représente la date du jour en format (AAMMJJ - 120131)<br>
			<b>$sessionParam</b> représente la session active<br>
            <b>$sessionOfficielle</b> représente la prochaine session officielle<br>
		</td>
	</tr>
	</table>
	<hr>
	<input type="button" value="Enregistrer" onclick="enregistrerCondition();">
	<input type="button" value="Annuler" onclick="location.href = 'listeNotifications.php';">
	<input type="button" value="Supprimer" onclick="supprimerCondition();">
	<hr>
	<br><br>
	</form>
</div>

<?php

/*******************************************************************
		Fin de l'affichage de la page
********************************************************************/
//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);


?>