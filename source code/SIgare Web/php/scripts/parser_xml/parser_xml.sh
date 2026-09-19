#!/bin/sh
source /etc/profile
date
cd $U_SOURCES/web/scripts/parser_xml/
/usr/bin/php $U_SOURCES/web/scripts/parser_xml/maj_ariane.php
/usr/bin/php $U_SOURCES/web/scripts/parser_xml/maj_socrate.php
