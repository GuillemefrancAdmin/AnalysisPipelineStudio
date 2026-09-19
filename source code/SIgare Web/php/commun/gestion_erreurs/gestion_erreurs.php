<?

$ge_file_url = $url_app ."gestion_erreurs/";

//Class qui permet de gérer les erreurs
class GestionErreur {

//Attributs *********************************************************************************************************************

	//array qui contient les messages chargés
	var $arr_loaded_msg;

	//array qui contient les ids
	var $arr_id_errors;
	
	//array qui contient le type d'erreur
	var $arr_type_errors;
	
	//array qui contient les erreur signalés
	var $arr_signal_errors;

	//array qui contient le type de l'alerte à afficher
	var $str_alert_type;

	//indicateur de buffer
	var $bool_buffer;

	//array qui contient les erreurs (buffer)
	var $arr_buffer_errors;

	//array qui contient les messages d'alert (buffer)
	var $arr_buffer_alert_msg;

//Public ************************************************************************************************************************

	//Constructeur
	//$msg_file (string): nom du fichier de messages à charger
	function GestionErreur($msg_file = "")
	{
		//initialisation des attributs
		$this->arr_loaded_msg = array();
		$this->arr_id_errors = array();
		$this->arr_type_errors = array();
		$this->arr_signal_errors = array();
		$this->bool_buffer = false;
		$this->arr_buffer_errors = array();
		$this->arr_buffer_alert_msg = array();
		
		//charger un fichier de messages
		if($msg_file != "")
			$this->LoadMessageFile($msg_file);
	}
	
	//Démarrer le buffer
	function StartBuffer()
	{
		$this->bool_buffer = true;
	}
	
	//Arreter le buffer
	function StopBuffer()
	{
		$this->bool_buffer = false;
	}
	
	
	//configurer un erreur sur un élément
	//$id (string): id de l'element HTML
	function SetError($id)
	{	
		$nb_id = count($this->arr_id_errors);
		$this->arr_id_errors[$nb_id] = $id;
	}
	
	//ajouter un erreur
	//$id (string): id de l'element HTML
	//$msg (string): message d'erreur a mettre dans un popup
	function AddError($id,$msg = "")
	{
		//recuperer la listes des arguments
		$arg_list = func_get_args();
		
		//Verifier si l'element peut recevoir une erreur
		if(in_array($id,$this->arr_id_errors))
		{	
			//pas de message
			if($msg == "")
			{	
				//Vérifier si l'erreur est signalé
				if(in_array($id,$this->arr_signal_errors))
					$this->RemoveError($id);
				
				$erreur = "erreur_".$id.".AddError();\n";
				
				//type d'erreur
				$this->arr_type_errors[$id] = "";
			}
			else
			{	
				//recuperer msg préchargé
				$msg = $this->GetLoadedMessage($msg);
			
				//ajouter des valeurs au message
				$msg = $this->ReplaceVarsMessage(2,$arg_list,$msg);
			
				//Vérifier si l'erreur est signalé et son type
				if(in_array($id,$this->arr_signal_errors) && $this->arr_type_errors[$id] == "popup")
					$erreur = "erreur_".$id.".AddErrorMessage(\"".$msg."\");\n";
				else
					$erreur = "erreur_".$id.".AddErrorPopup(\"".$msg."\");\n";
				
				//type d'erreur
				$this->arr_type_errors[$id] = "popup";
			}
			
			$this->DispatchError($erreur);
			
			//signalés l'erreur
			if(!in_array($id,$this->arr_signal_errors))
			{
				$nb_error = count($this->arr_signal_errors);
				$this->arr_signal_errors[$nb_error] = $id;
			}
		}
	}
	
	//enlever un erreur
	//$id (string): id de l'element HTML
	function RemoveError($id)
	{
		//Vérifier si l'erreur est signalé
		if(in_array($id,$this->arr_signal_errors))
		{
			//enlever erreur
			$erreur = "erreur_".$id.".RemoveError();\n";
			$this->DispatchError($erreur);
			
			//enlever le type
			unset($this->arr_type_errors[$id]);
			
			//enlever le signalement d'erreur
			$key = array_search($id, $this->arr_signal_errors);
			unset($this->arr_signal_errors[$key]);
			$this->arr_signal_errors = array_merge($this->arr_signal_errors);
		}
	}
	
	//Retourne s'il y a des erreurs signalés
	//$id (string): id de l'element HTML
	function Erreur($id = "")
	{
		$erreur = false;
		
		//Vérifier si l'élément est en erreur
		if($id != "")
		{
			if(in_array($id,$this->arr_signal_errors))
				$erreur = true;
		}
		else //Vérifier s'il y a des éléments en erreur
		{
			if(count($this->arr_signal_errors) > 0)
				$erreur = true;
		}
		
		return $erreur;
	}
	
	//afficher une alerte de success
	//$msg (string): message à ajouter dans l'alerte
	function AlertSuccess($msg)
	{
		//recuperer la listes des arguments
		$arg_list = func_get_args();
		
		if($this->bool_buffer)
			$this->str_alert_type = "success";
		else
			echo "var newalert = new GestionAlert(\"success\");\n";
		
		$this->AddAlertMessage($msg,$arg_list);
	}
	
	//afficher une alerte d'erreur
	//$msg (string): message à ajouter dans l'alerte
	function AlertError($msg)
	{	
		//recuperer la listes des arguments
		$arg_list = func_get_args();
		
		if($this->bool_buffer)
			$this->str_alert_type = "error";
		else
			echo "var newalert = new GestionAlert(\"error\");\n";
			
		$this->AddAlertMessage($msg,$arg_list);
	}
	
	//Charger un fichier de messages
	//$msg_file (string): nom du fichier de messages à charger
	function LoadMessageFile($msg_file)
	{
		if(file_exists($msg_file))
		{
			$handle = fopen($msg_file, "r");
			
			if ($handle) 
			{
			    while (!feof($handle)) 
			    {
			        $buffer = trim(fgets($handle, 4096));
			        if($buffer != "" || substr($buffer,0,3) != "MSG")
			        {
			        	list($id,$msg) = split('#',$buffer);
			      		$this->LoadMessage($id,$msg);
			      	}
			    }
			    fclose($handle);
			}
		}
	}
	
	//Charger un message
	//$id (string): id du message (MSG_XXX)
	//$msg (string): message à ajouter dans la liste
	function LoadMessage($id,$msg)
	{
		$this->arr_loaded_msg[$id] = $msg;
	}
	
	//Afficher les erreurs
	function ShowError()
	{
		//afficher les headers
		$this->GetHTMLHeaders();
		
		//ouvrir balise javascript
		echo "<script type=\"text/javascript\">\n";
		
		//Associer les erreurs aux IDs
		$this->AssocErrorsToIDs();
		
		//Afficher les erreurs du buffer
		$this->ShowBufferErrors();
		
		//Afficher les alertes du buffer
		$this->ShowBufferAlert();
		
		//fermer balise javascript
		echo "</script>\n";
	}
	
//Private ***********************************************************************************************************************
	
	//Ajouter les headers pour la gestion d'erreurs
	function GetHTMLHeaders()
	{
		global $ge_file_url;
		
		echo "<link href=\"".$ge_file_url."gestion_erreurs.css\" rel=\"stylesheet\" type=\"text/css\" />\n"; 
		echo "<script type=\"text/javascript\" src=\"".$ge_file_url."gestion_erreurs.js\"></script>\n";
	}
	
	//Associer les erreurs aux ids
	function AssocErrorsToIDs()
	{		
		$nb_id = count($this->arr_id_errors);
		for($x = 0; $x < $nb_id; $x++)
		{
			$id = $this->arr_id_errors[$x];
			echo "var erreur_".$id." = new GestionErreur(\"".$id."\");\n";
		}		
	}
	
	//Afficher les erreurs du buffer
	function ShowBufferErrors()
	{		
		$nb_error = count($this->arr_buffer_errors);
		for($x = 0; $x < $nb_error; $x++)
		{
			echo $this->arr_buffer_errors[$x];
		}		
	}
	
	//Afficher les alertes du buffer
	function ShowBufferAlert()
	{	
		$nb_msg = count($this->arr_buffer_alert_msg);
			
		if($nb_msg > 0)
			echo "var newalert = new GestionAlert(\"".$this->str_alert_type."\");\n";
		
		for($x = 0; $x < $nb_msg; $x++)
		{
			echo $this->arr_buffer_alert_msg[$x];
		}	
	}
	
	//Dispatcher l'erreur
	function DispatchError($erreur)
	{
		//ajouter au buffer
		if($this->bool_buffer)
		{
			$nb_error = count($this->arr_buffer_errors);
			$this->arr_buffer_errors[$nb_error] = $erreur;
		}
		else
			echo $erreur; //afficher
	}
	
	//Ajouter des message d'alert
	function AddAlertMessage($msg,$arg_list)
	{
		$nb_msg = count($this->arr_buffer_alert_msg);
		
		if(is_array($msg))
		{
			for($x = 0; $x < count($msg); $x++)
			{
				//msg préchargé
				$affmsg = $this->GetLoadedMessage($msg[$x]); 
				
				//ajouter des valeurs au message
				$msg = $this->ReplaceVarsMessage(1,$arg_list,$affmsg);
				
				$alert = "newalert.AddMessage(\"".$affmsg."\");\n";
				
				//ajouter au buffer
				if($this->bool_buffer)
					$this->arr_buffer_alert_msg[$nb_msg] = $alert;
				else
					echo $alert; //afficher
					
				$nb_msg++;
			}
		}
		else
		{
			//msg préchargé
			$msg = $this->GetLoadedMessage($msg);
			
			//ajouter des valeurs au message
			$msg = $this->ReplaceVarsMessage(1,$arg_list,$msg);
			
			$alert = "newalert.AddMessage(\"".$msg."\");\n";
			
			//ajouter au buffer
			if($this->bool_buffer)
				$this->arr_buffer_alert_msg[$nb_msg] = $alert;
			else
				echo $alert; //afficher
		}
		
	}
	
	//récupérer un message préchargé
	function GetLoadedMessage($msg)
	{
		if(substr($msg,0,3) == "MSG")
			return $this->arr_loaded_msg[$msg];
		else
			return $msg;
	}
	
	//remplace les %* par d'autres valeurs dans le message
	function ReplaceVarsMessage($nb_arg_init,$arg_list,$msg)
	{
		if(count($arg_list) > $nb_arg_init)
		{
			$x = 1;
			for ($i = $nb_arg_init; $i < count($arg_list); $i++) 
			{	
				$search[] = "%".$x;
			       	$replace[] = $arg_list[$i];
			       	$x++;
			}
			
			$msg = str_ireplace($search,$replace,$msg);
		}
		
		return $msg;
	}
}

?>