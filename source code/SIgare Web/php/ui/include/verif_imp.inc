<?
//Conditions qui vérifie si c'est une version imprimable

$css_add = "    <HEAD>
		<TITLE>" .$titrePage. "</TITLE>
		<LINK REL='StyleSheet' TYPE='text/css' HREF='" .$fic_css. "'>
		<LINK REL='StyleSheet' TYPE='text/css' HREF='" .$fic_css_print. "'>
		</HEAD>
		
		<BODY BGCOLOR='#FDFBDE'>
	
	   ";
$version=isset($_REQUEST["version"])?$_REQUEST["version"]:"";
if (($version == "imp") and (isset($_SESSION["chaineParam"]))) {
	echo($css_add . $_SESSION["chaineParam"]);
	exit;
}
if  ($version == "imp1" and isset($_SESSION["chaine1"])) {
	echo($css_add . $_SESSION["chaine1"]);
	exit;
}
?>