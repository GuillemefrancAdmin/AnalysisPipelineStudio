$!  !-----------------------------------------------------------!
$!  !PROCEDURE INTERMEDIAIRE POUR LA TRANSMISSION DES PARAMETRES!
$!  !-----------------------------------------------------------!
$!
$ OPEN/WRITE PAROUT param.out
$ WRITE PAROUT "''P1'''P2'''P3'"
$ CLOSE PAROUT
