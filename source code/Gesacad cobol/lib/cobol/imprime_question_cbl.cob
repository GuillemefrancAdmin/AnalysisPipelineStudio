*>*****************************************************************************
*>Point d'entree COBOL 

IDENTIFICATION DIVISION.
PROGRAM-ID. imprime_question_cbl.

DATA DIVISION.
WORKING-STORAGE SECTION.
	01 ws_no_message PIC X(4) VALUE SPACES.
LINKAGE SECTION.
	01 no_message PIC 9(4) COMP.
	01 w_message  PIC X(150).
	
PROCEDURE DIVISION USING no_message, w_message.
	MOVE no_message TO ws_no_message.
	CALL "imprime_question" USING ws_no_message, w_message.
