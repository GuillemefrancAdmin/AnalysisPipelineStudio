<?php

/*
MODIFICATION : 
NP-2012-04-02 : Connexion à Mysql
DS-2010-12-08 : Bug, Mettre en quote('') le no_dept, puisque le no_dept peut être considérer comme du numérique(1,2,...) ou alphabétique(N,F, E...).
*/

class stattab {

var $rowfield;
var $columnfield;
var $stattable;
var $flag_lien;
var $stattitre;

// Constructor if u have username and password
function stattab($row_field,$column_field,$stat_table,$flag_lien,$stattitre)
{
	//("no_dept","no_session",$tab_temp1,"","Nombre d'enseignants assignés (par département)");
	$this->rowfield=$row_field;
	$this->columnfield=$column_field;
	$this->stattable=$stat_table;
	$this->flag_lien=$flag_lien;
	$this->stattitre=$stattitre;
}


function show($base = "sigare")
{

global $sigare;

$typebd = $$base->getBdType();
if($typebd == "mysql")$this->flag_lien = ""; //forcer pas de lien quand MySql

	$sqlrow="SELECT  distinct ".($typebd == "mysql" ? "$this->rowfield as row1" : "row1 = $this->rowfield")." from $this->stattable";
	$sqlcolumn="SELECT distinct ".($typebd == "mysql" ? "$this->columnfield as column1" : "column1 = $this->columnfield")." from $this->stattable";
	if (trim($this->columnfield) != "" and trim($this->rowfield) != "")
		$sqlelement="SELECT ".($typebd == "mysql" ? "count(*) as statvalue" : "statvalue = count(*)")." , $this->rowfield,$this->columnfield from $this->stattable group by $this->rowfield,$this->columnfield";
	elseif (trim($this->rowfield) != "")
		$sqlelement="SELECT ".($typebd == "mysql" ? "count(*) as statvalue" : "statvalue = count(*)")." , $this->rowfield from $this->stattable group by $this->rowfield";
	elseif (trim($this->columnfield) != "")
		$sqlelement="SELECT ".($typebd == "mysql" ? "count(*) as statvalue" : "statvalue = count(*)")." , $this->columnfield from $this->stattable group by $this->columnfield";
	else
		$sqlelement="SELECT ".($typebd == "mysql" ? "count(*) as statvalue" : "statvalue = count(*)")." from $this->stattable";
	
	if (trim($this->rowfield) != "")
	{	
		$i=0;
		$$base->executeSql($sqlrow);
		while ($$base->recordSuivant()) 
		{
			$row[$i] = $$base->Record["row1"];
			$i++;
		}
	}
	
	if (trim($this->columnfield) != "")
	{
		$i=0;
		$$base->executeSql($sqlcolumn);
		while ($$base->recordSuivant()) 
		{
			$column[$i] = $$base->Record["column1"];
			$i++;
		}
	}
	
	
	$$base->executeSql($sqlelement);	
	while ($$base->recordSuivant()) 
	{
		if (trim($this->columnfield) != "" and trim($this->rowfield) != "")
			$element[$$base->Record[$this->rowfield]][$$base->Record[$this->columnfield]]=$$base->Record["statvalue"];
		elseif (trim($this->rowfield) != "")
			$element[$$base->Record[$this->rowfield]]=$$base->Record["statvalue"];
		elseif (trim($this->columnfield) != "")
			$element[$$base->Record[$this->columnfield]]=$$base->Record["statvalue"];
		else
			$ttotal=$$base->Record["statvalue"];
	}	

	$nom_table = '';
	if (trim($this->columnfield) != "")
	{
		$sqltabledesc="SELECT nom_table from table_cles where nom_cle = '" . $this->columnfield . "' and nom_cle not in ('no_session')";
		$$base->executeSql($sqltabledesc);	
		while ($$base->recordSuivant()) 
		{
			$nom_table = $$base->Record["nom_table"];
		}
	}
	
	$nom_descCol = '';
	if ($nom_table != '' && $typebd != "mysql")
	{
		$sqlnomdesc = "SELECT column_name from iicolumns where table_name = '$nom_table' and column_sequence = 2";
		$$base->executeSql($sqlnomdesc);	
		while ($$base->recordSuivant()) 
		{
			$nom_descCol = $$base->Record["column_name"];
		}
		if ($nom_descCol != '')
		{
			$sqldesc = "SELECT code = " . $this->columnfield . ", desc = $nom_descCol from $nom_table";
			$$base->executeSql($sqldesc);
			while ($$base->recordSuivant()) 
			{
				$code = $$base->Record["code"];
				$descCol[$code] = $$base->Record["desc"];
			}
		}
	}
	
	
	
	
	$nom_table = '';
	if (trim($this->rowfield) != "")
	{
		$sqltabledesc="SELECT nom_table from table_cles where nom_cle = '" . $this->rowfield . "' and nom_cle not in ('no_session')";
		$$base->executeSql($sqltabledesc);	
		while ($$base->recordSuivant()) 
		{
			$nom_table = $$base->Record["nom_table"];
		}
	}
	
	$nom_descLigne = '';
	if ($nom_table != '' && $typebd != "mysql")
	{
		$sqlnomdesc = "SELECT column_name from iicolumns where table_name = '$nom_table' and column_sequence = 2";
		$$base->executeSql($sqlnomdesc);	
		while ($$base->recordSuivant()) 
		{
			$nom_descLigne = $$base->Record["column_name"];
		}
		if ($nom_descLigne != '')
		{
			$sqldesc = "SELECT code = " . $this->rowfield . ", desc = $nom_descLigne from $nom_table";
			$$base->executeSql($sqldesc);
			while ($$base->recordSuivant()) 
			{
				$code = $$base->Record["code"];
				$descLigne[$code] = $$base->Record["desc"];
			}
		
		}	
	}
	
	$titre = $this->rowfield;
	if (isset($descLigne))
	{
		$sql = "select alias from table_cles_alias where nom_colonne = '$nom_descLigne'";
	}
	elseif (isset($descCol))
	{
		$sql = "select alias from table_cles_alias where nom_colonne = '$this->rowfield'";
	}
	else
		$sql = "";
	
	if ($sql != "")
	{
		$$base->executeSql($sql);
		while ($$base->recordSuivant()) 
		{
			$nom_descLigne = $$base->Record["alias"];
			$titre = $nom_descLigne;
		}
	}

	
	$titre_suite = "/$this->columnfield";
	if (trim($this->columnfield) != "")
	{
		if (isset($descCol))
		{
			$sql = "select alias from table_cles_alias where nom_colonne = '$nom_descCol'";
		}
		else
		{
			$sql = "select alias from table_cles_alias where nom_colonne = '$this->columnfield'";
		}
		$$base->executeSql($sql);
		while ($$base->recordSuivant()) 
		{
			$nom_descCol = $$base->Record["alias"];
			$titre_suite = "/$nom_descCol";
		}
	}

	if (trim($this->stattitre) == "") $this->stattitre = "&nbsp;";
	echo "<font face=arial><table border=1>
	<tr>
	    <td colspan=" . (count($column)+2) . "> <b>" . $this->stattitre . "</b>
	</tr>
	<tr>
	    <td><b><font size=-1>" . $titre . $titre_suite. "</td>";
	
	for ($n=0;$n<=(count($column)-1);$n++){
		$col = $column[$n];
		if (isset($descCol[$col])) $col = $descCol[$col];
		if (trim($col) == '') $col = '&nbsp;';
		echo "<td><b><font size=-1>". $col ."</font></b></td>";
	}
	echo "<td><b><font size=-1>Total</font></b></td></tr>";

	$this->stattitre = addcslashes($this->stattitre,"'");

	if (trim($this->rowfield) != "")
	{
		for ($m=0;$m<=(count($row)-1);$m++)
		{
			echo "<tr>";
			$tot=0;
			
			if (trim($this->columnfield) != "")
			{
				for ($n=0;$n<=(count($column)-1);$n++)
				{
					if($n==0)
					{
						$ligne = $row[$m];
						if (isset($descLigne[$ligne])) $ligne = $descLigne[$ligne];
						if (trim($ligne) == '') $ligne = '&nbsp;';
						echo "<td><b><font size=-1>".$ligne."</font></b></td>";
					}
			
					if(isset($element[$row[$m]][$column[$n]]))
					{
					   	 	echo "<td>";
					   	 	if ($this->flag_lien == 'L')
					   	 	{
					   	 		echo '<A HREF="javascript:fenetre(\'table_sigare.html?menu=false&tables='. $this->stattable . '&vars=*&tri=1&var_tri=*&crois=' . $this->rowfield . '=';
					   	 		echo (trim($row[$m])=='')?"\'\'":"\'".$row[$m]."\'"; //DS-2010-12-08 Ajout  : "\'" 
					   	 		echo ' and ' . $this->columnfield . '=';
					   	 		echo (trim($column[$n])=='')?"\'\'":$column[$n];
					   	 		echo '&titre=' . $this->stattitre . '<br>Critères: ' .$this->rowfield . '=';
					   	 		echo (trim($row[$m])=='')?"\'\'":$row[$m];
					   	 		echo ' et ' . $this->columnfield . '=';
					   	 		echo (trim($column[$n])=='')?"\'\'":$column[$n];
					   	 		echo '\')">';
							}
					   	 	echo (trim($element[$row[$m]][$column[$n]])=='')?"&nbsp;":$element[$row[$m]][$column[$n]];
					   	 	if ($this->flag_lien == 'L') echo '</A>';
					   	 	echo "</td>";
					  	 	$total[$n]=$total[$n] + $element[$row[$m]][$column[$n]];
					  	 	$ttotal=$ttotal+$element[$row[$m]][$column[$n]];
					  	 	$tot=$tot+$element[$row[$m]][$column[$n]];
					 }
				  	else
				    		echo "<td>0</td>";
				}
				
				echo "<td><b><font size=-1>";
				if ($this->flag_lien == 'L') 
				{
					echo '<A HREF="javascript:fenetre(\'table_sigare.html?menu=false&tables='. $this->stattable . '&vars=*&tri=1&var_tri=*&crois=' . $this->rowfield . '=';
					echo (trim($row[$m])=='')?"\'\'":"\'".$row[$m]."\'"; //DS-2010-12-08 Ajout  : "\'" 
					echo '&titre=' . $this->stattitre . '<br>Critères: ' .$this->rowfield . '=';
					echo (trim($row[$m])=='')?"\'\'":$row[$m]; 
					echo '\')">';
				}
				echo $tot;
		   	 	if ($this->flag_lien == 'L') echo '</A>';
				echo "</font></b></td>";
			
			}
			else
			{
				$ligne = $row[$m];
				if (isset($descLigne[$ligne])) $ligne = $descLigne[$ligne];
				if (trim($ligne)=='') $ligne = "&nbsp;";
				echo "<td><b><font size=-1>".$ligne."</font></b></td>";
	
			
				if(isset($element[$row[$m]]))
				{
					echo "<td>";
					if ($this->flag_lien == 'L')
					{
						echo '<A HREF="javascript:fenetre(\'table_sigare.html?menu=false&tables='. $this->stattable . '&vars=*&tri=1&var_tri=*&crois=' . $this->rowfield . '=';
						echo (trim($row[$m])=='')?"\'\'":$row[$m]; 
						echo '&titre=' . $this->stattitre . '<br>Critères: ' .$this->rowfield . '=';
						echo (trim($row[$m])=='')?"\'\'":$row[$m]; 
						echo '\')">';
					}
					echo (trim($element[$row[$m]])=='')?"&nbsp;":$element[$row[$m]];
					if ($this->flag_lien == 'L') echo '</A>';
					echo "</td>";
					$total[$n]=$total[$n] + $element[$row[$m]];
					$ttotal=$ttotal+$element[$row[$m]];
					$tot=$tot+$element[$row[$m]];
				}
				else
				    	echo "<td>0</td>";
				
				
			}
			
			
			echo "</tr>\n";
		
		}
	
	}
	else /* donc rowfield = blanc */
	{
			$tot=0;
			
			if (trim($this->columnfield) != "")
			{
				for ($n=0;$n<=(count($column)-1);$n++)
				{

					if(isset($element[$column[$n]]))
					{
					  	 	$total[$n]=$total[$n] + $element[$column[$n]];
					  	 	$ttotal=$ttotal+$element[$column[$n]];
					  	 	$tot=$tot+$element[$column[$n]];
					 }
				}
			
			}
	
	}
	

	echo "<td><b><font size=-1>Total</font></b></td>";
	
	
	
	if(trim($this->columnfield) != "")
	{
		for ($n=0;$n<=(count($column)-1);$n++){
			echo "<td><b><font size=-1>";
			if ($this->flag_lien == 'L') 			
			{
				echo '<A HREF="javascript:fenetre(\'table_sigare.html?menu=false&tables='. $this->stattable . '&vars=*&tri=1&var_tri=*&crois=' . $this->columnfield . '=';
				echo (trim($column[$n])=='')?"\'\'":$column[$n];
				echo '&titre=' . $this->stattitre . '<br>Critères: ' . $this->columnfield . '=';
				echo (trim($column[$n])=='')?"\'\'":$column[$n];
				echo '\')">';
			}
			echo $total[$n];
	   	 	if ($this->flag_lien == 'L') echo '</A>';
			echo "</font></b></td>";
		}
	}
	echo "<td><b><font size=-1>";
	if ($this->flag_lien == 'L') 
		echo '<A HREF="javascript:fenetre(\'table_sigare.html?menu=false&tables='. $this->stattable . '&vars=*&tri=1&var_tri=*&crois=1=1&titre=' . $this->stattitre . '\')">';	
	echo $ttotal;
   	if ($this->flag_lien == 'L') echo '</A>';
	echo "</font></b></td>";
	echo "</table>";
	
	
// End of method	
}


// End of Class
}



?>