<?php
/********************************************************************************
crée le : 21/04/2015
par : Mathieu Landry

Modifications:

	5 Mars 2025 - C2-154339 - Guillaume Bérubé - Modification du code module 9.8
				  (devient 7.5)

Programme permettant de consulter l'offre de cours du VRER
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
$titrePage = "Consulter l'offre de cours de l'ELFCQ";

//Page imprimable
$pageAImprimer=false;

// Inclure le header
$fic_css_section = $fic_css_new;
include($header);

//inclure les fichiers importants apres le header
include ($debut_page);

//inclure le menu
include($c_menu);

// Récupération de l'ordre de tri
$tri    = "sigle_cours ASC";

// Récupération du no_session
if(isset($_POST["elf_no_session"]) && $_POST["elf_no_session"] != "")   $elf_no_session = $_POST["elf_no_session"];
if(isset($_POST["elf_programme"]) && $_POST["elf_programme"] != "")     $elf_programme = $_POST["elf_programme"];
if(isset($_POST["elf_cdperm"]) && $_POST["elf_cdperm"] != "")           $elf_cdperm = $_POST["elf_cdperm"];
if(isset($_POST["elf_nom"]) && $_POST["elf_nom"] != "")                 $elf_nom = $_POST["elf_nom"];
if(isset($_POST["elf_prenom"]) && $_POST["elf_prenom"] != "")           $elf_prenom = $_POST["elf_prenom"];

if(isset($_POST["tri"]) && $_POST["tri"] != "")                         $tri = $_POST["tri"];

// On recherche les admissions intégrées
$sql = "SELECT no_session, sigle_cours, grp_cours
        FROM offre_crs_gr
        WHERE 
            code_module = '7.5' AND
            no_session LIKE '". $elf_no_session ."%' AND
            ind_no_s != 'N'
        ORDER BY 
            ". $tri .";";

$sigare->executeSql($sql);

$tab = array();
while($sigare->recordSuivant()) {
    $tab[] = $sigare->Record;
}

// **************************************
// *		Affichage de la page		*
// **************************************
?>

<h1><?=$titrePage;?></h1>

<form name="form" action="<?php echo $_SERVER["PHP_SELF"]; ?>" method="POST">
    
<input type="hidden" name="elf_no_session" value="<?php echo $elf_no_session; ?>">
<input type="hidden" name="elf_programme" value="<?php echo $elf_programme; ?>">
<input type="hidden" name="elf_cdperm" value="<?php echo $elf_cdperm; ?>">
<input type="hidden" name="elf_nom" value="<?php echo $elf_nom; ?>">
<input type="hidden" name="elf_prenom" value="<?php echo $elf_prenom; ?>">

<input type="hidden" name="tri" value="<?php echo $tri; ?>">

<h2>Offre de cours</h2>
<table>
<?php
    // Entete
    if(!empty($tab))
    {
?>
    <tr>
        <td><a href="#" onclick="tri('tri', 'no_session');">No Session</a></td>
        <td><a href="#" onclick="tri('tri', 'sigle_cours');">Sigle Cours</a></td>
        <td><a href="#" onclick="tri('tri', 'grp_cours');">Groupe Cours</a></td>
    </tr>
<?php
    }
    else {
        echo "<tr><td>Aucune offre de cours</td></tr>";
    }
?>
<?php
    foreach($tab as $demande) {
?>
        <tr>
            <td><?php echo $demande["no_session"]; ?></td>
            <td><?php echo $demande["sigle_cours"]; ?></td>
            <td><?php echo $demande["grp_cours"]; ?></td>
        </tr>
<?php
    }
?>
</table>

<br><br>

<input type="button" onclick="document.form.action='outil_sigare_elfcq.php'; document.form.submit();" value="Retour">&nbsp;&nbsp;&nbsp;

<script type="text/javascript">
    function tri(tableau, orderby) {
        if(tableau == 'tri') {
            var tri = '<?php echo $tri; ?>';
            if(tri.indexOf(tri) >= 0) {
                if(tri.indexOf('ASC') >= 0)
                    document.form.tri.value = orderby +' DESC';
                else
                    document.form.tri.value = orderby +' ASC';
            }
            else
                document.form.tri.value = orderby +' ASC';
        }
        
        document.form.submit();
    }    
</script>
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