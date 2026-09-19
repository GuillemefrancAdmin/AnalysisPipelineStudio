<?
$chaine = ob_get_contents();
$chaine = eregi_replace("°","",$chaine);
$chaine = eregi_replace("¬","",$chaine);
ob_end_clean();
echo $chaine;
?>