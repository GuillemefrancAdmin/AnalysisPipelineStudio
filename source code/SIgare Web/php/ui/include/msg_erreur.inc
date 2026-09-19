<?
// *************************************************************************************
// *				Fichier à inclure pour les messages d'erreurs					   *
// *************************************************************************************
?>
<BR>
<table border=1 align="center" width=75% bordercolordark="black">
<tr>
	<td align="center" valign="bottom">
		<H5>
		<?
			switch($erreur)
	    	{
    			case 1: echo "Ce cours n'est pas un cours valide.";
					break;
		    	case 2: echo "Aucun étudiant.";
        	    			break;
		    	case 3: echo "Vous ne pouvez accéder à cette option car le cours est une supervision.";
			    		break;
			case 4: echo "Votre transaction a été enregistrée.";
					break;
			case 5: echo "Aucune donnée n'a été modifiée.";
					break;
			case 6: echo "Vous ne pouvez pas modifier les intervalles de cotes puisque vous n'êtes pas le responsable officiel du cours.";
					break;
			case 7: echo "Cet écran n'est plus disponible depuis que vous avez enregistré vos résultats officiellement.";
					break;
			case 8: echo "Vous ne pouvez pas modifier les notes finales puisque vous n'êtes pas le responsable officiel du cours.";
					break;
			case 9: echo "Les résultats pour ce cours ont déjà été enregistrés officiellement.<br><br>Veuillez utiliser le formulaire de modification de résultat et le faire parvenir au Bureau du registraire.";
					break;
			case 10: echo "Aucun cours disponible.";
					break;
			case 11: echo "Le code permanent est inexistant.";
					break;
			case 12: echo "Les codes permanents correspondent.";
					break;
			case 13: echo "Le courriel a été envoyé.";
					break;
			case 14: echo "Le fichier a été créé.";
					break;
			case 15: echo "Il n'y a pas de fichier sur le serveur FTP du MEQ.";
					break;
			case 16: echo "Vous avez échoué à vos 3 essais.";
					break;
			case 17: echo "Le fichier n'a pas été transféré sur le serveur FTP du MEQ.";
					break;
			case 18: echo "La mise à jour est terminée.";
					break;
			case 19: echo "Le code d'accès est invalide.";
					break;	
			case 20: echo "La connection aux base de données à échouée.";
					break;	
			case 21: echo "Veuillez être plus précis dans votre requête.";
					break;	
			case 22: echo "Le fichier des changements d'adresses-tél. n'est pas sur le serveur vxchb2.";
					break;
			case 23: echo "Il n'y a aucun document dans ce cours.";
					break;
			case 24: echo "Téléchargement des documents ...";
					break;
					
			default: echo $erreur;			
		    }
		?>
		</H5>
     </td>
</tr>
</table>	