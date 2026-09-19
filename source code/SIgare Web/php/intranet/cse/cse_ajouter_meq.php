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


//On récupère le trimestre courant
if($_SESSION['trimestre'] == ""){
	$sql_trimestre = "select session_officielle from parametres_divers";
	$sigare->executeSql($sql_trimestre);
	if($sigare->recordSuivant())
		$_SESSION['trimestre'] = $sigare->Record['session_officielle'];
}

foreach($_POST as $variable => $value)
	$_SESSION[$variable] = stripslashes(trim($value));

switch($_SESSION['sender'])
{
	case "Rechercher":
		rechercher_meq();
		break;	
	case 'Ajouter_correspondance':
		$sql_verif_presence_corr = "select * from prog_uqac_sae_cse where code_prog = '".$_SESSION['rech_code_prog']."' and code_prog_meq = '".$_SESSION['code_prog_meq']."' and trimestre = '".$_SESSION['trimestre']."'";
		$sigare->executeSql($sql_verif_presence_corr);
		if(!$sigare->recordSuivant()){
			if($_SESSION['rech_code_prog'] != ""){
				$sql_insert_coresspondance = "insert into prog_uqac_sae_cse(code_prog,code_prog_meq,trimestre) values('".$_SESSION['rech_code_prog']."','".$_SESSION['code_prog_meq']."','".$_SESSION['trimestre']."')";
				$sigare->executeSql($sql_insert_coresspondance);
			}
		}
		rechercher_meq();
		break;
    case 'Supprimer':
        $sql = "DELETE FROM prog_uqac_sae_cse WHERE code_prog = '". $_REQUEST["code_prog"] ."' AND code_prog_meq = '". $_REQUEST["code_prog_meq2"] ."' AND trimestre = '". $_REQUEST["trimestre_prog"] ."';";
        $sigare->executeSql($sql);
        rechercher_meq();
        break;

}
function rechercher_meq(){
	global $sigare;
	$sql_correspondance = "select DISTINCT pusc.code_prog, p.nom_prog, pusc.code_prog_meq, psc.desc_prog_meq, pusc.trimestre from prog_uqac_sae_cse pusc, programme_sae_cse psc, programme p where pusc.code_prog = '".$_SESSION['rech_code_prog']."' and p.code_prog = pusc.code_prog and pusc.code_prog_meq = psc.code_prog_meq order by pusc.trimestre DESC, pusc.code_prog_meq";
	$sigare->executeSql($sql_correspondance);
	
	$_SESSION['tab_ancienne_correspondance'] = "<table border=1>";
	$_SESSION['tab_ancienne_correspondance'] .= "<th>Code programme MEQ </th><th>Nom programme MEQ</th><th>Trimestre</th><th></th>";
	while($sigare->recordSuivant()){
		$_SESSION['code_prog'] = $sigare->Record['code_prog'];
		$_SESSION['nom_prog'] = $sigare->Record['nom_prog'];
		$_SESSION['tab_ancienne_correspondance'] .= "<tr>";
		$_SESSION['tab_ancienne_correspondance'] .= "<td>".$sigare->Record['code_prog_meq']."</td>";
		$_SESSION['tab_ancienne_correspondance'] .= "<td>".$sigare->Record['desc_prog_meq']."</td>";
		$_SESSION['tab_ancienne_correspondance'] .= "<td>".$sigare->Record['trimestre']."</td>";
        $_SESSION['tab_ancienne_correspondance'] .= "<td><a href=\"#\" onclick=\"if(confirm('Désirez vous vraiment supprimer cette correspondance ?')) { document.form1.code_prog.value='". $sigare->Record['code_prog'] ."'; document.form1.code_prog_meq2.value='". $sigare->Record['code_prog_meq'] ."'; document.form1.trimestre_prog.value='". $sigare->Record['trimestre'] ."'; document.form1.sender.value='Supprimer'; document.form1.submit(); }\">Supprimer</a></td>";
		$_SESSION['tab_ancienne_correspondance'] .= "</tr>";	
	}
	$_SESSION['tab_ancienne_correspondance'] .= "</table>";
}

/*********************************************************************
			Affichage de la page
**********************************************************************/
?>
<SCRIPT LANGUAGE="JavaScript">
	function form_submit(parametre){
		document.form1.sender.value = parametre;
		document.form1.submit();
	}
</SCRIPT>

<script>
	//variables image pour le calendrier
	var ImageURL = '<?=$url_img;?>calendar.jpg';
	var NextURL  = '<?=$url_img;?>next.gif';
	var PrevURL  = '<?=$url_img;?>prev.gif';
</script>

<form name="form1" action="cse_ajouter_meq.php" method="POST" ENCTYPE="multipart/form-data">
	<input type="hidden" name="sender" id= "sender" value= "">
	<input type="hidden" name="code_prog" id="code_prog" value= "">
    <input type="hidden" name="code_prog_meq2" id="code_prog_meq2" value= "">
    <input type="hidden" name="trimestre_prog" id="trimestre_prog" value= "">
    
	<h2> Ajouter une nouvelle correspondance du MEQ à partir du trimestre courant</h2>
	<h3>1. <label for='rech_code_prog'>Entrez le code de programme de l'UQAC:</label>
	<input id='rech_code_prog' name='rech_code_prog' value="<?=$_SESSION['rech_code_prog'];?>"/>
	<input type="button" value="Rechercher" onClick="form_submit('Rechercher');"></h3>
	<?php
	if($_SESSION['tab_ancienne_correspondance'] != ""){
		?>
		<h3>Programme : <?=$_SESSION['code_prog']." - ".$_SESSION['nom_prog'];?></h3>
		<?php
		echo $_SESSION['tab_ancienne_correspondance'];
	}
	
	
	?>
	<h3>2. <label for='code_prog_meq'>Sélectionner la nouvelle correspondance pour le trimestre </label><input id='trimestre' name='trimestre' value="<?=$_SESSION['trimestre'];?>" maxlength=5 style="width:40px;"/><label> : </label></h3>
	<?php
	$sql_prog_meq = "select distinct code_prog_meq, desc_prog_meq from programme_sae_cse order by code_prog_meq";
	$sigare->executeSql($sql_prog_meq);
	?>
	<select id="code_prog_meq" name="code_prog_meq" style="width:400px;">
		<?php
		while($sigare->recordSuivant())
		{
		?>
		<option value="<?=$sigare->Record['code_prog_meq'];?>"><?=$sigare->Record['code_prog_meq']."-".$sigare->Record['desc_prog_meq'] ;?></option>
		<?php
		}
	?>
	</select>
	<A HREF="<?php echo "cse_gerer_meq.php?page=1" ?>"><?php echo "Ajouter";?></A>
	<h3>3. <input type="button" value="Enregistrer la nouvelle correspondance" onClick="form_submit('Ajouter_correspondance');"></h3></h3>
		
	<A HREF="<?php echo "cse_contact.html" ?>"><font size="3"><?php echo "<< Retour au menu"; ?></font></A></FONT>
</form>

<?php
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