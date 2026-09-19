<?php
/********************************************************************************
crée le : 21/04/2015
par : Mathieu Landry
Modifications:
5 Mars 2025 - C2-154339 - Guillaume Bérubé - Retrait du lien vers la page ''Gestion des cours temporaires''

Recueil de tous les outils nécessaires à l'ELFCQ
*********************************************************************************/

// ******************************************************************
// *		Initialisation des paramètres initiaux de la page		*
// ******************************************************************

// Header à ajouter en début de page
ob_start();

// Inclure le fichier de configuration
include("../config/config.php");

//inclure les fichiers importants avant le header
include($request_var); 	//récupération des variables de session

//Sélection des bases de données
$besoinAxpchcMysql=false;
$besoinSigare=1;

//titre de la page
$titrePage = "Outils de gestion SIGARE pour l'ELFCQ";

//Page imprimable
$pageAImprimer=false;

// Inclure le header
include($header);
$fic_css = $fic_css_new;

//inclure les fichiers importants apres le header
include ($debut_page);

//inclure le menu
include($c_menu);

// Récupération du no_session
if(isset($_POST["elf_no_session"]) && $_POST["elf_no_session"] != "")   $elf_no_session = $_POST["elf_no_session"];
if(isset($_POST["elf_programme"]) && $_POST["elf_programme"] != "")     $elf_programme = $_POST["elf_programme"];
if(isset($_POST["elf_cdperm"]) && $_POST["elf_cdperm"] != "")           $elf_cdperm = $_POST["elf_cdperm"];
if(isset($_POST["elf_nom"]) && $_POST["elf_nom"] != "")                 $elf_nom = $_POST["elf_nom"];
if(isset($_POST["elf_prenom"]) && $_POST["elf_prenom"] != "")           $elf_prenom = $_POST["elf_prenom"];

// **********************************************
// *		Affichage de la page		*
// **********************************************
?>

<h1><?=$titrePage;?></h1>

<form name="outil_elf" action="" method="POST">
<fieldset>
<legend>Recherche</legend>	
<table>
    <tr>
        <td>No Session:</td>
        <td><input name="elf_no_session" type="text" value="<?php echo $elf_no_session; ?>"></td>
    </tr>
    <tr>
        <td>Programme ELFCQ</td>
        <td><input name="elf_programme" type="text" value="<?php echo $elf_programme; ?>"></td>
    </tr>
    <tr>
        <td>Code Permanent:</td>
        <td><input name="elf_cdperm" type="text" value="<?php echo $elf_cdperm; ?>"></td>
    </tr>
    <tr>
        <td>Nom Etudiant:</td>
        <td><input name="elf_nom" type="text" value="<?php echo $elf_nom; ?>"></td>
    </tr>
    <tr>
        <td>Prenom Etudiant:</td>
        <td><input name="elf_prenom" type="text" value="<?php echo $elf_prenom; ?>"></td>
    </tr>
</table>
</fieldset>

<fieldset>
<legend>Consultation SIGARE</legend>	
    <a href="#" onclick="document.outil_elf.action='consulter_demandes_admissions.php'; document.outil_elf.submit();">Consulter les demandes d'admissions</a><br><br>	
    <a href="#" onclick="document.outil_elf.action='consulter_admissions.php'; document.outil_elf.submit();">Consulter les admissions UQAC</a><br><br>	
    <a href="#" onclick="document.outil_elf.action='consulter_desistement.php'; document.outil_elf.submit();">Consulter les désistements UQAC</a><br><br>	
    <a href="#" onclick="document.outil_elf.action='consulter_inscriptions.php'; document.outil_elf.submit();">Consulter les inscriptions</a><br><br>	
    <a href="#" onclick="document.outil_elf.action='consulter_offre_cours.php'; document.outil_elf.submit();">Consulter l'offre de cours</a><br><br>
    <a href="#" onclick="document.outil_elf.action='consulter_etud_sans_nas.php'; document.outil_elf.submit();">Consulter les étudiants sans NAS</a><br><br>
</fieldset>

<fieldset>
<legend>Opération SIGARE</legend>	
    <a href="#" onclick="document.outil_elf.action='nips.html'; document.outil_elf.submit();">Importation des NIPS</a><br><br>	
    <a href="#" onclick="document.outil_elf.action='modif_est_admis_elfcq.html'; document.outil_elf.submit();">Modification de l'admission à l'ELFCQ</a><br><br>    
</fieldset>
</form>
<?php
// ******************************************************
// *		Fin de l'affichage de la page		*
// ******************************************************

//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);

//inclure les fichiers importants apres le footer
include($fin_page);
?>