$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$ set verify
$ P2 := "tt_t_t1234"
$!
$!****** Détruire les tables temporaires créées par AEF_4_5_3_2  ******
$!****** pour la sélection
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
$!
$!==== FICHES STANDARDS ===========
$ rparams="(sessions= \""1 AVRIL 2006\"", t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"")"
$  ereport 'VNODE gar_1_5_8_1_sp "''rparams'" +T
$!
$! ENVOYEUR = "sigare@uqac.ca"
$! RECEVEUR = "louise_lessard@uqac.ca"
$! RECEVEUR = "sigare@uqac.ca"
$ RECEVEUR = "sigare@uqac.ca"
$ P1= "gar_1_5_8_1_sp"
$!
$       nojob = F$UNIQUE()
$ delete 'P1.pdf;*
$	set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P1.pdf -s -i -b 'nojob.mac
$!
$!=== DOCUTECH ==========
$ COPY 'P1.LIS  GAR_1_5_4_1.lis                                       
$ @[ln.__ENV__.sources]bon_commande "gar_1_5_4_1" "gar_1_5_4_1" "1" "1" "D"                      
$!
$!
$!==== FICHES NON STANDARDS ===========
$ rparams="(sessions= \""1 AVRIL 2006\"", t1=\""''P2'_1\"",t2=\""''P2'_2\"",t3=\""''P2'_3\"")"
$  ereport 'VNODE gar_1_5_8_1_spa "''rparams'" +T
$ P1= "gar_1_5_8_1_spa"
$!
$! RECEVEUR = "louise_lessard@uqac.ca"
$! RECEVEUR = "sigare@uqac.ca"
$ RECEVEUR = "sigare@uqac.ca"
$!
$       nojob = F$UNIQUE()
$ delete 'P1.pdf;*
$	set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P1.pdf -s -i -b 'nojob.mac
$!
$!=== DOCUTECH ==========
$ COPY 'P1.LIS  GAR_1_5_4_1.lis                                       
$ @[ln.__ENV__.sources]bon_commande "gar_1_5_4_1" "gar_1_5_4_1" "1" "1" "D"                      
