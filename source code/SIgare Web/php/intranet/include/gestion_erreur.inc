
<?
/***********************************************************************************************************************

  Système : Sigare


  @Date: 2008/07/19 17:01:26
  @author Martin Desmeules
  @copyright Service de l'informatique UQAC 2008



  Description: Ce include permet de faire l'affichage des erreurs qu'une interface peut générer
                  1- Elle permet l'affichage en haut de la page d'une section en jaune
                  * contenant le message
                  2- Elle met le champ en jaune

  Pour implémenter ces fonctionnalités dans une page il faut ajouter les fonctions suivantes dans le HTML
  *
  dans le haut de la page
  * <?
	// Ce Bloc sert à afficher les erreurs dans le haut de la page
	AfficherErreur();
	?>

	*
	*
* En bas du formulaire ou de la page
	* <?
	//Ce bloc sert à afficher les erreurs
	AfficheChampsErreur();
	?>


   voir un exemple d'utilisation dans la page gererparametressession.html
  * Modifications:



************************************************************************************************************************/


// Variables nécessaire pour la gestion des erreurs
$sMsgErreur = "";
$sChampsErreur = "";
$bPageValide = True;


/***********************************************************************
* AjouterMessageErreur
*
* Desc : Ajoute les messages d'erreur dans la liste des message d'erreurs
* sNomChamp : Correspond à l'ID du champ impliqué dans l'erreur
* sChaine : C'est le message d'erreur
* Tableau : Indique si le champ que l'on veut voit est contenu dans un tableau
*           a ce moment c'est le tableau qui est mis en jaune
************************************************************************/
function AjouterMessageErreur($sNomChamp, $sChaine, $Tableau = False)
{
	global $sMsgErreur;
	global $bPageValide;
	global $sChampsErreur;


	$bPageValide = False;
	//Voici une passe pour donner le focus sur un champ date
	if (strpos($sNomChamp,'_Table' ))
		{
	 	$sNomChampFocus = substr($sNomChamp, 0, strpos($sNomChamp,'_Table')). '_Day_ID';
	 	}
	else
		$sNomChampFocus = $sNomChamp;



	if (empty($sMsgErreur)==True)
	{
		$sMsgErreur = "<li><a class =\"paspire\" href=\"#\" onclick=\"document.getElementById('". $sNomChampFocus . "').focus();\">". $sChaine . "</a><br>";;
	}
	else
	{
		$sMsgErreur = $sMsgErreur . "<li><a class=\"paspire\" href=\"#\" onclick=\"document.getElementById('". $sNomChampFocus . "').focus();\">". $sChaine . "</a><br>";
	}
	if ($Tableau == true)
	 	{
		$sChampsErreur .= " <script language=\"javascript\">
		          document.getElementById('" . $sNomChamp .  "').bgColor='yellow' ;
		           </script>";
		}
	else
		{
		if (empty($sNomChamp)==False)
    		{
			$sChampsErreur .= " <script language=\"javascript\">
		          document.forms[1]." .$sNomChamp . ".style.backgroundColor='yellow';
		           </script>";

			}
		}

}


/***********************************************************************
* AfiicheErreur
*
* Desc : Affichage des messages d'erreur dans le haut de la page erreurs
************************************************************************/
function AfficherErreur()
{
	global $sMsgErreur;
	global $bPageValide;
	if ($bPageValide == False)
	{

		//affichage des messages d'erreur s'il y en a
		$erreur = true;

	 	?>
	 	<script type="text/javascript">

	</script>

		<table cellpadding="3" cellspacing="0" width="100%">
			<tr>
				<td colspan="2">

					<table border="0" bgcolor="#FFFFAE" width="100%"	>
						<tr>
							<td width = 50px">
							<img src="../images/ErreurBulle.gif">
							</td>
						</tr>
						<tr>
							<td >

							</td>
							<td>

							 <font color="#000000" size="2" ><?= $sMsgErreur?></font>
							</td>
							<td>

							</td>
						</tr>
					</table>
				</td>
			</tr>
		</Table>
		<?

		$_SESSION["Attst_Erreur"]="False";
	}

}


/***********************************************************************
* AfiicheChampsErreur
*
* Desc : Met en jaune les champs en erreurs
************************************************************************/
function AfficheChampsErreur()
{
	global $sChampsErreur;

 	echo $sChampsErreur;


}





?>