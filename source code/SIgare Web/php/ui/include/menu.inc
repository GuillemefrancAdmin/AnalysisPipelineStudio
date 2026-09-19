<?
$get_query = "session=".$session1."&session1=".$session1."&sigle=".$sigle."&groupe=".$groupe."&order=cdperm";
?>

<script type='text/javascript'>

MenuShow = function() {
	var gauche = document.getElementById("partie_gauche");	
	gauche.classList.remove('hide');
}

MenuHide = function() {
        var gauche = document.getElementById("partie_gauche");  
	gauche.classList.remove('hide');
        gauche.classList.add('hide');
}

<?if(!$menu){?>

document.body.onload = function() {
	MenuHide();
};

<?}?>

</script>


<div id="partie_gauche">

<div id="menu-collapse" class="chevron">
	<a href="javascript:MenuShow();">
		<span class="glyphicons glyphicons-chevron-right"></span>
	</a>	
</div>

<div id="menu">

	<div class="chevron">
		<a href="javascript:MenuHide();">
        		<span class="glyphicons glyphicons-chevron-left"></span>
        	</a>
	</div>

<?
	if (trim($session1.$sigle.$groupe) != "" &&
	    eregi("drew00|entree_result.html|bordereauOfficiel.html|liste_etud|entree_ok",$SCRIPT_NAME))
	{
	
	   //entete menu
   	   switch(substr($session1,4,1))
   	   {
   		case 1: $nomLong = "Hiver ". substr($session1,0,4); break;
   		case 2: $nomLong = "Été ". substr($session1,0,4); break;k;
   		case 3: $nomLong = "Automne ". substr($session1,0,4); break;
   	   }

	   if ($login_ens != "sigare")
	   {
	   	?>
	   	<div id="menu_entete">
	   		<p><?=$sigle . "-" . $groupe;?></p>
	   		<p><?=$nomLong;?></p>	
		</div>
	   	<?
           }
	   
	   //Sydre (Résultats d'évaluation) *********************************************************
	   
	   if ($login_ens != "sigare" && 
	       eregi("drew00|entree_result|liste_etud|entree_ok|bordereauOfficiel.html",$SCRIPT_NAME))
	   {  
	   	echo"<div id=\"menu_sydre\">\n";
	   	
	   	$drew009 = $url_app."sydre/drew009.html?session1=".$session1."&sigle=".$sigle."&groupe=".$groupe;
	   	?>
	   	<ul>
	    	 <li><A HREF="<?=$url_app;?>sydre/drew004.html?<?=$get_query;?>" TARGET="_self">Résultats d'appréciation</A></li>
		 <li><A HREF="<?=$url_app;?>sydre/drew002.html?<?=$get_query;?>" TARGET="_self">Éléments d'appréciation</A></li>
		 <li><A HREF="<?=$url_app;?>sydre/drew00a.html?<?=$get_query;?>" TARGET="_self">Intervalles des cotes</A></li>
	         <li><A HREF="<?=$url_app;?>sydre/entree_result.html?<?=$get_query;?>" TARGET="_self">Entrée manuelle des cotes finales et OFFICIALISATION</A></li>
		 <li><A HREF="<?=$url_app;?>sydre/liste_etud.html?<?=$get_query;?>&typeListe=etudiant" TARGET="_self">Liste des étudiants</A></li>
		</ul>
		<?
				
		echo "</div>\n";
	   }
	}
	else
	{
		unset($_SESSION["session1R"]);
		unset($_SESSION["sigleR"]);
		unset($_SESSION["groupeR"]);
	}
	
	//Menu Intranet ************************************************************************* 	
	
	//on affiche le module de clone
	if(isset($_SESSION["clone"]) && $_SESSION["clone"]) include($path_app . "clone.html");	
	
	echo "<div id=\"menu_intranet\">\n";
	
	echo "<font face=\"Arial\" size=\"2\">Vous pouvez :</font>\n";
	echo "<ul>\n";	  
	
	/*** On va donner à l'usager les options auxquelles il a droit ****/
	$matricule1=strtolower($matricule);
	$ii=0;
	unset($sql1);
	
	if ($is_intranet)
	{
		$sql1 ="select m.co_categ,intitule,href,target,target_menu 
			from categwebmenu m,tmvusgcateg t 
			where t.code_usager = '$matricule1' and m.co_categ = t.co_categ  
			order by target_menu";
	}

	if($is_extranet && !$prioritaire)
	{
		$sql1 ="select co_categ,intitule,href,target,target_menu 
			from categwebmenu c 
			where co_categ = 'enseignant' 
			order by target_menu";
	}
	
	if(isset($sql1))
	{
		$sigare->executeSql($sql1);
		while ($sigare->recordSuivant()) {
			$coCateg = $sigare->Record["co_categ"];
			$href = $sigare->Record["href"];
			$intitule = $sigare->Record["intitule"];
			$target = $sigare->Record["target"];
			if (ereg("verif_acces_etud",$href)) 
			{
					if ($matricule1 == "g031r1" or $matricule1 == "g031r2" 
					or $matricule1 == "g031r22" or $matricule1 == "g031r24"
					or $matricule1 == "g031r3" or $matricule1 == "g031r4" 
					or $matricule1 == "g031z") 
					{
						echo '<li><A HREF="'.$url_app.$href.'" TARGET="'.$target.'">'.$intitule.'</A></li>';
						$ii++;   
					}
			} 
			elseif (ereg("officialise_prof",$href ) )
			{
				if($codeStaEns == '01' || $codeStaEns == '02'
				|| $codeStaEns == '13' || $codeStaEns == '14' || $codeStaEns == '17') 
				{
					echo '<li><A HREF="'.$url_app.$href.'" TARGET="'.$target.'">'.$intitule.'</A></li>';
						$ii++;
				}			   		
			}
			else 
			{
				echo '<li><A HREF="'.(eregi("http",$href) ? "" : $url_app).$href.'" TARGET="'.$target.'">'.$intitule.'</A></li>';
					$ii++;
			};
		};
	}

	if ($ii == 0)print "<li>Aucune fonction n'a &eacute;t&eacute d&eacute;finie pour votre cat&eacute;gorie pour le moment.</li>";

	
	echo "</ul>\n";
	
echo "</div>\n";

//Menu Option ***************************************************************

echo "<div id=\"menu_info\" >\n";

//afficher le liens de retour dans le menu
if(!$menu && !$menu_quitter && !$menu_mail_aide && !$pageAImprimer)
{
	?>
	<a href="<?=$menu_page;?>"><?=$menu_nom;?></a>
	<?
}

//Affichage du bouton QUITTER
if($menu_quitter)
{	
	?>
	     <form name="Form99" action="<?=$url_app;?>fermeturex.html" method="GET" target="_self">
	     <input type="hidden" name="sessionEte" value="">
	     <input type="Submit" value="Quitter SIGARE" name="Submit2">
	     </form> 
	<?
} 

//Affichage de l'icone version imprimable
?>
<a href="javascript:print();" onMouseOver="status='Version imprimable';return true" onMouseOut="status='';return true">
<img src="<?=$url_img;?>printer.gif" width="30" height="30" border="0" ALT="Version imprimable"></a>
<?

echo "</div>\n";

//pas de menu (on affiche le lien de retour
if(!$menu)
{
	if($menu_quitter || $menu_mail_aide || $pageAImprimer)
	{
		?>
		<a href="<?=$menu_page;?>"><?=$menu_nom;?></a>
		<?
	}
}
?>

</div>  <!-- Menu -->

</div> <!-- Partie gauche -->

<?
//partie droite si ancienne page
if(!eregi("/biq/|/eva/",$SCRIPT_NAME))
{
	echo "<div id=\"partie_droite\">\n";
}
?>
