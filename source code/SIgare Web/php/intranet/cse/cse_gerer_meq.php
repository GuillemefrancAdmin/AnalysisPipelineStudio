<?
// Header � ajouter en d�but de page
ob_start();

// Inclure le fichier de configuration
include("../config/config.php");

//S�lection des bases de donn�es
$besoinAxpchcMysql = false;
$besoinSigare = 1;

//titre et lien de la page
$titrePage = "Script";

//Page imprimable
$pageAImprimer = false;

// Inclure le header
include($header);

//inclure les fichiers importants apres le header
if ($_REQUEST["type"] == "auto")
	include($ouvre_base);
else
	include($debut_page);

//inclure le menu
include($c_menu);

$page_retour = $_GET['page'];

$_SESSION['erreur_ajout'] = false;

//On r�cup�re le trimestre courant
$sql_trimestre = "select session_officielle from parametres_divers";
$sigare->executeSql($sql_trimestre);
if ($sigare->recordSuivant())
	$_SESSION['trimestre_courant'] = $sigare->Record['session_officielle'];

foreach ($_POST as $variable => $value)
	$_SESSION[$variable] = stripslashes(trim($value));


switch ($_SESSION['sender']) {
	case 'Sauvegarder':
		for ($y = 0; $y <= $_SESSION['total_prog']; $y++) {
			if ($_SESSION['tab_code_meq'][$y]['desc_prog_meq'] != $_SESSION['gere_desc_prog_meq_' . $y]) {
				$sql_save_modif = "update programme_sae_cse set desc_prog_meq = '" . str_replace("'", "''", $_SESSION['gere_desc_prog_meq_' . $y]) . "' where code_prog_meq = '" . $_SESSION['tab_code_meq'][$y]['code_prog_meq'] . "'";
				$sigare->executeSql($sql_save_modif);
				$_SESSION['save_success'][$y] = 1;
			}
		}
		break;
	case "Supprimer":
		$sql_verif_delete = "select * from prog_uqac_sae_cse where code_prog_meq = '" . $_SESSION['code_prog_sup'] . "'";
		$sigare->executeSql($sql_verif_delete);
		if ($sigare->recordSuivant())
			$_SESSION['delete_success'] = 0;
		else {
			$sql_delete = "delete from programme_sae_cse where code_prog_meq = '" . $_SESSION['code_prog_sup'] . "'";
			$sigare->executeSql($sql_delete);
			$_SESSION['delete_success'] = 1;
		}
		break;
	case 'Ajouter':
		if ($_SESSION['ajout_code_prog_meq'] != "" && $_SESSION['ajout_desc_prog_meq'] != "") {
			$sql_insert = "insert into programme_sae_cse(code_prog_meq,desc_prog_meq) values('" . $_SESSION['ajout_code_prog_meq'] . "','" . str_replace("'", "''", $_SESSION['ajout_desc_prog_meq']) . "')";
			$sigare->executeSql($sql_insert);
		} else {
			$_SESSION['erreur_ajout'] = true;
		}
		break;
	default:

		break;

}


/*********************************************************************
			Affichage de la page
**********************************************************************/
?>
<SCRIPT LANGUAGE="JavaScript">
	function form_submit(parametre, code_prog) {
		document.form1.sender.value = parametre;
		document.form1.code_prog_sup.value = code_prog;
		document.form1.submit();
	}

</SCRIPT>

<script>
	//variables image pour le calendrier
	var ImageURL = '<?= $url_img; ?>calendar.jpg';
	var NextURL = '<?= $url_img; ?>next.gif';
	var PrevURL = '<?= $url_img; ?>prev.gif';
</script>

<form name="form1" action="cse_gerer_meq.php" method="POST" ENCTYPE="multipart/form-data">
	<input type="hidden" name="sender" id="sender" value="">
	<input type="hidden" name="code_prog_sup" id="code_prog_sup" value="">

	<h2> G�rer les programmes du MEQ</h2>
	<?
	$sql_prog_meq = "select distinct code_prog_meq, desc_prog_meq from programme_sae_cse order by code_prog_meq";
	$sigare->executeSql($sql_prog_meq);
	$x = 0;
	?>
	<table>
		<tr>
			<th>Code prog MEQ</th>
			<th>Descritpion</th>
			<th></th>
			<th></th>
		</tr>
		<?php
		while ($sigare->recordSuivant()) {
			$_SESSION['tab_code_meq'][$x]['code_prog_meq'] = $sigare->Record['code_prog_meq'];
			$_SESSION['tab_code_meq'][$x]['desc_prog_meq'] = $sigare->Record['desc_prog_meq'];
			?>
			<tr>
				<td style="width:50px;">
					<input style="width:50px;" id="gere_code_prog_meq_<?php echo $x; ?>"
						name="gere_code_prog_meq_<?php echo $x; ?>" value="<?= $sigare->Record['code_prog_meq'] ?>" readonly />
				</td>
				<td style="width:350px;">
					<input style="width:350px;" id="gere_desc_prog_meq_<?php echo $x; ?>"
						name="gere_desc_prog_meq_<?php echo $x; ?>" value="<?= $sigare->Record['desc_prog_meq'] ?>" />
				</td>
				<td>
					<a href="javascript:form_submit('Supprimer','<?php echo $sigare->Record['code_prog_meq']; ?>');"><img
							border=0 src="<?php echo $url_app; ?>images/supprimer.jpeg"></a>
				</td>
				<td>
					<?
					if ($_SESSION['save_success'][$x] == 1) {
						?>
						<label style="color:green">Programme enregistr� avec succ�s</label>
						<?
					}
					if ($_SESSION['delete_success'] == 0 && $sigare->Record['code_prog_meq'] == $_SESSION['code_prog_sup']) {
						?>
						<label style="color:red">Impossible de supprimer, il existe une concordance pour ce programme</label>
						<?
					}
					?>
				</td>
			</tr>
			<?php
			$x++;
		}
		if ($_SESSION['sender'] == "Ajouter_MEQ" || ($_SESSION['sender'] == "Ajouter" && $_SESSION['erreur_ajout'] == true)) {
			?>
			<tr>
				<td style="width:50px;">
					<input style="width:50px;" id="ajout_code_prog_meq" name="ajout_code_prog_meq"
						value="<?= $_SESSION['ajout_code_prog_meq'] ?>" maxlength=5 />
				</td>
				<td style="width:350px;">
					<input style="width:350px;" id="ajout_desc_prog_meq" name="ajout_desc_prog_meq"
						value="<?= $_SESSION['ajout_desc_prog_meq'] ?>" />
				</td>
				<td>
					<a href="javascript:form_submit('Ajouter','');"><img border=0
							src="<?php echo $url_app; ?>images/save.jpg"></a>
				</td>
				<td>
					<?
					if ($_SESSION['erreur_ajout'] == true) {
						?>
						<label style="color:red">Le code et la description sont obligatoires</label>
						<?
					}
					?>
				</td>
			</tr>

			<?
		}
		$_SESSION['total_prog'] = $x;
		unset($_SESSION['save_success']);
		unset($_SESSION['delete_success']);
		unset($_SESSION['ajout_code_prog_meq']);
		unset($_SESSION['ajout_desc_prog_meq']);
		?>
	</table>
	<input type="button" value="Ajouter un programme" onClick="form_submit('Ajouter_MEQ','');"></h3>
	<input type="button" value="Sauvegarder les modifications" onClick="form_submit('Sauvegarder','');"></h3>
	<br /><br />
	<?
	if ($page_retour == "1") {
		?>
		<A HREF="<? echo "cse_ajouter_meq.php" ?>">
			<font size="3"><? echo "<< Retour au menu"; ?></font>
		</A></FONT>
		<?
	} else {
		?>
		<A HREF="<? echo "cse_contact.html" ?>">
			<font size="3"><? echo "<< Retour au menu"; ?></font>
		</A></FONT>
		<?
	}
	?>
</form>

<?
unset($_SESSION['case_submit']);
/************************************************************************************
	Fin de la page
*************************************************************************************/

//fermer les bases de donn�es
include($ferme_base);

// Pied de page
include($footer);

//inclure les fichiers importants apres le footer
include($fin_page);

// Impression de l'output
ob_end_flush();


?>