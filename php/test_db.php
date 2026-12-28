
<?php

require_once "database.php";

echo "<h2>DATABASE CONNECTED SUCCESSFULLY!</h2>";

echo "<h3>Database Tables:</h3>";

$result = mysqli_query($conn, "SHOW TABLES");

while ($row = mysqli_fetch_array($result)) {
    echo $row[0] . "<br>";
}

?>
