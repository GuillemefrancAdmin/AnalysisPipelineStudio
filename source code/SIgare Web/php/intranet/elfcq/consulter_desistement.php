<?php
/********************************************************************************
crée le : 21/04/2015
par : Mathieu Landry

Programme permettant de consulter les désistement à l'ELFCQ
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
$titrePage = "Consulter les désistement de l'ELFCQ";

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
$tri   = "ea.cdperm ASC";

// Récupération du no_session
if(isset($_POST["elf_no_session"]) && $_POST["elf_no_session"] != "")   $elf_no_session = $_POST["elf_no_session"];
if(isset($_POST["elf_programme"]) && $_POST["elf_programme"] != "")     $elf_programme = $_POST["elf_programme"];
if(isset($_POST["elf_cdperm"]) && $_POST["elf_cdperm"] != "")           $elf_cdperm = $_POST["elf_cdperm"];
if(isset($_POST["elf_nom"]) && $_POST["elf_nom"] != "")                 $elf_nom = $_POST["elf_nom"];
if(isset($_POST["elf_prenom"]) && $_POST["elf_prenom"] != "")           $elf_prenom = $_POST["elf_prenom"];

if(isset($_POST["tri"]) && $_POST["tri"] != "")                         $tri = $_POST["tri"];

// On recherche les admissions intégrées
$sql = "SELECT *
        FROM est_admis ea 
        LEFT JOIN est_admis_elfcq eae ON 
            ea.cdperm = eae.cdperm AND 
            ea.no_session = eae.no_session 
        LEFT JOIN etudiant e ON 
            ea.cdperm = e.cdperm
        WHERE 
            eae.cdperm != '' AND 
            ea.no_session LIKE '". $elf_no_session ."%' AND
            ea.ind_etat_prog NOT IN ('I', 'O', 'N') AND
            ea.cdperm LIKE '". strtoupper($elf_cdperm) ."%' AND
            eae.code_prog_elfcq LIKE '". strtoupper($elf_programme) ."%' AND
            UPPER(e.nom_etud) LIKE '". strtoupper($elf_nom) ."%' AND
            UPPER(e.prenom_etud) LIKE '". strtoupper($elf_prenom) ."%' 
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

<h2>Admission intégrées par le registraire</h2>
<table>
<?php
    // Entete
    if(!empty($tab))
    {
?>
    <tr>
        <td><a href="#" onclick="">No</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.cdperm');">Cdperm</a></td>
        <td><a href="#" onclick="tri('tri', 'e.nom_etud');">Nom</a></td>
        <td><a href="#" onclick="tri('tri', 'e.prenom_etud');">Prénom</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.no_session');">No_Session</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.code_prog');">Code_prog</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.code_dcs');">Code Décision</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.type_paie_adm');">Type_Paiement</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.date_entree');">Date Admission</a></td>
        <td><a href="#" onclick="tri('tri', 'eae.code_prog_elfcq');">Programme</a></td>
        <td><a href="#" onclick="tri('tri', 'ea.code_dcs');">Décision</a></td>
        <td><a href="#" onclick="tri('tri', 'eae.residence');">Résidence</a></td>
        <td><a href="#" onclick="tri('tri', 'eae.canadien');">Canadien</a></td>
        <td><a href="#" onclick="tri('tri', 'eae.boursier');">Boursier</a></td>
        <td><a href="#" onclick="tri('tri', 'e.code_categ_etud');">Catégorie</a></td>
    </tr>
<?php
    }
    else {
        echo "<tr><td>Aucun désistement</td></tr>";
    }
?>
<?php
$ct=0;
    foreach($tab as $demande) {
        $ct++;
?>
    <tr>
        <td><?php echo $ct; ?></td>
        <td><a href="modif_est_admis_elfcq.html?cdperm=<?php echo $demande["cdperm"]; ?>&no_session=<?php echo $demande["no_session"]; ?>&prog_elfcq=<?php echo $demande["code_prog_elfcq"]; ?>&action=affiche"><?php echo $demande["cdperm"]; ?></a></td>
        <td><?php echo $demande["nom_etud"]; ?></td>
        <td><?php echo $demande["prenom_etud"]; ?></td>
        <td><?php echo $demande["no_session"]; ?></td>
        <td><?php echo $demande["code_prog"]; ?></td>
        <td><?php echo $demande["code_dcs"]; ?></td>
        <td><?php echo $demande["type_paie_adm"]; ?></td>
        <td><?php echo $demande["date_entree"]; ?></td>
        <td><?php echo $demande["code_prog_elfcq"]; ?></td>
        <td><?php echo $demande["code_dcs"]; ?></td>
        <td><?php echo $demande["residence"]; ?></td>
        <td><?php echo $demande["canadien"]; ?></td>
        <td><?php echo $demande["boursier"]; ?></td>
        <td><?php echo $demande["code_categ_etud"]; ?></td>
            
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