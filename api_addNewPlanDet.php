<?php
header("Content-Type: application/json");
require_once "dbconnect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$data = json_decode(file_get_contents("php://input"), true);

$DocRefID     = $data['DocRefID']    ?? '';
$IdxNo        = $data['IdxNo']       ?? '';
$CategoryID   = $data['CategoryID']  ?? '';
$CostName     = $data['CostName']    ?? '';
$Amount       = $data['Amount']      ?? 0;
$CreatedDate  = $data['CreatedDate'] ?? '';
$CreatedBy    = $data['CreatedBy']   ?? '';

if ($DocRefID === '' || $IdxNo === '') {
    echo json_encode([
        "success" => false,
        "message" => "Parameter tidak lengkap!"
    ]);
    exit;
}

try {

    // Mulai transaction
    $conn->begin_transaction();

    // Cek dan lock header transaksi
    $cek = $conn->prepare("SELECT DocRefID FROM dbtplanhed WHERE DocRefID = ? FOR UPDATE");

    $cek->bind_param("s", $DocRefID);
    $cek->execute();

    if ($cek->get_result()->num_rows == 0) {
        throw new Exception("DocRefID tidak ditemukan!");
    }

    $cek->close();

    // Ambil seluruh detail berdasarkan DocRefID
    $stmtDetail = $conn->prepare("SELECT IdxNo, IdxDet FROM dbtplandet WHERE DocRefID = ? ORDER BY IdxDet ASC, IdxNo ASC");

    $stmtDetail->bind_param("s", $DocRefID);
    $stmtDetail->execute();

    $result = $stmtDetail->get_result();

    // Prepare query reindex
    $stmtReindex = $conn->prepare("UPDATE dbtplandet SET IdxDet = ? WHERE DocRefID = ? AND IdxNo = ?");

    $NewIdxDet = 0;

    // Penomoran ulang seluruh detail
    while ($row = $result->fetch_assoc()) {

        $NewIdxDet++;

        // Update hanya jika nomor urut berbeda
        if ((int)$row['IdxDet'] !== $NewIdxDet) {

            $CurrentIdxNo = $row['IdxNo'];

            $stmtReindex->bind_param("iss", $NewIdxDet, $DocRefID, $CurrentIdxNo);

            $stmtReindex->execute();
        }
    }

    $stmtDetail->close();
    $stmtReindex->close();

    // Nomor urut untuk detail baru
    $IdxDet = $NewIdxDet + 1;

    // Insert detail baru
    $insert_sql = "INSERT INTO dbtplandet
        (DocRefID,IdxDet,IdxNo,CategoryID,CostName,Amount,CreatedDate,CreatedBy)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($insert_sql);

    $stmt->bind_param(
        "sisssdss",
        $DocRefID,$IdxDet,$IdxNo,$CategoryID,$CostName,$Amount,$CreatedDate,$CreatedBy
    );

    $stmt->execute();
    $stmt->close();

    // Simpan seluruh perubahan
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Detail baru berhasil ditambahkan!",
        "IdxDet"  => $IdxDet
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    error_log($e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Gagal menambahkan detail!"
    ]);
}
?>