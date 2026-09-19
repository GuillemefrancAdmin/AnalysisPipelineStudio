<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	
<head>
	<title><? echo $titrePage ?></title>
		
	<link rel="stylesheet" type="text/css" href="<?=$c_css_glyphicons;?>" media="screen">
	<link rel="StyleSheet" type="text/css" href="<?=$fic_css;?>" media="screen">
	<?if($fic_css_section != ""){?><link rel="StyleSheet" type="text/css" href="<?=$fic_css_section;?>" media="screen"><?}?>
	<link href="<?=$fic_css_print;?>" rel="stylesheet" type="text/css" media="print" />
		
	<script type="text/javascript" src="<?=$c_overlib;?>"><!-- overLIB (c) Erik Bosrup --></script>
		
	<script type="text/javascript">
	function fenetre(fichier) 
	{
		var hauteur = 600;
		var largeur = 900;
		
		var param = "height=" + hauteur + ",width=" + largeur + ",statusbar=0,menubar=1,resizable=1,scrollbar=1,scrollbars=1,toolbar=1,left=300,top=300,screenX=0,screenY=100";
		
		var win2 = window.open(fichier,'win2',param);
		win2.focus();
	}
	</script>	
</head>

<body class="<?=$env_css_class;?>"
<?
if (isset($login_ens) && $login_ens == 'sigare') echo "onUnload=\"fermeFenetre();\""; 
if (ereg("param_actv_ens_regroup_prg.html",$_SERVER['SCRIPT_NAME']))
	echo "onLoad=\"xajax_cherche_prog(document.getElementById('module').value);return false;\""; 
?>
> 

<div id="overDiv" style="position:absolute; visibility:hidden; z-index:1000;"></div>

<?
session_start();
?>

<!-- top -->	
<div id="top">

	<!-- entete -->	
	<div id="entete">
		<img src="<?=$url_img;?>uqac.svg" />
		<?if(!$is_prod){?><h1 id="env"><?=ucfirst($env_name);?></h1><?}?>
		<ul>
			<?if(!empty($_SESSION["matricule"])){?>
				<li>
				<span class="glyphicons glyphicons-user"></span><span><?=$_SESSION["matricule"];?></span>
				</li>
			<?}?>
			<li>
				<a href="http://www.uqac.ca/nous-joindre/" target="_blank"><span class="glyphicons glyphicons-globe"></span><span>Nous joindre</span></a>
			</li>
			<!--<li>
				<a href="<?=$_SESSION["redirect_uri"];?>"><span class="glyphicons glyphicons-fast-forward"></span><span>Retour</span></a>
			</li>-->
		</ul>
	</div>

	<!-- sub -->	
	<div id="titre">
		<span id="titre-box"><?=$titrePage;?></span>			
	</div>	
</div>
	
<!-- contenu de la page -->	
<div id="contenu">
