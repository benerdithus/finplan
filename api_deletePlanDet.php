<?php
header("Content-Type: application/json");
require_once "dbconnect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DocRefID = $_POST['DocRefID'] ?? '';
$IdxNo    = $_POST['IdxNo']    ?? '';

if ($DocRefID === '' || $IdxNo === '') {
    echo json_encode([
        "status" => "failed",
        "message" => "Parameter tidak lengkap!"
    ]);
    exit;
}

try {

    // Mulai transaction
    $conn->begin_transaction();

    // Lock header transaksi
    $cek = $conn->prepare("
        SELECT DocRefID 
        FROM dbtplanhed 
        WHERE DocRefID = ?
        FOR UPDATE
    ");

    $cek->bind_param("s", $DocRefID);
    $cek->execute();

    if ($cek->get_result()->num_rows == 0) {
        throw new Exception("DocRefID tidak ditemukan!");
    }

    $cek->close();

    // Hapus detail berdasarkan DocRefID dan IdxNo
    $stmt = $conn->prepare("
        DELETE FROM dbtplandet 
        WHERE DocRefID = ? 
        AND IdxNo = ?
    ");

    $stmt->bind_param("ss", $DocRefID, $IdxNo);
    $stmt->execute();

    if ($stmt->affected_rows == 0) {
        throw new Exception("Detail tidak ditemukan!");
    }

    $stmt->close();

    // Ambil seluruh detail yang masih tersisa
    $stmtDetail = $conn->prepare("
        SELECT IdxNo, IdxDet
        FROM dbtplandet
        WHERE DocRefID = ?
        ORDER BY IdxDet ASC, IdxNo ASC
    ");

    $stmtDetail->bind_param("s", $DocRefID);
    $stmtDetail->execute();

    $result = $stmtDetail->get_result();

    // Prepare query reindex
    $stmtReindex = $conn->prepare("
        UPDATE dbtplandet
        SET IdxDet = ?
        WHERE DocRefID = ?
        AND IdxNo = ?
    ");

    $NewIdxDet = 0;

    // Penomoran ulang IdxDet
    while ($row = $result->fetch_assoc()) {

        $NewIdxDet++;

        if ((int)$row['IdxDet'] !== $NewIdxDet) {

            $CurrentIdxNo = $row['IdxNo'];

            $stmtReindex->bind_param(
                "iss",
                $NewIdxDet,
                $DocRefID,
                $CurrentIdxNo
            );

            $stmtReindex->execute();
        }
    }

    $stmtDetail->close();
    $stmtReindex->close();

    // Simpan seluruh perubahan
    $conn->commit();

    echo json_encode([
        "status" => "success"
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    error_log($e->getMessage());

    echo json_encode([
        "status" => "failed"
    ]);
}
?>