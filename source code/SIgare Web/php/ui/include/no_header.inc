<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	
<head>
	<title><? echo $titrePage ?></title>
		
	<link rel="StyleSheet" type="text/css" href="<?=$fic_css;?>" media="screen">
	<?if($fic_css_section != ""){?><link rel="StyleSheet" type="text/css" href="<?=$fic_css_section;?>" media="screen"><?}?>
	<link href="<?=$fic_css_print;?>" rel="stylesheet" type="text/css" media="print" />
		
	<script type="text/javascript" src="<?=$c_overlib;?>"><!-- overLIB (c) Erik Bosrup --></script>
		
	<script type="text/javascript">
	function fenetre(fichier) 
	{
		var hauteur = 600;
		var largeur = 600;
		
		var param = "height=" + hauteur + ",width=" + largeur + ",scrollbars=yes,toolbar=yes,resizable=yes,status=no";
		
		var win2 = window.open(fichier,'win2',param);
		win2.focus();
	}
	</script>	
</head>

<body> 

<div id="overDiv" style="position:absolute; visibility:hidden; z-index:1000;"></div>

<!-- cadre -->	
<div id="cadre">	

	<!-- contenu de la page -->	
	<div id="contenu-noheader">