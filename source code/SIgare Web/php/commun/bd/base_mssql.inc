<?
class base_mssql
{
	var $type = 'mssql';
	var $salt = '';
	var $hote = ''; /* la machine */
	var $usern = ''; /* username */
	var $passw = ''; /*password*/
	var $dsn  = ''; /* la base */
	var $redirection = "";
	var $fichErreur  = "";
 	var $sigare_connect  = 0;
 	var $unCurseur = 0;
 	var $Record   = array();
  	var $Row      = 0;
	var $transaction = false;
	
	
 	var $Errno    = 0;
 	var $Error    = "";

/* Mettre à 1 si on veut libérer la mémoire des résultats*/
  	var $Auto_Free = 0;

	function getBdType() {
			return $this->type;
		}

	function getSalt() {
			return $this->salt;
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

	function ouvreBase($salt = "")
	{
		$serverName = $this->hote; 
		
		$this->sigare_connect = mssql_connect($serverName, $this->usern, $this->passw);

		if( !$this->sigare_connect ) {
			 echo "Connection could not be established.<br />";
			 die( print_r( mssql_get_last_message(), true));
		}
		else{
			mssql_select_db($this->dsn, $this->sigare_connect);
		}
	}

	function fermeBase()
	{
		 mssql_close($this->sigare_connect);
	}

	function redirige($requete="")
	{
		/*global $erreur_base;
        	global $retour;

		if($this->is_redirige())
		{
			$this->changeFichErreur($erreur_base);

			if (preg_match ("/erreur_base.html/i", $this->fichErreur)){
				$message="[MYSQL] ".mysql_error($this->sigare_connect)." (".mysql_errno($this->sigare_connect).")";
				if(!preg_match("/^axpchc2/i",$this->hote) || !preg_match("/^\[PHP] mysql_connect/i",$requete))
				{
					$this->logErreur($message,$requete);
				}
			};

			$this->fermeBase();
			
			$url = $this->fichErreur ."?retour=". $retour;
			header("Location: $url");
			exit;
		}*/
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
		
		$fichier = fopen((file_exists($path_app."log/") ? $path_app."log/" : "")."fichiers_erreurs.txt","a");
		//écrire fichier d'erreur
		$requete_trace = substr($requete,0,50)." ... "; //truncate requete
		$trace= $_SERVER["REMOTE_ADDR"]." : ".$_SERVER["SCRIPT_FILENAME"]." : ".date("F j, Y, g:i a")." : ".$_SESSION["xyc"]." : ". $_SERVER['HTTP_USER_AGENT'] ." : ".$message ." : ".$requete_trace." : ".$_SERVER['QUERY_STRING']."\n";
		fwrite($fichier,$trace);
		fclose($fichier);
		
		//nom application
		preg_match("/([^\/]+)/i",$_SERVER["SCRIPT_NAME"],$domaine);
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

	function changeFichErreur($nomFichier)
	{
		$this->fichErreur = $nomFichier;
	}

  //Les fonctions de transaction ne sont disponible qu'avec les tables de type InnoDB 
  // et BDB alors qu'on utilise des tables de type MyISAM. Mettre les table de type MyISAM
  // en InnoDB

	function beginTransaction()
	{	
		global $echo_sql;
		
		if ($echo_sql)
			echo $requete . "BEGIN";
		$this->unCurseur =  mssql_query ("BEGIN TRAN",$this->sigare_connect);
		$this->Row = 0;
		if(!$this->unCurseur)
			return false;
		
		$this->transaction = true;
		return true;
	}

	function commit()
	{				
		global $echo_sql;
		
		if($this->transaction)
		{
			if ($echo_sql)
				echo "COMMIT<br>";
			$this->unCurseur =  mssql_query ("COMMIT",$this->sigare_connect);
			$this->Row = 0;
			if(!$this->unCurseur)
				return mssql_get_last_message();
			
			$this->transaction = false;
			return true;
		}
		
		return false;
	}

	function rollback()
	{				
		global $echo_sql;
		
		if($this->transaction)
		{
			if ($echo_sql)
				echo "ROLLBACK<br>";
			$this->unCurseur =  mssql_query ("ROLLBACK",$this->sigare_connect);
			$this->Row = 0;
			if(!$this->unCurseur){
				return mssql_get_last_message();
			}
			
			$this->transaction = false;
			return true;
		}
		
		return false;
	}
	
	function executeSql($requete)
	{	
		global $echo_sql;
		
		if ($echo_sql)
			echo $requete . "<br>";
		
		$this->unCurseur =  mssql_query ($requete,$this->sigare_connect);
		$this->Row = 0;
		if(!$this->unCurseur)
		{
			//$this->Errno    = mysql_errno($this->sigare_connect);
 			//$this->Error    = mysql_error($this->sigare_connect);
			
			if($this->transaction)
         		$this->rollback();

			$this->redirige($requete);
		}
			
		return $this->unCurseur;
	}

	function recordSuivant()
	{	
		if($this->unCurseur)
		{
		    $this->Record = mssql_fetch_array($this->unCurseur);
	
			$this->Row += 1;
			$stat= is_array($this->Record);
			if (!$stat){
				mssql_free_result($this->unCurseur);
		      		$this->unCurseur = 0;
		    }
	    	return $stat;
		}
	    return false;
		
	}
}

/*************************************************************************
 *			Initialisation des différentes classes 		*
 **************************************************************************/
include $_SERVER['DOCUMENT_ROOT'] . "/../dsnmssql.html";

?>
