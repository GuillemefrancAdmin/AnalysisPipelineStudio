#!/bin/sh
source /etc/profile
date
cd $U_SOURCES/web/scripts/factures/
/usr/bin/php $U_SOURCES/web/scripts/factures/releves_facture.php -d -p
