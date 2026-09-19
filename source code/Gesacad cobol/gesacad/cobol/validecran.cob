IDENTIFICATION DIVISION.
PROGRAM-ID. validecran initial.
ENVIRONMENT DIVISION.
DATA DIVISION.
WORKING-STORAGE SECTION.

	01  tab-ecran.
	    02  filler pic x(6) value '1_1   '.
	    02  filler pic x(6) value '1_2   '.
	    02  filler pic x(6) value '1_3   '.
	    02  filler pic x(6) value '1_3_1 '.
	    02  filler pic x(6) value '1_4   '.
	    02  filler pic x(6) value '2_2   '.
	    02  filler pic x(6) value '2_3   '.
	    02  filler pic x(6) value '2_4_1 '.
	    02  filler pic x(6) value '2_5   '.
	    02  filler pic x(6) value '3_1   '.
	    02  filler pic x(6) value '3_2   '.
	    02  filler pic x(6) value '4_1   '.
	    02  filler pic x(6) value '4_2   '.
	    02  filler pic x(6) value '4_3   '.
	    02  filler pic x(6) value '7_1   '.
	    02  filler pic x(6) value '8_1   '.
	    02  filler pic x(6) value '8_3   '.

	01  tab-ecran-red redefines tab-ecran.
	    02  ecran pic x(6) occurs 17 times indexed by ind-ecran.


LINKAGE SECTION.
	01	l-ecran pic x(6).
	01	l-flag-valide pic xxx.

PROCEDURE DIVISION USING l-ecran l-flag-valide.

TIMESTAMP SECTION.
	call "SYSTEM" USING "/ln/current/bin/system/timestamp.sh validecran.cob".
END-TIMESTAMP.



10_DEBUT.
	set ind-ecran to 1.
	move 'non' to l-flag-valide.
	search ecran
	when ecran (ind-ecran) = l-ecran
		move 'oui' to l-flag-valide
	end-search.
	exit program.
