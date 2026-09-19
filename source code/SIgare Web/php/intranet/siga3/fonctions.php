<?php
/********************************************************************************
crée le : 15/05/2012
par : Patrice Belley et CHVI

Passerelles de remboursement (Fonctions)
(SAE)
(Frais compensatoires de recherche)
(Stages DSH)
(Stages DSS)

MODIFICATIONS : 

2014-09-03 (PB) Standardiser et améliorer les passerelles de remboursement Siga3

*********************************************************************************/

function init_donnees_financieres()
{
    	$_SESSION['type_pass'] = $_REQUEST["type_pass"];
        $_SESSION['entete']="";
    		$_SESSION["affichage"]="";
    		unset( $_SESSION["Liste_cheque"]);  
    				
    		switch ($_REQUEST["type_pass"]) 
    		{
	    	  //Passerelle de remboursement (SAE)
	        case "sae":
	            $_SESSION["cbs"]="001";
	            $_SESSION["codefond"]="1";
	            $_SESSION["dat_file"]="lotsae.dat";
	            $_SESSION["titrepage"]="Passerelle de remboursement Siga3<BR>(SAE)";
	            $_SESSION["objet"]="Passerelle de remboursement Siga3 (SAE)";
	            $_SESSION["mess_conf"]="chèque(s) de remboursement Siga3 (SAE) totalisant";
	            
	            // On vérifie les ACLs
							recupAcl('pas_siga3_sae');
							$_SESSION["acces"]=verifAcl('pas_siga3_sae');
	        break;
	            
	        //Passerelle de remboursement (Frais compensatoires de recherche)
	        case "rech":
	            $_SESSION["ubr"]="";
	            $_SESSION["cbs"]="001";
	            $_SESSION["codefond"]="3";
	            $_SESSION["uadm"]="";
	            $_SESSION["codecompte"]="";
	            $_SESSION["demfin"]="";
	            $_SESSION["dat_file"]="lotrech.dat";
	            $_SESSION["titrepage"]="Passerelle de remboursement Siga3<BR>(Frais compensatoires de recherche)";
	            $_SESSION["objet"]="Passerelle de remboursement Siga3 (Frais compensatoires de recherche)";
	            $_SESSION["mess_conf"]="chèque(s) de remboursement Siga3 (Frais compensatoires de recherche) totalisant";
	            
	            // On vérifie les ACLs
							recupAcl('pas_siga3_rech');
							$_SESSION["acces"]=verifAcl('pas_siga3_rech');
	        break;
	        
	        //Passerelle de remboursement (Stages DSH )
	        case "stage_dsh":
	            $_SESSION["cbs"]="001";
	            $_SESSION["codefond"]="1";
	            $_SESSION["dat_file"]="lotstagesdsh.dat";
	            $_SESSION["titrepage"]="Passerelle de remboursement Siga3<BR>(Stages DSH)";
	            $_SESSION["objet"]="Passerelle de remboursement Siga3 (Stages DSH)";
	            $_SESSION["mess_conf"]="chèque(s) de remboursement Siga3 (Stages DSH) totalisant";
	            
	            // On vérifie les ACLs
							recupAcl('pas_siga3_dsh');
							$_SESSION["acces"]=verifAcl('pas_siga3_dsh');
	        break;
	        
	        //Passerelle de remboursement (Stages DSS)
	        case "stage_dss":
	            $_SESSION["cbs"]="001";
	            $_SESSION["codefond"]="1";
	            $_SESSION["dat_file"]="lotstagesdss.dat";
	            $_SESSION["titrepage"]="Passerelle de remboursement Siga3<BR>(Stages DSS)";
	            $_SESSION["objet"]="Passerelle de remboursement Siga3 (Stages DSS)";
	            $_SESSION["mess_conf"]="chèque(s) de remboursement Siga3 (Stages DSS) totalisant";
	            
	            // On vérifie les ACLs
							recupAcl('pas_siga3_dss');
							$_SESSION["acces"]=verifAcl('pas_siga3_dss');
	        break;
    }
}

function supprimer_ligne ($ident)
{
    unset($_SESSION["Liste_cheque"][$ident]);
    generer_tab_saisie();
}


function generer_tab_saisie()
{
    unset ($_SESSION["entete"]);
    unset ($_SESSION["affichage"]);
    if (count($_SESSION["Liste_cheque"])!=0)
        {
            foreach ($_SESSION["Liste_cheque"] as &$value) 
              {
                if ($_SESSION['entete']=="")
                {
                    $_SESSION['entete']= "<TABLE border='1'>
                                <TR>
                                <TH>Identifiant</TH>
                                <TH>Prénom</TH>
                                <TH>Nom</TH>
                                <TH>Adresse</TH>
                                <TH>Ville</TH>
                                <TH>Province</TH>
                                <TH>Pays</TH>
                                <TH>Code postal</TH>
                                <TH>Montant à rembourser</TH>
                                <TH>Description</TH>
                                <TH>Détails</TH>
                                </TR>";
                }
                $_SESSION['affichage'].= "<TR>
                    <TD>".$value["identifiant"]."</TD>
                    <TD>".$value["prenom"]."</TD>
                    <TD>".$value["nom"]."</TD>
                    <TD>".$value["adresse"]."</TD>
                    <TD>".$value["ville"]."</TD>
                    <TD>".$value["province"]."</TD>
                    <TD>Canada</TD>
                    <TD>".$value["code_postal"]."</TD>
                    <TD><input type='number' step='any' min='0'  name='txt_montant_" . $value["identifiant"]  ."' value=" . $value["montant"] . "></TD>
                    <TD><input type='text' maxlength='30' name='txt_desc_" . $value["identifiant"] ."' value='" . $value["desc"] . "'></TD>
                    <TD><input type='submit' name='btn_detail_". $value["identifiant"]  ."' value='+'></TD>
                    <TD><a href='pass_remb_cheque_siga3.html?delete_line=" .$value["identifiant"]. "'><img src='poubelle.jpg'/></a></TD>
                    </TR>";
              }
            $_SESSION['affichage'].= "</TABLE>"; 
        }
}


function creer_passerelle($ubr,$cbs,$codefond,$uadm,$codecompte,$demfin,$file_to_write)
{
    global $sigare;
    global $env_name;
    $erreur='';
    unset ($_SESSION['nb_cheques']);
    unset ($_SESSION['montant_total']);
    foreach($_POST as $variable => $value)
        {
            $pos = strpos($variable, "txt_montant_");
            if ($pos===0) 
                {
                    if (!(is_numeric($value)))
                        $erreur='Vous devez entrer des valeurs numériques pour les montants à rembourser.<br>';
                        
                    if ($value=='0')
                        $erreur='Les remboursements de 0$ de sont pas permis.<br>';
                    else
                    {
                        $_SESSION["Liste_cheque"][str_replace("txt_montant_","",$variable)]["montant"]=$value;
                        $_SESSION['nb_cheques'] += 1;
                        $_SESSION['montant_total'] = $_SESSION['montant_total'] + $value;
                    }
                }
            $pos = strpos($variable, "txt_desc_");
            if ($pos===0) 
                $_SESSION["Liste_cheque"][str_replace("txt_desc_","",$variable)]["description"]=$value;

        }
	//Si la passerelle demandée utilise des informations financières variables (Champs texte) ou définies (Liste déroulante utilisée seulement pour SAE) 
    $_SESSION["ubr"] = substr($_POST["cbo_infos_fin"], 0, 6);
    $_SESSION["uadm"] = substr($_POST["cbo_infos_fin"], 28, 4);
    $_SESSION["codecompte"] = substr($_POST["cbo_infos_fin"], 40, 5);
    $_SESSION["demfin"] = substr($_POST["cbo_infos_fin"], 52, 8);
    if (strlen(trim($_SESSION["ubr"]))!=6) $erreur.="Le numéro UBR est invalide<br>";
    if (strlen(trim($_SESSION["codecompte"]))!=5) $erreur.="Le compte est invalide<br>";
    if (strlen(trim($_SESSION["demfin"]))!=8) $erreur.="La demande de financement est invalide<br>";
    if (strlen(trim($_SESSION["uadm"]))!=4) $erreur.="Le numéro UA est invalide<br>";
    if ($erreur=='')
        {
//        $path='../Fichiers/'. $file_to_write ;
        
            $fichier_Siga3 = fopen("/ln/".$env_name."/data/transfer/siga3/".$file_to_write, 'w+');
            foreach ($_SESSION["Liste_cheque"] as &$value) 
              {
                fwrite($fichier_Siga3, str_pad($value["montant"] * 100, 10, '0',STR_PAD_LEFT));
                fwrite($fichier_Siga3, "CAD");
                fwrite($fichier_Siga3, date("Ymd"));
                fwrite($fichier_Siga3, str_pad(strtoupper(stripslashes($value["description"])),30,' ',STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["prenom"]. " " .$value["nom"],80,' ',STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["identifiant"],20,' ',STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["adresse"], 40 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad('', 40 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["ville"], 40 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["code_postal"], 10 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($value["province"], 40 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad('Canada', 40 ,' ', STR_PAD_RIGHT));
                fwrite($fichier_Siga3, str_pad($_SESSION["ubr"], 12 ,' ', STR_PAD_RIGHT). 
                                       str_pad($_SESSION["cbs"], 8 ,' ', STR_PAD_RIGHT).
                                       str_pad($_SESSION["codefond"], 8 ,' ', STR_PAD_RIGHT).
                                       str_pad($_SESSION["uadm"], 12 ,' ', STR_PAD_RIGHT).
                                       str_pad($_SESSION["codecompte"], 12 ,' ', STR_PAD_RIGHT) .
                                       str_pad($_SESSION["demfin"], 8 ,' ', STR_PAD_RIGHT).
                                       '                ');
                fwrite ($fichier_Siga3, "\r\n");
              }
              fclose($fichier_Siga3);
        }
    else
        return $erreur;
}



function stripAccents($string){
	return strtoupper (strtr($string,'àáâãäçèéêëìíîïñòóôõöùúûüýÿÀÁÂÃÄÇÈÉÊËÌÍÎÏÑÒÓÔÕÖÙÚÛÜÝ',
'aaaaaceeeeiiiinooooouuuuyyAAAAACEEEEIIIINOOOOOUUUUY'));
}

function get_detail_facture()
{
    $html="<h2>Validation de l'inscription des factures</h2>";
    foreach ($_SESSION["Liste_cheque"] as &$value) 
      {
        foreach ($_SESSION["Details"] as &$value_details) 
          {
            if ($value_details["identifiant"]==$value["identifiant"])
            {
                if ($flag_entete=="")
                    {
                        $html.="<h3>" . $value["identifiant"] . "</h3><table border='1'><tr><th>No Facture</th><th>Date de la facture</th><th>Montant de la facture</th></tr>";
                        $flag_entete="done";
                    }
                $html.="<tr><td>". $value_details["no_fac"] . "</td><td>". $value_details["date_fac"] ."</td><td>". $value_details["montant_fac"]."</td>";
            }
          }
        $html.= "</table><br>";
        $flag_entete="";
      }
    return $html;
}


function send_mail($to, $body, $subject, $fromaddress, $fromname)
{
	$message_html=$body;

	//GENERE LA FRONTIERE DU MAIL ENTRE TEXTE ET HTML
	//-----------------------------------------------
	
	$frontiere = '-----=' . md5(uniqid(mt_rand()));
	
	//-----------------------------------------------
	//HEADERS DU MAIL
	//-----------------------------------------------
	    
	//Headers communs                                                                      
	$headers .= "From: ".$fromname."<".$fromaddress.">"."\r\n";                              
	$headers .= "Reply-To: ".$fromname."<".$fromaddress.">"."\r\n";                          
	//Deuxième précision pour les reply                                                    
	$headers .= "Return-Path: ".$fromname."<".$fromaddress.">"."\r\n";                                               
                                                                                       
	//Boundry pour séparer et les headers Multitype                                        
	$headers .= 'MIME-Version: 1.0'."\r\n";                                                  
	$headers .= 'Content-Type: multipart/mixed; boundary="' . $frontiere . '"';

	//-----------------------------------------------
	//MESSAGE HTML
	//-----------------------------------------------
	                
	$message .= '--' . $frontiere . "\n";
	$message .= 'Content-Type: text/html; charset="iso-8859-1"' . "\n";
	$message .= 'Content-Transfer-Encoding: binary' . "\n\n";
	$message .= $message_html . "\n\n";
	
  	//Envoi du mail
  	$mail_sent = mail($to, $subject, $message, $headers);
}