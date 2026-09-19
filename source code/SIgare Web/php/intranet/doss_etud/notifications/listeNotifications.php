<?
/***********************************************************************************************************************
	
  Gestion des notifications
 
  @author Mathieu Landry
  @copyright Service des technologie de l'information UQAC 2012
                                                                                                                                
  Description: Gestion des notifications du dossier étudiant
  
  Modifications:

************************************************************************************************************************/

ob_start();

// Inclure le fichier de configuration
include("../../config/config.php");

//Sélection des bases de données
$besoinSigare=1;

//titre et lien de la page
$titrePage="Liste des notifications du portail étudiant";

// Inclure le header
$fic_css_section = $fic_css_new;
include($header);

//inclure les fichiers importants apres le header
include ($debut_page);

//inclure le menu
include($c_menu);
?>
<?php

// On vérifie les ACLs
recupAcl('notification');

if(verifAcl('notification')) {
?>

<?php 
// Inclusion de Jquery et Blockui 
?>
<script src="jquery/js/jquery-1.7.2.js" type="text/javascript" charset="utf-8"></script>
<script src="blockui/js/blockui.js" type="text/javascript" charset="utf-8"></script>

<div id="blockui-div" style="text-align: left; padding: .5em .5em .55em; display:none">
	<div style="clear: both; margin-top: 1em;">
	  <div style="padding: .5em .5em .55em; position: relative; vertical-align: middle; display: inline-block;"><img src="100wait.gif"></div>
	  <div style="font-size: 12px; font-weight: bold; vertical-align: middle; position: relative; text-align: justify; display: inline-block; width: 350px;">Veuillez patienter pendant le traitement de la requête.</div>
	</div>
</div>


<div style="text-align: center;">
	<h1><?=$titrePage;?></h1>
	<hr>
	<br><br>
</div>
	
<?php
// Recherche de tous les notifications trier par nom
$sql = "SELECT * FROM notification ORDER BY nom ASC";
$sigare->executeSql($sql);
?>
<form name="edit" target="_blank" method="post" >
<input type="hidden" name="edContent">
<input type="hidden" name="action">
<input type="hidden" name="notification_id">
<input type="hidden" name="nom">

<input type="button" value="Ajouter une notification" onclick="location.href = 'notification.php';">
<table>
<tr style="font-weight: bold; background-color: #cccccc">
	<td>Identifiant</td>
	<td>Début Affichage</td>
	<td>Fin Affichage</td>
	<td>Option</td>
	<td>Titre</td>
</tr>
<?
while($sigare->recordSuivant()) {
?>
<tr>
	<td><a href="notification.php?notification_id=<? echo $sigare->Record["notification_id"]; ?>"><? echo addslashes($sigare->Record["nom"]); ?></a></td>

<?php if((substr($sigare->Record["datedebut"], 0, 10) == "9999-12-31" || substr($sigare->Record["datedebut"], 0, 10) <= date("Y-m-d")) && substr($sigare->Record["datefin"], 0, 10) >= date("Y-m-d"))
{?>

	<td><font style='color: green;'><?php echo (substr($sigare->Record["datedebut"], 0, 10) != '9999-12-31' ? substr($sigare->Record["datedebut"], 0, 10) : "0000-01-01"); ?></font></td>
	<td><font style='color: green;'><?php echo substr($sigare->Record["datefin"], 0, 10); ?></font></td>
<?php } else { ?>
	<td><font style='color: red;'><?php echo (substr($sigare->Record["datedebut"], 0, 10) != '9999-12-31' ? substr($sigare->Record["datedebut"], 0, 10) : "0000-01-01"); ?></font></td>
	<td><font style='color: red;'><?php echo substr($sigare->Record["datefin"], 0, 10); ?></font></td>
<?php } ?>	
	<td><a href="#" onclick="supprimerNotification('<? echo $sigare->Record["notification_id"]; ?>','<? echo addslashes($sigare->Record["nom"]); ?>')">Supprimer</a></td>
	<td style="text-align:left;" nowrap><?php echo $sigare->Record["titre"]; ?>&nbsp;</td>
</tr>
<?
}
?>
</table>

<script language="Javascript">
	// Fonction pour supprimer une notification
	function supprimerNotification(id, nom) {
		if(confirm('Désirez vous vraiment supprimer la notification '+ nom)) {
			document.edit.action.value = 'supprimerNotification';
			document.edit.notification_id.value = id;
			document.edit.nom.value = nom;

			// Fonction qui genere un modal pour blocker les actions usager
			$.blockUI({ message: $('#blockui-div'),
					css: { 
							width: '500px',
							border: 'none', 
							padding: '15px', 
							backgroundColor: '#FFF', 
							'-webkit-border-radius': '10px', 
							'-moz-border-radius': '10px', 
							color: '#000' 
						}
				}); 
				
			// Sérialization et form Ajax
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
					window.location.reload();
			});
				
		}
	}
	

</script>
<?php } else { ?>
<div style="text-align: center;">
	<h1>Vous ne possédez pas les droits. Veuillez communiquer avec le bureau du registraire pour plus d'informations.</h1>
	<hr>
	<br><br>
</div>
<?php } ?>

<?
/*******************************************************************
		Fin de l'affichage de la page
********************************************************************/
//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);

ob_end_flush();

?>