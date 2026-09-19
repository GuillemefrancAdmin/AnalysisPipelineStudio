$!*****************************************************************************
$!  Procédure SPÉCIALE POUR LA RÉTRO DES CHARGÉS DE COURS 
$!		'trimestre 20202'
$!	
$!   Cette procédure permet d'envoyer des rapports en PDF et les fiches à la
$!   DOCUTEK 
$!
$!   - rapports pour vérification  
$!      GAR_1_5_8_2_CC_20202.rw - liste DE RÉTROACTIVITÉ DE CONTRATS -- GLOBALE --
$!                             tous les contrats sélectionnés
$!    
$!	 	Note: pour 20201 et 20202, pas de contrats exclu. Donc rapport gar_1_5_8_2_CC1_20202 inutile
$!  
$!																GAR_1_5_8_2_CC1_20202.rw -  1- liste DE RÉTROACTIVITÉ DE CONTRATS EXCLUS
$!                              				(cours = '%ENCAD%' ou '%REGR%' ou '%INTEG%' ou '%SEPTIL%')
$!                              				(phase != 'T')
$!                             					 à partir de la table tempor. $t1 (ind_trait='NON')
$!                             					 créée par GAR_1_5_8_2_CC_20202
$!
$!	  Note: pour 20201 et 20202, pas de contrats à calculer manuellement. Donc rapport gar_1_5_8_2_CC2_20202 inutile
$!
$!																GAR_1_5_8_2_CC2_20202.rw -  2- liste DE RÉTROACTIVITÉ DE CONTRATS 
$!        	                   						à calculer manuellement
$!			      														(les trim. autres que '20061','20071','20081'
$!																				avec les dates comprises entre le 1 janv. et
$!																				le 1 avril)
$!			      														(les montants d'ajustement <= 0) 
$!		            										 à partir de la table tempor. $t1 (ind_trait='MAN')
$!        	             							créer par GAR_1_5_8_2_CC
$!
$!      GAR_1_5_8_2_CC3_20202.rw -  3- liste DE RÉTROACTIVITÉ DE CONTRATS 
$!                                qui ont des fiches
$!                             à partir de la table tempor. $t1 (ind_trait='OUI')
$!                             créer par GAR_1_5_8_2_CC_20202
$!      GAR_1_5_8_2_cc4_20202 -  2- liste DE RÉTROACTIVITÉ DE CONTRATS 
$!				qui ont des fiches
$!				trié PAR  NOM ET PRÉNOM
$!				pour les contracté-maladie et
$!					contracté-maternité 
$!                      à partir de la table tempor. $t1 (ind_trait='OUI')
$!                         créée par GAR_1_5_8_2_CC_20202
$!			GAR_1_5_8_2a_CC_20202.rw - FICHES DE RÉTROACTIVITÉ DE CONTRATS 
$!       		     à partir de la table tempor. $t5 (ind_trait='OUI')
$!                           créer par GAR_1_5_8_2_CC_20202
$!
$!        prendre une copie dans BCK_RETRO_CC_20202
$!			de la table des rétros 'tt_retro_cc'
$!        paramètre: 	trimestre de début
$!      		trimestre de fin
$!  	  impression sur la DOCUTEK --> je l'ai mis en commentaire
$! 	  @[ln.__ENV__.sources]bon_commande ""gar_1_5_4_1"" ""gar_1_5_4_1"" ""1"" ""1"" ""D"" 
$!	
$!*****************************************************************************
$! EXEMPLE DE fiches:
$!
$! UNIVERSITÉ DU QUÉBEC À CHICOUTIMI                                        A60375
$!
$!
$!
$!
$!                       FICHE DE RÉTROACTIVITÉ DE CONTRATS
$!
$!                  POUR LES TRIMESTRES DES ANNÉES 2007 ET 2008
$!
$!
$!
$! MATRICULE     : A60375
$!
$! NOM           : ALBANESE             NATHALIE
$!
$! DÉPARTEMENT   : SCIENCES ECONOMIQUES ET ADM.
$!
$!            ********************************************************
$!
$!
$!                        -- CALCUL DE LA RÉTROACTIVITÉ --
$!
$!
$! TRIMESTRE CLASS.   NO         HONORAIRE        HONORAIRE     RAJUSTEMENT
$!                  CONTRAT        VERSÉ           RAJUSTÉ      
$!                            (incluant férié   (selon class.) 
$!                                et rétro)
$!
$! HIV-2007   B01   23363         $6683.44           $97.50        $97.50
$!
$! HIV-2008   B01   25260         $6888.52          $100.69       $102.14
$!
$!
$!                                                           ------------
$!                                                     TOTAL      $199.64
$!
$!
$!
$!
$!
$! 26/03/2008                        RESPONSABLE:_________________________________
$!
$!                                               DÉCANAT DES AFFAIRES DÉPARTEMENTALES
$!
$!*****************************************************************************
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
$set verify
$ P2 := "tt_t_test_sam_retro"
$ P8 := "g031z"
$ ENVOYEUR := "sigare@uqac.ca"
$ RECEVEUR := "aduchesn@uqac.ca"
$if "''PRODUCTION'" .eqs. "true"
$then
$ RECEVEUR := "aduchesn@uqac.ca"
$endif
$!
$!****** Détruire les tables temporaires 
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
$!
$TRAIT_REPORT:
$!============
$!=====Liste des contrats complète  xxxxxxxxxxxxxxxxxxxxxxxxx
$ rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$  ereport 'VNODE GAR_1_5_8_2_CC_20202 "''rparams'" +t
$ set veri
$!
$ P1 := "GAR_1_5_8_2_CC_20202"
$ P6 := "gar_1_5_8_2_cc_20202"
$ nojob = F$UNIQUE()
$ COPY GAR_1_5_8_2_CC_20202.LIS 'nojob.mac
$!
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!
$!=====Liste des contrats enlevés  - inutile en 20201-20202
$! SHELL touch GAR_1_5_8_2_CC1_20202.LIS
$! rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$!  ereport 'VNODE GAR_1_5_8_2_CC1_20202 "''rparams'" +t
$! set veri
$!
$! P1 := "GAR_1_5_8_2_CC1_20202"
$! P6 := "gar_1_5_8_2_cc1_20202"
$! nojob = F$UNIQUE()
$! COPY GAR_1_5_8_2_CC1_20202.LIS 'nojob.mac
$!
$!set noon
$!delete 'p6.pdf;*
$! set on
$!   SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!=====Liste des contrats à calculer manuellement - inutile en 20201-20202
$! SHELL touch GAR_1_5_8_2_CC2_20202.LIS
$! rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$!  ereport 'VNODE GAR_1_5_8_2_CC2_20202 "''rparams'" +t
$! set veri
$!
$! P1 := "GAR_1_5_8_2_CC2_20202"
$! P6 := "gar_1_5_8_2_cc2_20202"
$! nojob = F$UNIQUE()
$! COPY GAR_1_5_8_2_CC2_20202.LIS 'nojob.mac
$!
$!set noon
$!delete 'p6.pdf;*
$!set on
$! SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!=====Liste des contrats qui sont sur les fiches
$ SHELL touch GAR_1_5_8_2_CC3_20202.LIS
$ rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$  ereport 'VNODE GAR_1_5_8_2_CC3_20202 "''rparams'" +t
$ set veri
$!
$ P1 := "GAR_1_5_8_2_CC3_20202"
$ P6 := "gar_1_5_8_2_cc3_20202"
$ nojob = F$UNIQUE()
$ COPY GAR_1_5_8_2_CC3_20202.LIS 'nojob.mac
$!
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!=====Liste des contrats qui etat_cours = 4 ou 5
$ rparams="(t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"",t4=\""''P2'_4\"",t5=\""''P2'_5\"", t6=\""''P2'_6\"")"
$ SHELL touch GAR_1_5_8_2_CC4_20202.LIS
$  ereport 'VNODE GAR_1_5_8_2_CC4_20202 "''rparams'" +t
$ set veri
$!
$ P1 := "GAR_1_5_8_2_CC4_20202"
$ P6 := "gar_1_5_8_2_cc4_20202"
$ nojob = F$UNIQUE()
$ COPY GAR_1_5_8_2_CC4_20202.LIS 'nojob.mac
$!
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!===== les fiches
$!      paramètre: 	trimestre de début
$!      		trimestre de fin
$!
$ SHELL touch GAR_1_5_8_2a_CC_20202.LIS
$ rparams="(t5=\""''P2'_5\"")"
$  ereport 'VNODE GAR_1_5_8_2a_CC_20202 "''rparams'" +t
$! run [ln.__ENV__.lib]vax_ss_accent GAR_1_5_8_2a_cc_20202.lis                                                              
$ nojob = F$UNIQUE()
$ P1 := "GAR_1_5_8_2a_CC_20202"
$ P6 := "gar_1_5_8_2a_cc_20202"
$ COPY GAR_1_5_8_2a_CC_20202.LIS 'nojob.mac
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60p -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!====fiches
$ RENAME /NEW_VERSION GAR_1_5_8_2a_cc_20202.lis  GAR_1_5_4_1.lis
$@[ln.__ENV__.sources]bon_commande ""gar_1_5_4_1"" ""gar_1_5_4_1"" ""1"" ""1"" ""M"" """" ""s20tremb@uqac.ca""
$!
$! TABLE1 := "drop table  ''P2'_1"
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
$! TABLE1 := "create table ''P2'_1 as select distinct no_emp,no_dept from ''P2'_5"
$! TABLE2 := "create table ''P2'_2 as select no_emp,cpt=count(no_dept) from ''P2'_1" " GROUP BY no_emp
$! TABLE3 := "select e.no_emp,e.nom_emp,e.prenom_emp,nb_dept= t.cpt from ''P2'_2 t, " "employe e where e.no_emp = t.no_emp and t.cpt > 1"
$! OPEN/WRITE  PAROUT  PAROUT_2.OUT
$! WRITE PAROUT "''TABLE1'"
$! WRITE PAROUT "\go"
$! WRITE PAROUT "''TABLE2'"
$! WRITE PAROUT "\go"
$! WRITE PAROUT "''TABLE3'"
$! WRITE PAROUT "\go\quit"
$! CLOSE PAROUT
$!  esql <parout_2.out 'VNODE
$! Purge/keep=3 PAROUT_*.*
$!
$FIN:
$!==
$ exit
$!
$!
$!
$			exit
$!
$!
$!