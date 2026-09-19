<?
// ******************************************************************************************************
// *    encode.php *** Repertoire Web .NET
// *
// *    Fonctions d'encodage des url
// *
// *    Créé le:    06/01/2004 par Nicolas Proulx
// *
// *    Modifiée le:    02/11/2011 par Nicolas Proulx
// *
// ******************************************************************************************************

/********************************************************************
	Encodage
********************************************************************/
// Clé d'encryption pour URL
  $key = "JVBERi0xLjMKJcfsj6IKNSAwIG9iago8PC9MZW5ndGggNiAwIFIvRmlsdGVy"
         ."IC9GbGF0ZURlY29kZT4+CnN0cmVhbQp4nO0dy5LbxvHOr5iqVEqrKhHCYPBU"
         ."Kgcsid1FiktQILhWUrrIeljraK1YlpzK3/m6OeQbcoz/It3zAEiiKbfoFb0r"
         ."o1TmzvT09PS7Z4Ah7XtS+PjP/n1+Nfp+9L0IYl9DxThJfBFEvsiSQI8+rBMx"
         ."fTt6DEgyDi1SAA2cIaPQIqUG6WGdiW9+GElxOZKZl4l/jhSgeIlII+WLq7YX"
         ."wwpvRsuRioPYi9pR23OjceClSCLOfGi0SKbXkkiS2IvbUdtzo46LFNbNWiTb"
         ."a0mkqVpbwPba0Qy46iSwvS0eQ1+pbgHX2+Ii9LPUCzok09umJKHRqsT1tikF"
         ."wEXLses5pDCIs45j19teR4GmOo5tryURAlpHwva2uYiCDkW32+lRnK0Rt712"
         ."NJbBGve2t80fOqBD0e3t1ZM09FSHYnrbVNIw7bzD9bYpZbKjo9stp1kUrclh"
         ."e1trRH6sIJwskuttrRHJIPHCFsn2tinJTHZadz2HBBpOOs9wve11VCg73bre"
         ."9jph2Apl2ttUIqk63bpey0gUxZ0fu143mmVr6rC9djQGO3WL2942f0mYrS1g"
         ."ey2JVHVa0O1t7lNYs+Pe9hySDxiY4ULIXUEifaEgk717CSOBTH2RhDhJNxED"
         ."ZyB2klnsIHPY2JJ+qtGxjSg6YfiBpZ4CBJOmxldJ1OLrtiMf6lRqBnTbDURS"
         ."tgO63Q4o1Q1gux2IujV02w0oBTApoSdjxE8tU2aJCBaNgWkZ9MCofmXbb0w7"
         ."QfrQToPNtlSBbuu5pv26pYX9q0289fmZ3GxrVh0t035tLSHjtGMrTjsT2QFt"
         ."Ld/CUVALx2YLxyriBnS7mwG1sJ2C7W4kU91IptZG2iWjGCcb5b6iweCl4tQw";

// Fonction permettant d'encoder un URL
  function url_encode($url) 
  {
    global $key;
    
    return ( empty($url) ? "" : url_safe(base64_encode($url ^ $key)));
  }
  
  // Fonction permettant de decoder un URL
  function url_decode($url) 
  {
    global $key;
    
    return ( empty($url) ? "" : base64_decode(url_unsafe($url)) ^ $key);
  }
  
  //protection des urls
  function url_safe($url)
  {
        $url = str_replace("=","",$url,$count);
        return str_replace(array("+","/"),array("-","_"),$url.$count);
  }
  
  function url_unsafe($url)
  {
        $url = substr($url,0,-1).str_repeat("=",substr($url,-1));
        return str_replace(array("-","_"),array("+","/"),$url);
  }
  
  //fonction qui créer l'url d'une fiche du repertoire
  function url_fiche_rep($uid)
  {
  	return "http://repertoire.uqac.ca/Fiche.aspx?id=".url_encode($uid)."&link=1";
  }
  
  //fonction qui créer l'url d'une liste du repertoire
  function url_liste_rep($uid,$titre = "")
  {
        $uid = (substr($uid,0,4) == "app_" ? $uid : "app_".$uid);
  	return "https://repertoire.uqac.ca/Liste.aspx?id=".url_encode($uid);
  }
  
  //fonction qui créer l'url d'une liste spécial du repertoire
  function url_liste_special_rep($sect)
  {
  	return "https://repertoire.uqac.ca/ListeSecteur.aspx?id=".$sect;
  }

?>