<?php
header("Content-Type: application/json");
require_once "dbconnect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DocRefID   = $_POST['DocRefID']   ?? '';
$IdxNo      = $_POST['IdxNo']      ?? '';
$CostName   = $_POST['CostName']   ?? '';
$CategoryID = $_POST['CategoryID'] ?? '';
$Amount     = $_POST['Amount']     ?? 0;

if ($DocRefID === '' || $IdxNo === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Parameter tidak lengkap!"
    ]);
    exit;
}

try {

    // Mulai transaction
    $conn->begin_transaction();

    // Cek dan lock header transaksi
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

    // Cek keberadaan detail
    $cekDetail = $conn->prepare("
        SELECT IdxNo
        FROM dbtplandet
        WHERE DocRefID = ?
        AND IdxNo = ?
    ");

    $cekDetail->bind_param("ss", $DocRefID, $IdxNo);
    $cekDetail->execute();

    if ($cekDetail->get_result()->num_rows == 0) {
        throw new Exception("Detail tidak ditemukan!");
    }

    $cekDetail->close();

    // Update data detail
    $stmt = $conn->prepare("
        UPDATE dbtplandet
        SET CostName = ?,
            CategoryID = ?,
            Amount = ?
        WHERE DocRefID = ?
        AND IdxNo = ?
    ");

    $stmt->bind_param(
        "ssdss",
        $CostName,
        $CategoryID,
        $Amount,
        $DocRefID,
        $IdxNo
    );

    $stmt->execute();
    $stmt->close();

    // Ambil seluruh detail berdasarkan DocRefID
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

        // Update hanya jika nomor urut berbeda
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
        "status" => "success",
        "message" => "Detail Plan berhasil diupdated"
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => "Gagal melakukan update Detail Plan!"
    ]);
}
?>