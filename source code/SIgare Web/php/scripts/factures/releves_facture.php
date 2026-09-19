<?
$if_dev = false;

@set_time_limit(0);
ini_set('memory_limit', '-1');

include "config.php";
include "fonctions.php";
include $path_commun."/fonctions/fonctions_date.inc";
include $path_commun."/fonctions/fonctions_sigare.inc";

$xw = null;
$besoinSigare=1;

include $ouvre_base;
$factures = recup_data_facture();
If (Count($factures) > 0)
{
	creer_xml_facture($factures);
 	update_date_pdf();
}
Else
  Print("\n  - AUCUNE FACTURE N'A ÉTÉ GÉNÉRÉE.");


include $ferme_base;
print("\nFIN NORMAL DU SCRIPT DE FACTURES\n");
?>