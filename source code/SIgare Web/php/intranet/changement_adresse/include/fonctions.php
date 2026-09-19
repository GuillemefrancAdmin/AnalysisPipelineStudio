<?
/********************************************************************************

	Fichier :	fonctions.php
	Description :	Fonction utiliser dans le changement d'adresse
	Date :		11 avril 2005
	Auteurs:	Martin Pilote
	Modifications :
	
	29-01-07  S.L.	Standardisation

	
********************************************************************************/
// Enleve les accents
function enleve_accents_adresse($string)
{
	$string = ereg_replace("(ä|à|â)", "a", $string);
	$string = ereg_replace("(ë|é|è|ê)", "e", $string);
	$string = ereg_replace("(ï|ì|î)", "i", $string);
	$string = ereg_replace("(ö|ò|ô)", "o", $string);
	$string = ereg_replace("(ü|ù|û)", "u", $string);
	$string = ereg_replace("(ç)", "c", $string);

	$string = ereg_replace("(Ä|À|Â)", "A", $string);
	$string = ereg_replace("(Ë|É|È|Ê)", "E", $string);
	$string = ereg_replace("(Ï|Ì|Î)", "I", $string);
	$string = ereg_replace("(Ö|Ò|Ô)", "O", $string);
	$string = ereg_replace("(Ü|Ù|Û)", "U", $string);
	$string = ereg_replace("(Ç)", "C", $string);

	return $string;
}

//Fonction qui vérifie si les champs sont des Entier
function ValideEntier($entier)
{
	if (!ctype_digit($entier))
		return false;
	else
		return true;
}

function ValideString($string)
{
	$string = enleve_accents_adresse($string);
	$string = ereg_replace(" ","",$string);
	$string = ereg_replace("'","",$string);
	$string = ereg_replace("-","",$string);
	
	if (!ctype_alpha($string) || strlen($string) < 2)
		return false;
	else
		return true;
}


function ValideAlphaNum($string)
{
	$string = enleve_accents_adresse($string);
	$string = ereg_replace("\.","",$string);
	$string = ereg_replace("'","",$string);
	$string = ereg_replace(",","",$string);
	$string = ereg_replace("-","",$string);
	$string = ereg_replace(" ","",$string);

	if (!ctype_alnum($string))
		return false;
	else
		return true;
}

//Fonction qui vérifie si les champs sont des dates valides
function ValideDate($jour , $mois , $an)
{
	if (!@checkdate($mois,$jour,$an))
		return false;
	else
		return true;
}

//Fonction qui vérifie si le courriel est valide
function ValideCourriel($courriel)
{
    $possibilite = '/^[a-z0-9!#$%&*+-=?^_`{|}~]+(\.[a-z0-9!#$%&*+-=?^_`{|}~]+)*';
    $possibilite.= '@([-a-z0-9]+\.)+([a-z]{2,3}';
    $possibilite.= '|info|arpa|aero|coop|name|museum|quebec)$/ix';
    return preg_match($possibilite, $courriel);
}

//Fonction qui valide le téléphone
function ValideTelephone($pays,$indicatif,$telephone)
{
	$type_tel = "";

	//001-Canada 050-USA 328-Mexique
	if (isset($_SESSION['c_pays']) and ($_SESSION['c_pays'] == "001" || $_SESSION['c_pays'] == "050" || $_SESSION['c_pays'] == "328"))
	{
		if(!empty($indicatif) && strlen($indicatif) != 3)
			return "tel_amer";
			
		if(!empty($telephone) && strlen($telephone) != 7)
			return "tel_amer";
	}
		
	return $type_tel;
}

//function qui valide le code postal
function ValideCodePostal($pays,$code_postal)
{
	$type_cp = "";

	if($pays == "001") //Canada
	{
		if(strlen($code_postal) != 6 ||
		   !ctype_alpha($code_postal[0].$code_postal[2].$code_postal[4]) ||
		   !ctype_digit($code_postal[1].$code_postal[3].$code_postal[5]))
			$type_cp = "cp_canada";
	}

	if($pays == "050") //USA
	{
		if(strlen($code_postal) != 5 || !ctype_digit($code_postal))
			$type_cp =  "cp_usa";
	}

	return $type_cp;
}


?>



<!-- Functions Javascript -->	
<script language="javascript">

	function popUp(url, hauteur, largeur)
    	{
    		var param = "height=" + hauteur + ",width=" + largeur + ",scrollbars=1,toolbar=0,left=300,top=300,screenX=0,screenY=100";
		var autorisationWindow = window.open(url,"autorisationWindow",param);
		autorisationWindow.focus();
	}
	
	//fonction qui permet d'afficher un message dans une boite volante - utiliser nd(); pour ne plus afficher 
	function toolTipBox(contenu)
	{
		if(contenu != "")
		{
			//CAPTION,titre,CAPTIONSIZE,2
			overlib(contenu,FGCOLOR,'#FFFFFF',BGCOLOR,'RED',TEXTSIZE,2,WIDTH,300);
		}
	}
	
	// Execution d'une page PHP en JavaScript
	var IFrameObj; // our IFrame object
	function appelle_serveur(nom_du_script,params,retourne) 
	{		
	  if (!document.createElement) {return true};
	  var IFrameDoc;
	 
	  var URL = nom_du_script + "?retour=" + retourne + "&" + params;
	    
	
	  if (!IFrameObj && document.createElement) 
	  {
			// create the IFrame and assign a reference to the
			// object to our global variable IFrameObj.
			// this will only happen the first time 
			// callToServer() is called
			try {
				var tempIFrame=document.createElement('iframe');
				tempIFrame.setAttribute('id','RSIFrame');
				tempIFrame.style.border='0px';
				tempIFrame.style.width='0px';
				tempIFrame.style.height='0px';
				tempIFrame.src='blank.html';
				IFrameObj = document.body.appendChild(tempIFrame);
				
				if (document.frames) {
					// this is for IE5 Mac, because it will only
					// allow access to the document object
					// of the IFrame if we access it through
					// the document.frames array
					IFrameObj = document.frames['RSIFrame'];
				}
			} catch(exception) {
				// This is for IE5 PC, which does not allow dynamic creation
				// and manipulation of an iframe object. Instead, we'll fake
				// it up by creating our own objects.
				iframeHTML='<iframe id="RSIFrame" src="blank.html" style="';
				iframeHTML+='border:0px;';
				iframeHTML+='width:0px;';
				iframeHTML+='height:0px;';
				iframeHTML+='"><\/iframe>';
				document.body.innerHTML+=iframeHTML;
				IFrameObj = new Object();
				IFrameObj.document = new Object();
				IFrameObj.document.location = new Object();
				IFrameObj.document.location.iframe = document.getElementById('RSIFrame');
				IFrameObj.document.location.replace = function(location) {
					this.iframe.src = location;
				}
			}
		}	
        /*
		if (navigator.userAgent.indexOf('Gecko') !=-1 && !IFrameObj.contentDocument) 
		{
			// we have to give NS6 a fraction of a second
			// to recognize the new IFrame		
			setTimeout('appelle_serveur("'+nom_du_script+'","'+params+'","'+retourne+'")',10);
	
			return false;
		}
        */
		
		if (IFrameObj.contentDocument) 
		{
			// For NS6
			IFrameDoc = IFrameObj.contentDocument; 
		} 
		else if (IFrameObj.contentWindow) 
		{
			// For IE5.5 and IE6
			IFrameDoc = IFrameObj.contentWindow.document;
		} 
		else if (IFrameObj.document) 
		{
			// For IE5
			IFrameDoc = IFrameObj.document;
		} else 
		{
			return true;
		}
		
		IFrameDoc.location.replace(URL);
		return false;
	}
	
</script>