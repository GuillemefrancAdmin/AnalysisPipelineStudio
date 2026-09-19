<?php
/***** PATCH DE LA MORT *****/
/* Mathieu Landry, Guy Tremblay 19-08-2014
 * Il y a un problème avec le UnixODBC de PHP, il transforme tous les ? par des ~V
 * Par conséquent, nous laissons les ? s'enregistrer en ~V dans la base de donnée,
 * mais lorsque nous les relisons, nous remplacons tous les ~V par des ? dans PHP.
 * 
 */
class base
{
	var $type = 'odbc';
	var $dsn  = '';
	var $redirection = "";
	var $fichErreur  = "";
 	var $sigare_connect  = 0;
 	var $unCurseur = 0;
 	var $Record   = array();
  	var $Row      = 0;
	var $arret = true;

 	var $Errno    = 0;
 	var $Error    = "";

/* Mettre à 1 si on veut libérer la mémoire des résultats*/
  	var $Auto_Free = 0;

/*	function baseOdbc()
	{
		$this->dsn = '';
		$this->fichErreur = 'erreur_login.html';
	}
*/

	function getBdType() {
			return $this->type;
		}

	function is_redirige()
	{
		global $redirection_bd;

		$this->redirection = $redirection_bd;

		if($this->redirection)
			return true;
		else
			return false;
	}

	function ouvreBase()
	{
		$this->sigare_connect =   odbc_connect($this->dsn,'','');
		if ($this->sigare_connect)
		{
			$this->sql = "set lockmode session where readlock = nolock";
			$this->executeSql($this->sql);
			$this->sql = "SET DATE_FORMAT 'us'";
			$this->executeSql($this->sql);
		}
	}

	function fermeBase()
	{
		 odbc_close($this->sigare_connect);
	}

	function redirige($requete="")
	{
		global $erreur_base;
        	global $retour;
        	global $path_app,$path_root;

		if($this->is_redirige())
		{
			$this->changeFichErreur($erreur_base);

			if (preg_match ("/erreur_base.html/i", $this->fichErreur)){
				$message=odbc_errormsg();
				$this->logErreur($message,$requete);				
				if($this->arret)$this->arretRepartition($message);
			};
			
			$this->fermeBase();
			
			$url = $this->fichErreur ."?retour=". $retour;
			header("Location: $url");
			exit;
		}
	}

	function logErreur($message,$requete="")
	{
		global $path_app;
		
		//vérifir si le repertoire /log existe + création
		if($path_app != "")
		{	
			if (!file_exists($path_app."log/"))
			{
				 if (mkdir($path_app."log/", 0777))
				 {
					 //.htaccess
					 $fichier = fopen($path_app."log/.htaccess","a");
					 fwrite($fichier,"AuthName \"\"\nAuthType Basic\n\ndeny from all\n");
					 fclose($fichier);
				 }
			}
		}
		
		//écrire fichier d'erreur
		$fichier = fopen((file_exists($path_app."log/") ? $path_app."log/" : "")."fichiers_erreurs.txt","a");
		$requete_trace = substr($requete,0,50)." ... "; //truncate requete
		$trace= $_SERVER["REMOTE_ADDR"]." : ".$_SERVER["SCRIPT_FILENAME"]." : ".date("F j, Y, g:i a")." : ".$_SESSION["xyc"]." : ". $_SERVER['HTTP_USER_AGENT'] ." : " .$message ." : ".$requete_trace." : ".$_SERVER['QUERY_STRING']. "\n";
		fwrite($fichier,$trace);
		fclose($fichier);
		
		//nom application
		preg_match("/([^\/]+)/i",$_SERVER["REQUEST_URI"],$domaine);
                $nom_app = $domaine[1];
		
		//envoi courriel
		$mess=date("F j, Y, g:i a")."\n\n".
		      "Une erreur a été causée par : \n\n".
		      "Serveur :\n".$_SERVER["SERVER_NAME"]."\n\n".
		      "Script :\n".$_SERVER["SCRIPT_FILENAME"].(!empty($_SERVER['QUERY_STRING']) ? "\n".$_SERVER['QUERY_STRING'] : "")."\n\n".
		      "Erreur :\n ".$message."\n\n".
		      "Requête :\n ".$requete."\n\n".
		      "Compte :\n ".(!empty($_SESSION["xyc"]) ? $_SESSION["xyc"]."\n" : "")."\n".
		      "Client :\n ".$_SERVER["REMOTE_ADDR"]."\n".$_SERVER['HTTP_USER_AGENT']."\n\n".
		      "Log :\n ".$path_app."log/fichiers_erreurs.txt\n\n";
		      
		//if(!preg_match("/wdev/i",$_SERVER['SERVER_NAME']))
		if ($is_prod)
		        mail("sigare@uqac.ca","Erreur dans fichier_erreur.txt ($nom_app)",$mess);
	}

	function arretRepartition($message)
	{	
		//désactiver l'application quand la bd n'est pas disponible
		if(eregi("Data source name not found|Unable to connect to Name Server|Unable to establish network connection|User provided a server class as part of the database name",$message))
		{
			//connection a la bd de repartition
			include ($base_mysql);
			$repertBase = new base_mysql_repert;
			$repertBase->ouvreBase();
			
			//récupérer le nom de l'application
			preg_match("/([^\/]+)/i",$_SERVER["REQUEST_URI"],$domaine);
			$application=$domaine[1];
			
			//désactiver l'application
			$message="Système non disponible.  Réessayer plus tard.";
			
			//timeout
			sleep(2);
			
			//vérifier si l'application est déja inactive
			$sql = "select * from arret where application='".$application."' and message='".$message."'";
		        $repertBase->executeSql($sql);
			if($repertBase->recordSuivant())$existe = true;
			
			if(!$existe)
			{
				for($x = 0; $x < 7; $x++)
				{
					$sql = "INSERT INTO arret (application, jour, date_debut, date_fin, message, avertir_nb_heure, avertir_msg) ".
	       				       "VALUES('".$application."', '".$x."', '00/00/0000', '00/00/0000', '".$message."', 0, '')";
					$repertBase->executeSql($sql);
				}
				
				//message pour indiquer que l'application est desactivée
				$mess = "L'application " . $application . " a été désactivée dans la répartition.";
				mail("sigare@uqac.ca","Application ".$application." désactivée",$mess);
			}
		}
	}

	function changeFichErreur($nomFichier)
	{
		$this->fichErreur = $nomFichier;
	}

	function autoCommit($trueFalse)
	{
		if(!odbc_autocommit($this->sigare_connect,$trueFalse))
		{
			$this->redirige();
		}
	}

	function commit()
	{
		if(!odbc_commit($this->sigare_connect))
		{
			$this->redirige();
		}
	}

	function rollback()
	{
		if(!odbc_rollback($this->sigare_connect))
		{
			$this->redirige();
		}
	}

	function executeSql($requete, $arret = true)
	{	
		global $echo_sql;
		
		$this->arret = $arret; //arret de l'application dans la repartition
		
		if ($echo_sql)
			echo $requete . "<br>";

		$this->Row = 0;
        
        /*
         * Mathieu Landry !! 13-02-2015 Logging de toutes les requetes executé dans Sigare Intranet pour projet de transfert vers SQL Server
         */
        $timestart=microtime(true);
        
		$this->unCurseur =  odbc_exec ($this->sigare_connect, $requete);
        
        $timeend=microtime(true);
        $time=$timeend-$timestart;
        $request_load_time = number_format($time, 3);
        //$this->logRequete($requete, $request_load_time);
        
        
		if(!$this->unCurseur)
		{
			$this->redirige($requete);
    		}
    		$this->Row = odbc_num_rows($this->unCurseur);
		return $this->unCurseur;
	}

    
    function logRequete($requete, $request_load_time=" ")
    {
        $path = "/usr/local/apache/shtdocs/";
		//vérifir si le repertoire /log existe + création
		if($path != "")
		{	
			if (!file_exists($path."log/"))
			{
				 if (mkdir($path."log/", 0777))
				 {
					 //.htaccess
					 $fichier = fopen($path."log/.htaccess","a");
					 fwrite($fichier,"AuthName \"\"\nAuthType Basic\n\ndeny from all\n");
					 fclose($fichier);
				 }
			}
		}
		
        //récupérer le nom de l'application
        preg_match("/([^\/]+)/i",$_SERVER["REQUEST_URI"],$domaine);
        $application = $domaine[1];
        
        /* On recherche le dernier fichier de log */ 
        $x=1;
        while(file_exists($path."log/request". $x .".csv") && filesize($path ."log/request". $x .".csv") >= (30720*1024))
        {
            $x++;
        }

        //écrire fichier de log
        $fichier = fopen((file_exists($path."log/") ? $path."log/" : "")."request". $x .".csv","a");
        $requete = $requete .";";

        $trace = date("Y-m-d H:i:s") ."¤". $application ."¤". $_SESSION["xyc"] ."¤". $_SERVER["REMOTE_ADDR"] ."¤". $_SERVER["SCRIPT_FILENAME"] ."¤". $request_load_time ."¤". preg_replace('/\s+/S', " ", $requete) ."\n";

        fwrite($fichier,$trace);
        fclose($fichier);
        
    }
  	function recordSuivant()
	{
    	$this->Record = array();
    	$stat      =  odbc_fetch_into($this->unCurseur,$this->Record);
        
        /***** PATCH DE LA MORT *****/
        /* Mathieu Landry, Guy Tremblay 19-08-2014
         * Il y a un problème avec le UnixODBC de PHP, il transforme tous les ? par des ~V
         * Par conséquent, nous laissons les ? s'enregistrer en ~V dans la base de donnée,
         * mais lorsque nous les relisons, nous remplacons tous les ~V par des ? dans PHP.
         * 
         */
        $this->Record = str_replace(" ~V ", "?", $this->Record);
        /***** PATCH DE LA MORT *****/
    	if (!$stat)
		{
     		if ($this->Auto_Free)
			{
      		  		$this->free();
		 	}
    	}
		else
		{
      		/* on définit un record associatif Record[<key>] */
      		$nombreDeChamps = odbc_num_fields($this->unCurseur);
      		for ($i=1; $i<=$nombreDeChamps; $i++)
			{
      			$this->Record[odbc_field_name ($this->unCurseur, $i) ] = $this->Record[ $i - 1 ];
				//echo odbc_field_name ($this->unCurseur, $i).":".$this->Record[odbc_field_name ($this->unCurseur, $i) ]."<br>";
			}
    	}
    	return $stat;
  	}
  	
  	function free()
  	{
  		odbc_free_result($this->unCurseur);
      		$this->unCurseur = 0;
  	}
}

/*************************************************************************
 *			Initialisation des différentes classes pour WSIGARE 		*
  **************************************************************************/

include $_SERVER['DOCUMENT_ROOT'] . "/../dsn.html";
    
?>
