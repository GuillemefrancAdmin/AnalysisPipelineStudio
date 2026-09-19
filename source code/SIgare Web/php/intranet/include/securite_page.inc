
<?
/***********************************************************************************************************************

  Système : Sigare


  @Date: 2008/04/07 11:01:26
  @author Martin Desmeules
  @copyright Service de l'informatique UQAC 2008



  Description: Ce include de gérer la sécurité sur une page
                  1- Elle permet de d'indiquer si un champ est modifiable
                  2- Elle permet de spécifier les codes HTML à mettre lors de l'affichage du champ

  Pour implémenter ces fonctionnalités dans une page il faut ajouter les fonctions suivantes dans le HTML


   voir un exemple d'utilisation dans la page gererparametressession.html
  * Modifications:



************************************************************************************************************************/



/***********************************************************************
*
* LireCodeSecuriteChamp
* Desc : Permet d'aller Lire les codes de sécurité d'un champ
* 		 Si il ne trouve pas de sécurité particulières pour ce champ
* 		 Il va chercher la valeure par défaut de la page
*
* adressepage : C'est l'adresse de la page sur lequel on fait la sécurisation
* nomChamp : Le nom du champ
* co_idn_usager : Sur laquelle la sécurité s'applique
************************************************************************/
function LireCodeSecuriteChamp($adressepage,$nomchamp,$co_idn_usager)
{
	global $sigare;
	static $code_defaut;
	static $champs_page;


	//En premier on place les champs de la page et un code identifiant de l'usager
	// dans un array afin de ne pas aller dans la banque inutilement pour des raisons de performance
	// Ce array va être bon seulement pour un cycle de transaction
	if (isset($champs_page)==False)
		{
		$sql ="select code_secur_champ, id_champ
				from secur_champs
				where co_idn_usager = '$co_idn_usager' and
				adresse_page = '$adressepage' ";
		$sigare->executeSql($sql);
		while($sigare->recordSuivant())
			{
			$champs_page[$sigare->Record["id_champ"]] = $sigare->Record["code_secur_champ"];

			}

		//J'ajoute une valeure bidon dans le array pour être certain qu'il contient une valeur
		//ça évite de refaire la requête s'il n'y avait aucun champ en exception

		$champs_page['bidon']= 'champ';
		}



	//Ensuite on vérifie si on retrouve le champ dans le array


	if (isset($champs_page[$nomchamp]))
		{

		return $champs_page[$nomchamp];
		}
	else
		{
		//On vérifie si on est déjà aller chercher le code par défaut de la page
		if (isset($code_defaut))
			{
			return $code_defaut;
			}
		else
			{
			$sql ="select code_secur_defaut
		     	from secur_page
				where co_idn_usager = '$co_idn_usager' and
				adresse_page = '$adressepage'" ;
			$sigare->executeSql($sql);
			if($sigare->recordSuivant())
				{
				$code_defaut = $sigare->Record["code_secur_defaut"];
				return $code_defaut;
				}
			else
				die("<br><br> <b>Votre profil de sécurité n'est pas défini pour cette application (Adresse Page-Code identifiant usager) : " . $adressepage ."-" . $co_idn_usager.
													"<br><br> Veuillez contacter l'administrateur du système! </b>");
			}
		}

}


/***********************************************************************
*
* VerifChampModifiable
* Desc : Ajoute les messages d'erreur dans la liste des message d'erreurs
*
* adressepage : C'est l'adresse de la page sur lequel on fait la sécurisation
* nomChamp : Le nom du champ
* co_idn_usager : Sur laquelle la sécurité s'applique
*
************************************************************************/
function VerifChampModifiable($adressepage,$nomchamp,$co_idn_usager)
{
	if (LireCodeSecuriteChamp($adressepage,$nomchamp,$co_idn_usager)=='M')
		return true;
	else
		return false;
}

/***********************************************************************
*
* SecuriseChampDateInput
* Desc : Ajoute les messages d'erreur dans la liste des message d'erreurs
*
* adressepage : C'est l'adresse de la page sur lequel on fait la sécurisation
* nomChamp : Le nom du champ
* co_idn_usager : Sur laquelle la sécurité s'applique
*
************************************************************************/
function SecuriseChampsDateInput($adressepage,$nomchamp,$co_idn_usager)
{
	if (LireCodeSecuriteChamp($adressepage,$nomchamp,$co_idn_usager)=='M')
		return "false";
	else
		return "true";
}



/***********************************************************************
* SecuriseChamp
*
* adressepage : C'est l'adresse de la page sur lequel on fait la sécurisation
* nomChamp : Le nom du champ
* co_idn_usager : Sur laquelle la sécurité s'applique
************************************************************************/
function SecuriseChamp($adressepage,$nomchamp,$co_idn_usager)
{

	switch(LireCodeSecuriteChamp($adressepage,$nomchamp,$co_idn_usager))
		{
		case 'L':
			return "disabled";
			break;
		case 'I' :
			return "style='display:none'";
			break;
		case 'M' :
			return "";
			break;
		default:
			;
		} // switch

}



?>