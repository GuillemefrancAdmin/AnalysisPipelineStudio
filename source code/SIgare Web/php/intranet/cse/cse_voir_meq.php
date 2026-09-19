<?php
// Header à ajouter en début de page
ob_start();

// Inclure le fichier de configuration
include("../config/config.php");

//Sélection des bases de données
$besoinAxpchcMysql=false;
$besoinSigare = 1;

//titre et lien de la page
$titrePage="Script";

//Page imprimable
$pageAImprimer=false;

// Inclure le header
include($header);

//inclure les fichiers importants apres le header
if($_REQUEST["type"] == "auto")
	include ($ouvre_base);	
else
	include ($debut_page);

//inclure le menu
include($c_menu);

foreach($_POST as $variable => $value)
	$_SESSION[$variable] = stripslashes(trim($value));



/*********************************************************************
			Affichage de la page
**********************************************************************/
?>
<SCRIPT LANGUAGE="JavaScript">
	function form_submit(parametre){
		document.form1.sender.value = parametre;
		document.form1.submit();
	}
	
	function btn_creer_fichier(){
		form_submit("Executer");
	}
</SCRIPT>

<script>
	//variables image pour le calendrier
	var ImageURL = '<?=$url_img;?>calendar.jpg';
	var NextURL  = '<?=$url_img;?>next.gif';
	var PrevURL  = '<?=$url_img;?>prev.gif';
</script>

<form name="form1" action="correspondance_meq.php" method="POST" ENCTYPE="multipart/form-data">
	
	<h2> Visualiser toutes les correspondances avec le MEQ</h2>
	
	<A HREF="<?php echo "cse_contact.html" ?>"><font size="3"><?php echo "<< Retour au menu"; ?></font></A></FONT><br/><br/>
	<?php
	$sql_visuel_prog_meq = " select distinct pusc.code_prog,p.nom_prog, pusc.code_prog_meq, psc.desc_prog_meq, pusc.trimestre from prog_uqac_sae_cse pusc, programme_sae_cse psc, programme p where p.code_prog = pusc.code_prog and pusc.code_prog_meq = psc.code_prog_meq order by pusc.code_prog,pusc.code_prog_meq, pusc.trimestre DESC";
	$sigare->executeSql($sql_visuel_prog_meq);
	?>
	<table border=1>
		<legend>Correspondance avec code de programme du MEQ</legend>
		<th>Code programme</th><th>Nom de programme</th><th>Code prog MEQ</th><th>Nom programme MEQ</th><th>Trimestre</th>
		<?php
		while($sigare->recordSuivant())
		{
			?>
			<tr>
				<td><?php echo $sigare->Record['code_prog'];?></td>
				<td><?php echo $sigare->Record['nom_prog'];?></td>
				<td><?php echo $sigare->Record['code_prog_meq'];?></td>
				<td><?php echo $sigare->Record['desc_prog_meq'];?></td>
				<td><?php echo $sigare->Record['trimestre'];?></td>
			</tr>			
			<?php
		}
	?>
	</table><br/>
	<A HREF="<?php echo "cse_contact.html" ?>"><font size="3"><?php echo "<< Retour au menu"; ?></font></A></FONT>
</form>

<?php
unset($_SESSION['case_submit']);
/************************************************************************************
	Fin de la page
*************************************************************************************/

//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);

//inclure les fichiers importants apres le footer
include($fin_page);

// Impression de l'output
ob_end_flush();


?>