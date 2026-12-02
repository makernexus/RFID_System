<?php

// Return a JSON list of the clientIDs of everyone who is checked in today.
//
// Creative Commons: Attribution/Share Alike/Non Commercial (cc) 2019 Maker Nexus
// By Jim Schrempp
// 20261202 changed from an HTML page to a JSON list of clientIDs, cached for 15 minutes

include 'kiosk_auth_check.php';
include 'commonfunctions.php';

header('Content-Type: application/json');

$today = new DateTime();
$today->setTimeZone(new DateTimeZone("America/Los_Angeles"));

// Check if we have a cached file and if it is less than 15 minutes old
$cacheFilename = "rfidcurrentcheckinsJSON.cache";
$cacheTime = 900;  // 15 minutes

$json = checkCachedFile($cacheFilename, $cacheTime);
if ($json != "") {
    echo $json;
    return;
}

// Get the config info
$ini_array = parse_ini_file("rfidconfig.ini", true);
$dbUser = $ini_array["SQL_DB"]["readOnlyUser"];
$dbPassword = $ini_array["SQL_DB"]["readOnlyPassword"];
$dbName = $ini_array["SQL_DB"]["dataBaseName"];

$con = mysqli_connect("localhost",$dbUser,$dbPassword,$dbName);

// Check connection
if (mysqli_connect_errno()) {
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
    exit();
}

$selectSQL =
    "CALL sp_checkedInDisplay('" . date_format($today, "Ymd") . "');" ;

$result = mysqli_query($con, $selectSQL);

// The stored procedure returns one row per station tap, so collect the unique clientIDs
$clientIDs = array();
if ($result && mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        $clientIDs[] = $row["clientID"];
    }
}

mysqli_close($con);

$json = json_encode(array_values(array_unique($clientIDs)));

updateCachedFile($cacheFilename, $json);

echo $json;

return;

?>
