*>*****************************************************************************
*>* Modifications:
*>*
*>* 04-02-3003 (F.T) Le code permanent du fichier d'entrée se retrouve au 
*>*	81e caractère (avant c'était au 70e)
*>*****************************************************************************
IDENTIFICATION DIVISION.
PROGRAM-ID. jacques.
INSTALLATION.
DATE-WRITTEN. 12/06/78.
DATE-COMPILED.
ENVIRONMENT	DIVISION.
CONFIGURATION SECTION.
SOURCE-COMPUTER. VAX-VMS.
OBJECT-COMPUTER. VAX-VMS.
INPUT-OUTPUT SECTION.
FILE-CONTROL.
	SELECT infile1 ASSIGN TO EXTERNAL DISK INFILE.
	SELECT outfile ASSIGN TO EXTERNAL DISK "DOSS_SUITE.LIS".
I-O-CONTROL.
DATA DIVISION.
FILE SECTION.
	FD	infile1 LABEL RECORD is omitted DATA RECORD IS inrec1.
	01 inREC1.
	   02  FILLER PIC X(47).
	   02  SUITE PIC X(9).
	   02  FILLER PIC X(25).
	   02  Cd1 pic x(12).
	FD	OUTfile LABEL RECORD is omitted DATA RECORD IS OUTrec.
	01 OUTREC.
	   02  Cd2 pic x(12).
	   02  filler pic x(68).
WORKING-STORAGE SECTION.
	01  ind pic 9 value 0.
	01  W-DAT1.
	    02 W-DAT-AA	PIC XX.
	    02 W-DAT-MM	PIC XX.
	    02 W-DAT-JJ	PIC XX.
	01  ligne-1.
	    02 filler pic x(15) VALUE SPACES.
    02 FILLER PIC X(49) VALUE 'LISTE DES DOSSIERS UNIVERSITAIRES AYANT - SUITE -'.
	    02 filler pic x(8) VALUE SPACES.
	    02 X-DAT1.
		03 W-DAT-JJ	PIC XX.
		03 FILLER PIC X VALUE '/'.
		03 W-DAT-MM	PIC XX.
		03 FILLER PIC X VALUE '/'.
		03 W-DAT-AA	PIC XX.
	01  ligne-2.
	    02 filler pic x(10) VALUE "CODE PERM.".
	    02 FILLER PIC X(70) VALUE SPACES.
PROCEDURE DIVISION.
depart.
    open input infile1 output outfile.
    ACCEPT W-DAT1 FROM DATE.
    MOVE CORR W-DAT1 TO X-DAT1.
    write outrec FROM LIGNE-1.
    MOVE SPACES TO outrec write outrec.
    write outrec FROM LIGNE-2.
    MOVE SPACES TO outrec write outrec.
lire1.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    IF SUITE = '- SUITE -' THEN PERFORM CP THRU CP-EXIT.
    go to LIRE1.
CP.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    MOVE SPACES TO INREC1.
    read infile1 at end go to fin.
    IF CD1 = SPACES 
       read infile1 at end go to fin.
    move spaces to outrec.
    MOVE CD1 TO CD2.
    write outrec.
CP-EXIT. EXIT.
fin. 
    close infile1 outfile.
    stop run.
