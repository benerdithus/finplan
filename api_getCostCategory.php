
<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "dbconnect.php";

$query = "SELECT * FROM dbxCostCategory ORDER BY CostName ASC";
$result = mysqli_query($conn, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "error" => true,
        "message" => "Gagal mengambil data cost category"
    ]);
    exit;
}

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);
?>
