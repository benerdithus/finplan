<?php
require_once "dbconnect.php";

$DocRefID = $_POST['DocRefID'];
$UpdateDate = $_POST['UpdateDate'];

$query = "UPDATE dbtplanhed 
          SET UpdateDate = '$UpdateDate'
          WHERE DocRefID = '$DocRefID'";

if (mysqli_query($conn, $query)) {
    echo json_encode([
        "status" => "success",
        "message" => "UpdateDate berhasil diupdated"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => mysqli_error($conn)
    ]);
}
