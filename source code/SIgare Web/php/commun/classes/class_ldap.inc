<?
/***********************************************************************************************************************
	
  Class LDAP
 
  $RCSfile: class_ldap.inc,v $
  $Revision: 1.6 $
  $Date: 2010/05/27 20:45:20 $
 
  @author Nicolas Proulx
  @copyright Service des technologie de l'information, UQAC 2009
                                                                                                                                
  Description: class de connexion au ldap

  Modification: 

************************************************************************************************************************/

//constante pour définir le type de connexion
define("BIND_LDAP", 1);
define("BIND_AD", 2);
define("BIND_LDAP_RDN", 3);
define("BIND_AD_RDN", 4);

class ClassLdap 
{
    private $ldaphost = '';
    private $suffixe = '';
    private $user_dn = '';
    private $bind = 0;
    
	
    private $ds = '';
    private $ind_connect = false;

    //constructeurs
    //$ldaphost : Nom du serveur (string)
    //$suffixe : suffixe (string)
    //$bind : Type de connexion (integer) [Facultatif]
    //remark : Utiliser les constantes pour définir le type de connexion
    //remark : Connexion LDAP par defaut
    public function __construct($ldaphost,$suffixe,$bind = BIND_LDAP)
    {
    	$this->ldaphost = $ldaphost;
        $this->suffixe = $suffixe;
        $this->bind = $bind;
    }
    
    //destructeur
    public function __destruct()
    {
    	$this->deconnexion();
    }
    
    //accesseurs
    public function getHost() {
            return $this->ldaphost;
    }
    
    public function getSuffixe() {
            return $this->suffixe;
    }
    
    public function getUserDN() {
            return $this->user_dn;
    }
    
    public function isConnect() {
            return $this->ind_connect;
    }
    
    //Ouverture de la connexion avec le ldap
    //$user : id utilisateur (string)
    //$pwd : Password (string)
    //$domain : connexion à partir d'un autre domain (string) [facultatif]
    //return : état de la connexion (bool)
    //remark : Le domain connecté est le Nom domain par defaut 
    public function connexion($user,$pwd,$domain = "")
    {	
    	//deconnexion
    	if($ind_connect)
    		$this->deconnexion();
    		
    	$this->user_dn = $this->connexionString($user,$domain);
    	
    	//connexion
    	$this->ds = ldap_connect($this->ldaphost);
    	ldap_set_option($this->ds, LDAP_OPT_PROTOCOL_VERSION, 3);
		ldap_set_option($this->ds, LDAP_OPT_REFERRALS, 0);
	
		$pwd = stripslashes(utf8_encode($pwd));
		if(@ldap_bind($this->ds,$this->user_dn,$pwd))
			$this->ind_connect = true;
		else
		{
			$this->ds = "";
			$this->ind_connect = false;
		}
		
		return $this->ind_connect;
    }
    
    //Fermeture de la connection avec le ldap
    public function deconnexion()
    {
    	if($ind_connect)
    	{
	    	ldap_close($this->ds);
	    	$ind_connect = false;
	}
    }
    
    //récupérer de l'information selon un filtre
    //$dn : DN dans lequel on recherche (string)
    //$filter : filtre de recherche (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste d'utilisateurs (array)
    public function findByFilter($dn, $filter, $attr = array())
    {
    	if($dn != "")
    		$dn = $dn . ",".$this->suffixe;
    	else
    		$dn = $this->suffixe;
    
    	$information = array();
    	
    	if ($this->ind_connect)
    	{	
    		//récupération de l'information
    		if(empty($attr))
			$result = ldap_search($this->ds, $dn, $filter);
		else
			$result = ldap_search($this->ds, $dn, $filter,$attr);
		
		//sort
		ldap_sort($this->ds,$result,'dn');
		
		//récupérer l'information
		$information = ldap_get_entries($this->ds, $result);
    	}
    	
    	return $information;
    }
    
    //recuperer l'information d'un usager
    //$uid : identification de l'usager (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste d'utilisateurs (array)
    public function findUserById($uid,$attr = array())
    {	
    	$filter = "uid=" . strtolower($uid);
    	return $this->findByFilter("ou=People",$filter,$attr);
    }
    
    //recuperer le UA d'un usager
    //$user_dn : dn de l'usager (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste d'ua (array)
    public function getUA($user_dn,$attr = array())
    {
    	$filter = "(&(cn=ua_*)(uniquemember=". $user_dn ."))";
    	return $this->findByFilter("ou=Groups",$filter,$attr);
    }
    
    //recuperer les groupes d'un usager
    //$user_dn : dn de l'usager (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste de groupes (array)
    public function getGroups($user_dn,$attr = array())
    {
    	$filter = "(&(cn=*)(uniquemember=". $user_dn ."))";
    	return $this->findByFilter("ou=Groups",$filter,$attr);
    }
    
    //Modifier le compte d'un usager
    //$user_dn : dn de l'usager (string)
    //$attr : liste des attributs (array => string)
    //return : état (bool)
    public function updateUser($user_dn,$attr)
    {
    	if ($this->ind_connect)
    	{
    		if (ldap_mod_replace($this->ds,$user_dn,$attr))
    			return true;
    	}

	return false;
    }
    
    //ajouter un usager dans un groupes
    //$group : groupe dans lequel on veut ajouter l'usager (string)
    //return : état (bool) 
    public function addToGroup($group,$user_dn)
    {	
    	if ($this->ind_connect)
    	{
    		$group_dn = "cn=". $group .",ou=Groups," . $this->suffixe;
    		$add["uniquemember"] = $user_dn;
    		
	    	if(ldap_mod_add($this->ds, $group_dn, $add))
	    		return true;
	}
    	
    	return false;
    }
    
     //retirer un usager d'un groupes
    //$group : groupe dans lequel on veut retirer l'usager (string)
    //$user_dn : dn de l'usager (string) 
    //return : état (bool)
    public function removeFromGroup($group,$user_dn)
    {
    	if ($this->ind_connect)
    	{
    		$group_dn = "cn=". $group .",ou=Groups," . $this->suffixe;
    		$del["uniquemember"] = $user_dn;
    		
	    	if(ldap_mod_del($this->ds, $group_dn, $del))
	    		return true;
	}
    	
    	return false;	
    }
    
    //Récupérer la string de connexion du user selon le type de connexion
    //$user : id utilisateur (string)
    //$domain : nom de domaine (string) 
    protected function connexionString($user,$domain)
    {
    	$user_dn = "";
    	
    	//prendre domaine par defaut
    	if ($domain == "")
    		$domain = $this->ldaphost;
    	
    	//RDN
    	if(eregi("cn=",$user))
    	{
    		$user = str_ireplace("cn=","",$user);
    		
    		if($this->bind == BIND_LDAP) 
    			$this->bind = BIND_LDAP_RDN;
    		elseif($this->bind == BIND_AD)
    			$this->bind = BIND_AD_RDN;
    	}
    	
    	switch($this->bind)
    	{	
    		case BIND_LDAP :      $user_dn = "uid=" . $user . ",ou=People," . $this->suffixe;
    				      break;
    		case BIND_AD :        $user_dn = $user . "@" . $domain;
    				      break;
    		case BIND_AD_RDN :
    		case BIND_LDAP_RDN :  $user_dn = "cn=".$user;
    				      break;	
    	}
    	
    	return $user_dn;
    }
    
    //explose le DN
    //$dn : DN (string)
    //return : RDN(premier élément) et listes de OU (array)
    public function explodeDN($dn)
    {
    	//enlever suffixe
    	$dn = str_ireplace(",".$this->getSuffixe(),"",$dn); 
    	
    	//séparer la chaine
    	$split_dn = ldap_explode_dn($dn,0);
    	
    	return $split_dn;
    }
}

class ClassAD extends ClassLdap
{
     //constructeurs
    //$domain : Nom de domain(string)
    //$suffixe : suffixe (string)
    //$bind : Type de connexion (integer) [Facultatif]
    //remark : Utiliser les constantes pour définir le type de connexion
    //remark : Connexion LDAP par defaut
    public function __construct($domain,$suffixe,$bind = BIND_AD)
    {
    	parent::__construct($domain,$suffixe,$bind);
    }
    
    //destructeur
    public function __destruct()
    {
    	parent::__destruct();
    }
    
    //recuperer l'information d'un usager
    //$samAccountName : identification de l'usager (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste d'utilisateurs (array)
    public function findUserById($samAccountName,$attr = array())
    {	
    	$filter = "samAccountName=" . strtolower($samAccountName);
    	return $this->findByFilter("",$filter,$attr);
    }
    
    //recuperer le UA d'un usager
    //$user_dn : dn de l'usager (string)
    //$attr : liste des attributs (array => string) [facultatif]
    //return : liste d'ua (array)
    //remark : Prend l'avant dernier OU de la fin par default
    public function getUA($user_dn,$attr = array())
    {
    	$OUs = $this->explodeDN($user_dn);
    	
	end($OUs); //positionner le pointeur à la fin
	$ou = str_ireplace("ou=","",prev($OUs));
    	
    	$filter = "ou=" . $ou;
    	return $this->findByFilter("",$filter,$attr);
    }
    
    public function getGroups($user_dn,$attr = array()){echo "non implémenté.";}
    public function addToGroup($group,$user_dn){echo "non implémenté.";}
    public function removeFromGroup($group,$user_dn){echo "non implémenté.";}
}

?>