IDENTIFICATION DIVISION.
PROGRAM-ID. gerepile.
ENVIRONMENT DIVISION.
DATA DIVISION.

WORKING-STORAGE SECTION.

	01	pile.
		02	ecran	pic x(6)	occurs 10 times.

	01	indice-haut-pile	pic 99.

LINKAGE SECTION.
	01	l-operation		pic xxxxxx.
	01	l-ecran			pic x(6).
	01	l-flag-pile-vide	pic xxx.

PROCEDURE DIVISION USING l-operation l-ecran l-flag-pile-vide.
000-DEBUT.

	evaluate l-operation
	when "inipil" perform 100-inipil
	when "empile" perform 200-empile
	when "depile" perform 300-depile
	when "lirpil" perform 400-lirpil
	when "modpil" perform 500-modpil
	end-evaluate.
	exit program.

100-inipil.

	move 0 to indice-haut-pile.
	move 'oui' to l-flag-pile-vide.

200-empile.

	add 1 to indice-haut-pile.
	if indice-haut-pile > 30
		move 'ful' to l-flag-pile-vide
	else
		move spaces to ecran (indice-haut-pile)
		move l-ecran to ecran (indice-haut-pile)
		move 'non' to l-flag-pile-vide.

300-depile.

	move 'non' to l-flag-pile-vide.
	if indice-haut-pile > 0
		move ecran (indice-haut-pile) to l-ecran
		subtract 1 from indice-haut-pile
		if indice-haut-pile not > 0
			move 'oui' to l-flag-pile-vide.

400-lirpil.

	move 'oui' to l-flag-pile-vide.
	if indice-haut-pile > 0
		move ecran (indice-haut-pile) to l-ecran
		move 'non' to l-flag-pile-vide.


500-modpil.

	if indice-haut-pile = 3
		move l-ecran to ecran (2).
