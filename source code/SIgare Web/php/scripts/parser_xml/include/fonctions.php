<?
/***********************************************************************************************************************

	fichier de fonctions (include/fonctions.php)
	
	Création: 	24 mai 2005 - Nicolas Proulx

	Modification:   

************************************************************************************************************************/

//function qui permet de d'associé la valeur au tag pour le tableau global
function parseXml($values) 
{
    for ($i = 0; $i < count($values); $i++)
    {
    	//vérifie s'il n'y a pas un autre tag du meme nom (mettre un no de seq)
    	if(isset($tab[$values[$i]["tag"]]))
    	{
        	$tab[$values[$i]["tag"]."_" . $tab_count[$values[$i]["tag"]]] = $values[$i]["value"];
        	$tab_count[$values[$i]["tag"]]++;
        }
        else
        {
        	$tab[$values[$i]["tag"]] = $values[$i]["value"];
        	$tab_count[$values[$i]["tag"]] = 0;
        }
    }
    
    return $tab;
}

function formatDate($date)
{
	$format_date = "";
	
	if (trim($date) != "")
	{
		$date = ereg_replace("T"," ",$date);
		$format_date = substr($date,5,2) . "-" . substr($date,8,2) . "-" . substr($date,0,4) . " " . substr($date,11,8);
	}
	
	return $format_date;
}

function formatString($string)
{
	$string = ereg_replace("'","''",$string);
	
	return $string;
}

function formatTrimestre($trimestre)
{
	$format_trim = "";
	
	switch(substr($trimestre,4,1))
	{
		case "H" : $format_trim = 1; break;
		case "E" : $format_trim = 2; break;
		case "A" : $format_trim = 3; break;
	}
	
	return $format_trim;
}

function log_buffer()
{
	global $handle;
	
	$log = ob_get_contents();
	ob_clean();
	
	progress();
	
	fwrite($handle, $log);
}

function progress()
{
	static $stars = 0;
	
	echo "*";
	$stars++;
	
	if($stars == 80)
	{
		echo "\n";	
		$stars = 0;
	}
	
	ob_flush();
}

?>