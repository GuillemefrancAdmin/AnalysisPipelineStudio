#!/bin/bash

filename=$1
if [ ! -f $filename ]
then
	exit
fi

lines=71
temp=$(mktemp /tmp/uqac/$U_ENV/fold-uqac-XXXXXXX.tmp)

fold -w $lines $filename > $temp

mv $temp $filename

exit 0
