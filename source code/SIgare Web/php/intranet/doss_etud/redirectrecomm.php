<?
include("../config/config.php");
include($request_var);
Header("Location: https://apps.uqac.ca/recommandationadm/set_matricule/set_matricule.php?m=". $_SESSION["matricule"]);

?>