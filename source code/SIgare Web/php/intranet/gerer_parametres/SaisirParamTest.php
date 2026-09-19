<?
// =====================================================================
// Programme      : SaisirParamTest.HTML
// Description    : Permet de sélectionner les dipplomé et de générer un fichier
// Auteur         : Martin Desmeules
// Date           : 2009-01-23
// Version        : 1.00
// =====================================================================

// ******************************************************************
// *		Initialisation des paramètres initiaux de la page		*
// ******************************************************************
//
// Inclure le fichier de configuration
include("../config/config.php");

//Inclure les fichiers importants avant le header
include($request_var); //récupération des variables de session


// Afin d'inclure le fichier de fonction utile pour les pages EVA

include($fonctions_sigare);


//Sélection des bases de données
$besoinSigare = 1;

//Sert pour la gestion des erreurs
$besoinSigareBiq = true;

//Titre et lien de la page
$titrePage = "Saisir les paramètres de tests";
?>

<?


// Pour trouver le matricule de l'utilisateur
$code_usager = StrToUpper($_SESSION["matricule"]);

// Inclure le header
include($header);
 
//Inclure les fichiers importants apres le header
include ($debut_page);

//Inclure le menu

include($c_menu);

$obj_datedujour = new datedujour();

if (isSet($_POST['txtdatedujour']))
{
	$obj_datedujour->modifierdatedujour(str_replace("/", "-", $_POST['txtdatedujour']));
}


$datedujour = $obj_datedujour->obtenirdatedujour() ;

$txtdatedujour = str_replace("-", "/", $datedujour);

// ***************************************************************************************************
// *	Traitement et requête PHP afin de trouver des informations nécessaire à l'affichage de la page  *
// ***************************************************************************************************

/***********************************************************************
* Classe datedujour
*
* Desc : Cette classe 
************************************************************************/

class datedujour
{

  
   public function obtenirdatedujour()
   		{
   		$datedujour = $_SESSION['datedujouressais'];
   		if (isset($datedujour))
		   	return trim($datedujour);
		else
			return trim(date("d-m-Y"));
    	}
      
 // Cette méthode permet d'inscrire la nouvelle date du jour
   public function modifierdatedujour($dateinscrire)
   		{
		//Conservation du tableau dans la session
		$_SESSION['datedujouressais'] = $dateinscrire;
   		}	
	
   // Cette méthode permet d'obtenir la date du jours selon le format dd-mm-yyyy 
}




/* ================================================= */
/* JAVASCRIPT * JAVASCRIPT * JAVASCRIPT * JAVASCRIPT */
/* ================================================= */
?>
<script type="text/javascript">
	//Sert à appeler le formulaire de validation du formulaire
	function valider_form(evenement)
	{
	     // Lancer le formulaire
	 
	     document.form1.submit();
	}
</script> 



<script language="javascript">
//variables image pour le calendrier
var ImageURL = '<?=$url_img;?>calendar.jpg';
var NextURL = '<?=$url_img;?>next.gif';
var PrevURL = '<?=$url_img;?>prev.gif';
</script>


<style>	

div {
	margin-left: 5px;
	}



</style>



<!--Fichier qui inclus le module de calendrier-->
<script type="text/javascript" src="<?=$calendrier;?>"></script>

<!-- ======================================================== -->
<!-- DÉBUT DU CODE DE L'ÉCRAN "LISTE DES QUESTIONS (passerelle_sigare_prodon) -->
<!-- ======================================================== -->
<div id="partie_droite">
	<h1>Saisir les paramètres d'essais </h1>
		

	<form name="form1" id="form1" action="SaisirParamTest.php" method="post">

	<!-- REGROUPEMENT PROGRAMME -->

	
     <div id="derniere_importation" class ='bleufondgris grospadding' >
     	Date du jour :
     	<script>DateInput('txtdatedujour', true, 'DD/MM/YYYY', "<?=$txtdatedujour;?>")</script>
	 </div>
     
     
  
     <!-- BOUTON AFFICHER -->
     <div class="enregistrer">
     	
     	<br><br>
     	<input type="button" value="Suivant" id="Sauvegarder"  name="cmdExporter" alt="Suivant" onClick="javascript:valider_form();" />
	</div>
<?
// ******************************************************
// *			Fin de l'affichage de la page			*
// ******************************************************

//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);

//inclure les fichiers importants apres le footer
include($fin_page);
