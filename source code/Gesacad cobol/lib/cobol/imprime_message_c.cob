*>******************************************************************************
*>Point d'entree C 

IDENTIFICATION DIVISION.
PROGRAM-ID. imprime_message_c.

DATA DIVISION.
WORKING-STORAGE SECTION.
	01 ws_no_message PIC X(4) VALUE SPACES.
LINKAGE SECTION.
	01 no_message BINARY-SHORT SIGNED.
	
PROCEDURE DIVISION USING BY VALUE no_message.
	MOVE no_message TO ws_no_message.
	CALL "imprime_message" USING ws_no_message.
