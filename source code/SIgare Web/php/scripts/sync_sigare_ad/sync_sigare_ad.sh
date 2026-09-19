#!/bin/sh
source /etc/profile
date
cd $U_SOURCES/web/scripts/sync_sigare_ad/
/usr/bin/php $U_SOURCES/web/scripts/sync_sigare_ad/sync_sigare_ad.php
