<?php
/********************************************************************************
crée le : 21/04/2015
par : Mathieu Landry

Programme permettant de consulter les demandes d'admission à l'ELFCQ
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
$titrePage = "Consulter les demandes d'admissions de l'ELFCQ";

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
$tri    = "eaw.no_ident ASC";
$tri2   = "eaw.no_ident ASC";

// Récupération du no_session
if(isset($_POST["elf_no_session"]) && $_POST["elf_no_session"] != "")   $elf_no_session = $_POST["elf_no_session"];
if(isset($_POST["elf_programme"]) && $_POST["elf_programme"] != "")     $elf_programme = $_POST["elf_programme"];
if(isset($_POST["elf_cdperm"]) && $_POST["elf_cdperm"] != "")           $elf_cdperm = $_POST["elf_cdperm"];
if(isset($_POST["elf_nom"]) && $_POST["elf_nom"] != "")                 $elf_nom = $_POST["elf_nom"];
if(isset($_POST["elf_prenom"]) && $_POST["elf_prenom"] != "")           $elf_prenom = $_POST["elf_prenom"];

if(isset($_POST["tri"]) && $_POST["tri"] != "")                         $tri = $_POST["tri"];
if(isset($_POST["tri2"]) && $_POST["tri2"] != "")                       $tri2 = $_POST["tri2"];

// On recherche les demandes d'admissions en attente d'impressions
$sql = "SELECT * 
        FROM est_admis_web eaw 
        LEFT JOIN est_admis_elfcq_temp eaet 
        ON 
            eaw.no_ident = eaet.no_ident AND 
            eaw.no_session = eaet.no_session 
        WHERE 
            eaet.no_ident != '' AND 
            flag_imp = 'N' AND 
            eaw.no_session LIKE '". $elf_no_session ."%' AND
            eaw.no_ident LIKE '". strtoupper($elf_cdperm) ."%' AND
            eaet.code_prog_elfcq LIKE '". strtoupper($elf_programme) ."%' AND
            UPPER(eaw.nom_etud) LIKE '". strtoupper($elf_nom) ."%' AND
            UPPER(eaw.prenom_etud) LIKE '". strtoupper($elf_prenom) ."%' 
        ORDER BY
            ". $tri .";";

$sigare->executeSql($sql);

$tab = array();
while($sigare->recordSuivant()) {
    $tab[] = $sigare->Record;
}

// On recherche les demandes d'admissions en attente d'intégration
$sql = "SELECT * 
        FROM est_admis_web eaw 
        LEFT JOIN est_admis_elfcq_temp eaet 
        ON 
            eaw.no_ident = eaet.no_ident AND 
            eaw.no_session = eaet.no_session 
        WHERE 
            eaet.no_ident != '' AND 
            flag_imp = 'O' AND 
            eaw.no_session LIKE '". $elf_no_session ."%' AND
            eaw.no_ident LIKE '". strtoupper($elf_cdperm) ."%' AND
            eaet.code_prog_elfcq LIKE '". strtoupper($elf_programme) ."%' AND
            UPPER(eaw.nom_etud) LIKE '". strtoupper($elf_nom) ."%' AND
            UPPER(eaw.prenom_etud) LIKE '". strtoupper($elf_prenom) ."%' 
        ORDER BY 
            ". $tri2 .";";

$sigare->executeSql($sql);

$tab2 = array();
while($sigare->recordSuivant()) {
    $tab2[] = $sigare->Record;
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
<input type="hidden" name="tri2" value="<?php echo $tri2; ?>">

<h2>Demandes d'admission en attente d'impression</h2>
<table>
<?php
    // Entete
    if(!empty($tab))
    {
?>
    <tr>
        <td><a href="#" onclick="">No</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.no_ident');">No_ident</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.no_session');">No_Session</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.code_prog');">Code_prog</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.nom_etud');">Nom</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.prenom_etud');">Prénom</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.type_paie_adm');">Type_Paiement</a></td>
        <td><a href="#" onclick="tri('tri', 'eaw.date_dem_adm');">Date_Demande</a></td>
        <td><a href="#" onclick="tri('tri', 'eaet.code_prog_elfcq');">Programme</a></td>
    </tr>
<?php
    }
    else {
        echo "<tr><td>Aucune demande</td></tr>";
    }
?>
<?php
$ct=0;
    foreach($tab as $demande) {
        $ct++;
?>
    <tr>
        <td><?php echo $ct; ?></td>
        <td><?php echo $demande["no_ident"]; ?></td>
        <td><?php echo $demande["no_session"]; ?></td>
        <td><?php echo $demande["code_prog"]; ?></td>
        <td><?php echo $demande["nom_etud"]; ?></td>
        <td><?php echo $demande["prenom_etud"]; ?></td>
        <td><?php echo $demande["type_paie_adm"]; ?></td>
        <td><?php echo $demande["date_dem_adm"]; ?></td>
        <td><?php echo $demande["code_prog_elfcq"]; ?></td>
            
    </tr>
<?php
    }
?>
</table>

<br><br>

<h2>Demandes d'admission en attente d'intégration</h2>
<table>
<?php
    // Entete
    if(!empty($tab2))
    {
?>
    <tr>
        <td><a href="#" onclick="">No</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.no_ident');">No_ident</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.no_session');">No_Session</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.code_prog');">Code_prog</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.nom_etud');">Nom</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.prenom_etud');">Prénom</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.type_paie_adm');">Type_Paiement</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.date_dem_adm');">Date_Demande</a></td>
        <td><a href="#" onclick="tri('tri2', 'eaw.code_prog_elfcq');">Programme</a></td>
    </tr>
<?php
    }
    else {
        echo "<tr><td>Aucune demande</td></tr>";
    }
?>
<?php
$ct = 0;
    foreach($tab2 as $demande) {
        $ct++;
?>
    <tr>
        <td><?php echo $ct; ?></td>
        <td><?php echo $demande["no_ident"]; ?></td>
        <td><?php echo $demande["no_session"]; ?></td>
        <td><?php echo $demande["code_prog"]; ?></td>
        <td><?php echo $demande["nom_etud"]; ?></td>
        <td><?php echo $demande["prenom_etud"]; ?></td>
        <td><?php echo $demande["type_paie_adm"]; ?></td>
        <td><?php echo $demande["date_dem_adm"]; ?></td>
        <td><?php echo $demande["code_prog_elfcq"]; ?></td>
            
    </tr>
<?php
    }
?>
</table>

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
        if(tableau == 'tri2') {
            var tri2 = '<?php echo $tri2; ?>';
            if(tri2.indexOf(tri) >= 0) {
                if(tri2.indexOf('ASC') >= 0)
                    document.form.tri2.value = orderby +' DESC';
                else
                    document.form.tri2.value = orderby +' ASC';
            }
            else
                document.form.tri2.value = orderby +' ASC';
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