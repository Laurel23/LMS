<?php

  $db=mysqli_connect("localhost","root","","library_db");  /* server name, username, password, database name */

 if(!$db)
 {
 	die("connection failed: " . mysqli_connect_error());
 }

 // Removed echo statement to avoid unwanted output

?>
