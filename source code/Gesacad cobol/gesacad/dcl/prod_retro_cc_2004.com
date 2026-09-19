$!*****************************************************************************
$!	
$!      Procédure SPÉCIALE POUR LA RÉTRO DES CHARGÉS DE COURS 
$!		POUR LES TRIMESTRE 20041 20042
$!	
$!	Cette procédure permet d'imprimer :
$!		- rapport pour vérification 		   - (GAR_1_5_8_2_CC)
$!		- les FICHES DE RÉTROACTIVITÉ DE CONTRATS  - (GAR_1_5_8_2A_CC)
$!	
$!** ÉTAPE 1 -Soumettre les ARCHIVES pour le pointage des trim. concernés
$!		- Il faut modifier les trimestres dans les procédures
$!			 @[ln.__ENV__.sources]PROD_ARCHIVE_A_UN_PNT.COM
$!			 @[ln.__ENV__.sources]PROD_ARCHIVE_A_UN_PNT_SUP.COM
$!	
$!** ÉTAPE 2 -Soumettre la procédure pour initialiser la classification
$!		  @ [ln.__ENV__.sources]PROD_CLASSIFICATION_CC.SQL
$!	
$!** ÉTAPE 3 -Soumettre le RAPPORT pour vérif. et les FICHES
$!		- rapport pour vérification 		   - (GAR_1_5_8_2_CC)
$!		- les FICHES DE RÉTROACTIVITÉ DE CONTRATS  - (GAR_1_5_8_2A_CC)
$!	
$! 		TRAITEMENT    2004-05-14 (FT) Pour les c.c.
$!			CODE D'ENSEIGNEMENT = 4 ET 9 DE LA TABLE CONTRAT
$!			TRIMESTRE : 20041
$!			    SALAIRE_CC DE 20041
$!			TRIMESTRE : 20042
$!			    SALAIRE_CC DE 20042
$!*****************************************************************************
$!   EXEMPLE DE RAPPORT:
$!
$!
$!  UNIVERSITE DU QUEBEC A CHICOUTIMI                                       A40033
$!
$!                       FICHE DE RETROACTIVITE DE CONTRATS
$!
$!                  POUR LE TRIMESTRE D'HIVER 2004 ET D'ETE 2004
$!
$!
$!  MATRICULE     : A40033
$!
$!  NOM           : JEAN                 ERIC
$!
$!  CLASSIFICATION: B01
$!
$!  DEPARTEMENT   : SCIENCES ECONOMIQUES ET ADM.
$!
$!
$!           ********************************************************
$!
$!
$!
$!                        -- CALCUL DE LA RETROACTIVITE --
$!
$!  TRIMESTRE  NO CONTRAT     HONORAIRE        HONORAIRE     INDEM.   AJUSTEMENT
$!                              VERSE            AJUSTE      FERIE
$!                         (incluant ferie)  (selon class.)
$!
$!
$!    20041     18697          $6022.45         $6022.88     $78.54       $78.97
$!
$!    20042     19060          $6064.86         $6203.57    $117.81      $256.52
$!
$!
$!                                                                   ------------
$!                                                          TOTAL        $335.49
$!
$!
$!
$!   18/05/2004                                  RESPONSABLE:____________________
$!                                                            GESTION ACADEMIQUE
$!*****************************************************************************
$!
$!** ÉTAPE 1 -Soumettre les ARCHIVES pour le pointage des trim. concernés
$!		- Il faut modifier les trimestres dans les procédures
$!
$  @[ln.__ENV__.sources]PROD_ARCHIVE_A_UN_PNT.COM
$  @[ln.__ENV__.sources]PROD_ARCHIVE_A_UN_PNT_SUP.COM
$!
$!
$!** ÉTAPE 2 -Soumettre la procédure pour initialiser la classification
$!
$  @ [ln.__ENV__.sources]PROD_CLASSIFICATION_CC.SQL
$!
$!
$!** ÉTAPE 3 -Soumettre le RAPPORT pour vérif. et les FICHES
$!		- rapport pour vérification 		   - (GAR_1_5_8_2_CC)
$!		- les FICHES DE RÉTROACTIVITÉ DE CONTRATS  - (GAR_1_5_8_2A_CC)
$!
$ P2 := "tt_t_t1234"
$!
$!****** Détruire les tables temporaires créées par AEF_4_5_3_2  ******
$!****** pour la sélection
$!
$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$ TABLE1 := "drop table  ''P2'_1"
$ TABLE2 := "drop table  ''P2'_2"
$ TABLE3 := "drop table  ''P2'_3"
$ TABLE4 := "drop table  ''P2'_4"
$ TABLE5 := "drop table  ''P2'_5"
$ OPEN/WRITE  PAROUT  PAROUT_2.OUT
$ WRITE PAROUT "''TABLE1'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE2'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE3'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE4'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE5'"
$ WRITE PAROUT "\go\quit"
$ CLOSE PAROUT
$  esql <parout_2.out 'VNODE
$ Purge/keep=3 PAROUT_*.*
$!
$TRAIT_REPORT:
$!============
$ rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$  ereport 'VNODE GAR_1_5_8_2_CC "''rparams'" +t
$ shell filemanager -c -t lpr2pdf -b -i -s gar_1_5_8_2_cc.lis
$ set veri
$!
$ P1 := "GAR_1_5_8_2_CC"
$ P6 := "gar_1_5_8_2_cc"
$ P8 := "g031z"
$ ENVOYEUR := "sigare@uqac.ca"
$ RECEVEUR := "Louise_Lessard@uqac.ca"
$ nojob = F$UNIQUE()
$ COPY GAR_1_5_8_2_CC.LIS 'nojob.mac
$!
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!
$!      table TEMPORAIRE en paramètre 
$!      rapport  par département gar_1_5_8_2a_cc SPÉCIAL
$!
$ rparams="(sess1=\""20041\"",sess2=\""20042\"",t5=\""''P2'_5\"")"
$  ereport 'VNODE GAR_1_5_8_2a_CC "''rparams'" +t
$ SHELL sans-accent GAR_1_5_8_2a_cc.lis
$!
$ TABLE1 := "drop table  ''P2'_1"
$ TABLE2 := "drop table  ''P2'_2"
$ TABLE3 := "drop table  ''P2'_3"
$ TABLE4 := "drop table  ''P2'_4"
$ OPEN/WRITE  PAROUT  PAROUT_2.OUT
$ WRITE PAROUT "''TABLE1'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE2'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE3'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE4'"
$ WRITE PAROUT "\go\quit"
$ CLOSE PAROUT
$  esql <parout_2.out 'VNODE
$ Purge/keep=3 PAROUT_*.*
$!
$write sys$output " "
$write sys$output "** LISTE C.C. qui sont dans 2 départ. **"
$!** LISTE C.C. qui sont dans 2 départ.
$ TABLE1 := -
 "create table ''P2'_1 as select distinct no_emp,no_dept from ''P2'_5"
$ TABLE2 := -
 "create table ''P2'_2 as select no_emp,cpt=count(no_dept) from ''P2'_1"-
 " GROUP BY no_emp
$ TABLE3 := -
 "select e.no_emp,e.nom_emp,e.prenom_emp,nb_dept= t.cpt from ''P2'_2 t, "-
 "employe e where e.no_emp = t.no_emp and t.cpt > 1"
$ OPEN/WRITE  PAROUT  PAROUT_2.OUT
$ WRITE PAROUT "''TABLE1'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE2'"
$ WRITE PAROUT "\go"
$ WRITE PAROUT "''TABLE3'"
$ WRITE PAROUT "\go\quit"
$ CLOSE PAROUT
$  esql <parout_2.out 'VNODE
$ Purge/keep=3 PAROUT_*.*
$!
$FIN:
$!==
$ exit
