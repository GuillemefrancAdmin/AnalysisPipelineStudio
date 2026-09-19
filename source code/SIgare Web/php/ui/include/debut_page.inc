<?
//Ne pas revalider la cache
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");             // Date du passé
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // toujours modifié
header("Cache-Control: no-cache, must-revalidate");           // HTTP/1.1
header("Pragma: no-cache");                                   // HTTP/1.0
session_cache_limiter("private, must-revalidate");

//ouverture de session
session_start();

//Protection pour la DEV intranet/extranet
//Note : Deconnexion pour éviter le mélange des variables session
if($is_dev)
{
        if(isset($_SESSION["dev_env_type"]) && $_SESSION["dev_env_type"] != $env_type)
        {
                $_SESSION = array();
                session_destroy();
                header("Location: $url_app");
                exit;
        }

        $_SESSION["dev_env_type"] = $env_type;
}

//vérification du matricule
if (!isset($_SESSION["matricule"])){
	include($ferme_base);
	$url=$erreur_login;
	header("Location: $url");
	exit;
};

//ouverture des base de données
if (!ereg("param_actv_ens_regroup_prg.html",$_SERVER['SCRIPT_NAME']) 
	and !ereg("param_disponibilite.html",$_SERVER['SCRIPT_NAME']) 
	and !ereg("gerer_centres_etudes.html",$_SERVER['SCRIPT_NAME']))
	include($ouvre_base);

//pour l'encodage du url du courriel
include($encode);

//vérifier si le cours est une supervision la premiere fois
if($_REQUEST["type_cours"] == "supervise" && !$superviseR)$superviseR = true;

//Variable pour le fichier d'erreur
$xyc = $_SESSION["matricule"];
$_SESSION["xyc"] = $xyc;

if (isset($_SESSION["excel"]))
{
	exec("rm " . $_SESSION["excel"]);
	unset($_SESSION["excel"]);
}

if (substr(strtolower($_SESSION["matricule"]),0,2) == 'g0') $prioritaire=true;

if (!$prioritaire){
	$sql = "SELECT code_sta_ens FROM employe  WHERE no_emp = '$xyc'";
	$sigare->executeSql($sql);
	while ($sigare->recordSuivant()) {
		$codeStaEns = $sigare->Record["code_sta_ens"];
	}
};

if (!preg_match('/[gG]031[gGsSrRaAzZdDfF].*/', $_SESSION["matricule"])) {
	
/**  on va chercher le no. de département ***/

	$sql5 = "select no_dept=uadm from tmvusager where code_usager = '" . strtolower($_SESSION["matricule"]) . "'";
	$sigare->executeSql($sql5);
	while ($sigare->recordSuivant()) {
		$noDept = $sigare->Record["no_dept"];
	};		
};

//**********************fonctions JavaScript ****************************************
?>
	
<script language="JavaScript">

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


var fenetre1;

function checkDecimals(fieldName, fieldValue) 
{
	decallowed = 3;
     
	if (isNaN(fieldValue) || fieldValue == "") {
		toto=1;
		return 3;
	} else {
     
		if (fieldValue.indexOf('.') == -1) {
               	 	fieldValue += ".";
           	};
     
		dectext = fieldValue.substring(fieldValue.indexOf('.')+1, fieldValue.length);
     
		if (dectext.length > decallowed)
		{
			return 2;
		};
     
	};
 return true;
};

var fenetreAtt = null;
var fenetreAtt_closed = false;

function fenetreAttente() {
   x = 170;
   y = 45;
   
   if (screen) {
   	y = (screen.availHeight - 200)/2;
   	x = (screen.availWidth - 200)/2;
   }
   param = 'scrollbars=no,toolbar=no,resizable=no,menubar=no,status=no,width=200,height=200,screenX='+x+',screenY='+y+',top='+y+',left='+x;
   fenetreAtt = window.open('<?=$attend;?>','Attente',param);
   if (fenetreAtt_closed) {
        fenetreAtt_closed = false;
    }
};

function fermeFenetre() {
 if (fenetreAtt != null) {
        if (!fenetreAtt_closed) {
            fenetreAtt_closed = true;
            fenetreAtt.close();
        }
    }
}
var fenetre_deb
function Commentaire(lien) 
{
	if  (fenetre_deb && !fenetre_deb.closed)
		fenetre_deb.close();
	fenetre_deb = window.open( lien ,'Commentaires',',menubar=yes,resizable=yes,scrollbars=yes,width=550,height=400')
	if (fenetre_deb != null)
		fenetre_deb.focus();
	return true;
}

function demande_trimestre(url,question) {

	if (session=prompt(question)) 
	{
		if (!isNaN(session) && session > 19992 && session < 20992 
			&& session.substring(4,5) == '2') 
		{
			 document.Form99.sessionEte.value=session;
			 document.Form99.action=url;
		 	document.Form99.submit();
	 	} else {
	 		alert ("trimestre d'été invalide");
	 	}
	}

}

function fenetreDoc(fichier) 
{
	var hauteur = 650;
	var largeur = 950;
	
	var param = "height=" + hauteur + ",width=" + largeur + ",statusbar=0,menubar=0,resizable=1,scrollbar=1,scrollbars=1,toolbar=1,left=300,top=300,screenX=0,screenY=100";
	
	var win3 = window.open(fichier,'win3',param);
}

//affichage les documents
function AfficherDocument(nom_doc,dl1,md) 
{ 	
	if(md == undefined)md = 0;
 	fenetreDoc('<?=$url_de;?>telechargement.html?nom_doc=' + nom_doc + "&dl=" + dl1+'&offline=1&mode='+md);
}

</script>