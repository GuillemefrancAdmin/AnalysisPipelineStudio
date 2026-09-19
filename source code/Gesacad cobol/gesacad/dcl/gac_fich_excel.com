$!****************************************************************************
$!  Procédure qui sert à produire
$!		- un fichier EXCEL
$!****************************************************************************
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
$ nojob = F$UNIQUE()
$ set verif
$!
$!======= PARAMÈTRES=======
/*009*/
$ nom_rapport := "gar_2_4_8b"
$ sess2 := "20013"
$ table1 := "tt_t_997905050"
$ table2 := "tt_t_997905050"
$ impres := "M"
$ ENVOYEUR := "  "
$ RECEVEUR := " "
$ code_usager := "g031g"
/**/
$!
$ rparams="(s2=\""''sess2'\"", t1=\""''table1'\"",t2=\""''table1'2\"", t3=\""''table1'3\"",t4=\""''table1'4\"",t5=\""''table1'5\"")"
$  ereport 'VNODE 'nom_rapport "''rparams'" +t -d
$!
$!==== CRÉER UN FICHIER 'EXCEL' ====
$ P1 := 'nom_rapport
$ P6 := 'nom_rapport
$ p8 := 'code_usager
$!
$ copy 'p1.lis 'p6.XLS
$!
$ SHELL filemanager -s -i -b 'p6.XLS
$!
$  purge/keep=5 'nom_rapport.*, *.xls
$!
$DETRUIRE_TABLE:
$!=============
$ TRAIT0 := "drop table ''table2';"
$ TRAIT1 := "drop table ''table1';"
$ OPEN/WRITE  PAROUT  PAROUT_3.OUT
$ WRITE PAROUT "''TRAIT0'"
$ WRITE PAROUT "''TRAIT1'"
$ WRITE PAROUT "\go\quit"
$ CLOSE PAROUT
$  esql <parout_3.out 'VNODE
$!
$!
$FIN:
$!=============
$ set noverif
$ exit
