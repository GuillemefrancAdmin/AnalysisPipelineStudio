$ set verify
$!
$
$ f_no_session=P1
$ f_epuration=P2
$ f_courriel=P3
$
$ submit -
  /parameters=('f_no_session','f_epuration','f_courriel') -
  [ln.__ENV__.sources]gac_2_4_1.com
