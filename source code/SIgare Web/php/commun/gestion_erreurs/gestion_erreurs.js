
//url des images
var url_img = "https://" + window.location.hostname + "/commun/gestion_erreurs/";  

//récupérer la position de la souris
var posx = 0;
var posy = 0;
document.onmousemove = GetMouseXY;

//Classes pour la gestion des erreurs
function GestionErreur(id)
{
	//id de l'element en erreur
	this.id = id;
	
	//id du div qui sert de popup d'erreur
	this.errid = 'error_' + id;
	
	//element en erreur
	this.element = document.getElementById(this.id);
	
	//parent de l'element en erreur
	this.parent = this.element.parentNode;
	
	//popup d'erreur
	this.errdiv = null;
	
	//message d'erreur
	this.errmsg = "";
	
	//ajouter un erreur
	this.AddError = function() 
	{	
		//encadrer l'élément
		if(this.element.className.search("error_input") == -1)
			this.element.className += " error_input";
	}
	
	//Retirer un erreur
	this.RemoveError = function() 
	{
		//enlever l'encadrer de l'élément
		this.element.className = this.element.className.replace(" error_input","");
		
		//enlever le popup
		if(this.errdiv != null)
			this.RemoveErrorPopup();
	}
	
	//ajouter le popup d'erreur
	this.AddErrorPopup = function(msg)
	{
		//ajouter l'encadré sur l'élément
		this.AddError();
		
		//verifier si popup existe
		if(this.errdiv != null)
		{
			//Modifier message
			this.AddErrorMessage(msg);
			return;
		}
		
		//ajouter popup d'erreur
		this.errdiv = document.createElement('div');
		this.errdiv.id = this.errid;
		this.errdiv.className = "error_popup error_popup_hide";
		
		insertAfter(this.parent,this.errdiv,this.element);
		
		//Ajouter les événements
		this.AddErrorEvent();
		
		//Ajouter message
		this.AddErrorMessage(msg);
	}
	
	//enlever le popup d'erreur
	this.RemoveErrorPopup = function()
	{	
		//verifier si popup existe
		if(this.errdiv == null)return;
		
		//enlever les événement
		this.RemoveErrorEvent();
		
		//enlever popup
		this.parent.removeChild(this.errdiv);
		this.errdiv = null;
	}
	
	//ajouter le message d'erreur dans le popup
	this.AddErrorMessage = function(errmsg)
	{
		//verifier si popup existe
		if(this.errdiv == null)return;
		
		//retirer l'ancien message
		if(this.errdiv.hasChildNodes())
			this.errdiv.removeChild(this.errdiv.firstChild)
		
		//ajout msg d'erreur
		this.errmsg = errmsg;
		
		var msg = null;
		
		if(errmsg.nodeType != undefined)
			msg = this.errmsg;
		else
			msg = document.createTextNode(this.errmsg);
		
		this.errdiv.appendChild(msg);
	}
	
	//Ajout d'Événements qui seront lancer par l'élément en erreur
	this.AddErrorEvent = function()
	{	
		//div d'erreur
		var errdiv = this.errdiv;
		
		//mouseover
		this.element.onmouseover = function(){ShowErrorPopup(errdiv);}
		//mouseout			 
		this.element.onmouseout = function(){HideErrorPopup(errdiv);}
		//mousemove
		this.element.onmousemove = function(){MoveErrorPopup(errdiv);}		
	}
	
	//Retirer les événements sur les l'élément en erreur
	this.RemoveErrorEvent = function()
	{
		//mouseover
		this.element.onmouseover = null;
		//mouseout			 
		this.element.onmouseout = null;
		//mousemove
		this.element.onmousemove = null;
	}
}

function GestionAlert(type)
{	
	//vérifier le type
	if(type != "success" && type != "error")return;
	
	//verifier si existe
	if(document.getElementById("alert"))
	{
		//enlever l'ancien overdiv
		var overdiv = document.getElementById("alert_over");
		RemoveAlert(overdiv);
		
		//enlever l'ancien alert
		var alertdiv = document.getElementById("alert");
		RemoveAlert(alertdiv);
	}	
	
	//Mettre un div par dessus la page pour empecher l'usager de faire des operations
	var overdiv = document.createElement('div');
	this.overdiv  = overdiv;
	this.overdiv.id = "alert_over";
	AddAlert(overdiv);
	
	//type d'alerte
	this.type = type;
		
	//creer div alert
	var alertdiv = document.createElement('div');
	this.alertdiv = alertdiv;
	this.alertdiv.id = "alert";
	
	//ajouter l'alerte au body
	AddAlert(alertdiv);
	
	//creer la boite d'alerte
	this.contenu = document.createElement('div');
	this.contenu.id = "alert_contenu";
	if(this.type == "success")
		this.contenu.className = "success";
	else
		this.contenu.className = "error";
	this.alertdiv.appendChild(this.contenu);
	
	//paragraphe
	this.p = document.createElement("p");
	this.contenu.appendChild(this.p);
	
	//ajouter l'image
	this.img = document.createElement('img');
	if(this.type == "success")
		this.img.src = url_img + "success.png";
	else
		this.img.src = url_img + "error.png";
	this.p.appendChild(this.img);
	
	//liste de messages
	this.messages = document.createElement("ul");
	this.p.appendChild(this.messages);
	
	//ajout du bouton de fermeture
	this.btn = document.createElement('input');
	this.btn.type = "button";
	this.btn.value = "Fermer";
	this.btn.onclick = function(){RemoveAlert(alertdiv);RemoveAlert(overdiv);}
	this.contenu.appendChild(this.btn);
	
	//Ajouter des messages dans la liste
	this.AddMessage = function(msg)
	{
		//quand il y a plus d'un message on ajoute des puces
		if(this.messages.hasChildNodes())
			this.messages.className = "puce";
			
		var message = document.createElement("li");
		message.innerHTML = msg;
		this.messages.appendChild(message);
	}
}

//inserer un element apres un autre deja existant
function insertAfter(parent, node, referenceNode) 
{
	parent.insertBefore(node, referenceNode.nextSibling);
}

//afficher un popup d'erreur
function ShowErrorPopup(errdiv)
{	
	errdiv.className += "error_popup error_popup_show";
}

//cacher un popup d'erreur
function HideErrorPopup(errdiv)
{
	errdiv.className = "error_popup error_popup_hide";
}	

//deplacer un popup d'erreur
function MoveErrorPopup(errdiv)
{
	if(posy > 0 && posx > 0)
	{
		errdiv.style.top = posy + "px";
		errdiv.style.left = posx + "px";
	}
}

//permet d'ajouter l'alerte dans le body
function AddAlert(alertdiv)
{
	var body = document.getElementsByTagName("body");
	body[0].insertBefore(alertdiv,body[0].firstChild);//mettre au debut de la page
}

//permet de retirer l'alert du body
function RemoveAlert(alertdiv)
{	
	var body = document.getElementsByTagName("body");
	body[0].removeChild(alertdiv);
}

//recuperer la position de la souris
function GetMouseXY(e) 
{	
	if (!e) var e = window.event;
	if (e.pageX || e.pageY) 	
	{
		posx = e.pageX;
		posy = e.pageY;
	}
	else if (e.clientX || e.clientY) 	
	{
		posx = e.clientX + document.body.scrollLeft
			+ document.documentElement.scrollLeft;
		posy = e.clientY + document.body.scrollTop
			+ document.documentElement.scrollTop;
	}
}