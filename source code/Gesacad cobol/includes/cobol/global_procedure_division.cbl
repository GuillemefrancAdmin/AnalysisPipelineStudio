
	ACCEPT username FROM ENVIRONMENT "ING_USAGER".
	ACCEPT node FROM ENVIRONMENT "ING_NODE".
	ACCEPT production FROM ENVIRONMENT "U_PRODUCTION".
	
	string "-u" delimited by size,
			username delimited by space
			into userflag
	
	string node delimited by space,
		   "::__DATABASE__" delimited by size
			into vnode
