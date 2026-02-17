<?php
/**
 * API Endpoint: get_province_details.php
 * ធ្វើបច្ចុប្បន្នភាពសម្រាប់បង្ហាញស្ថិតិ ស្រុក ឃុំ ភូមិ និងចំនួនមនុស្ស
 */
header('Content-Type: application/json');
require_once '../config/db.php';

$province = $_GET['province'] ?? '';

if (empty($province)) {
    echo json_encode(['status' => 'error', 'message' => 'សូមបញ្ជាក់ឈ្មោះខេត្ត']);
    exit;
}

try {
    // ១. រាប់ចំនួនប្រជាជនសរុប (ការពារលទ្ធផល null)
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM people WHERE province = ?");
    $stmtTotal->execute([$province]);
    $totalCount = (int)($stmtTotal->fetchColumn() ?: 0);

    // ២. ទាញស្ថិតិស្រុក កំពូលៗទាំង ១០ និងចំនួនឃុំ/ភូមិដែលមានក្នុងស្រុកនីមួយៗ
    // ប្រើ COUNT(DISTINCT ...) ដើម្បីដឹងពីចំនួនឃុំ និងភូមិក្នុងស្រុកនោះ
    $stmtDistricts = $pdo->prepare("
        SELECT 
            district, 
            COUNT(*) as people_count,
            COUNT(DISTINCT commune) as commune_count,
            COUNT(DISTINCT village) as village_count
        FROM people 
        WHERE province = ? 
        GROUP BY district 
        ORDER BY people_count DESC 
        LIMIT 10
    ");
    $stmtDistricts->execute([$province]);
    $districts = $stmtDistricts->fetchAll(PDO::FETCH_ASSOC);

    // ៣. បញ្ជូនលទ្ធផលជា JSON ឱ្យបានត្រឹមត្រូវសម្រាប់ JavaScript Modal
    echo json_encode([
        'status'    => 'success',
        'province'  => $province,
        'total'     => number_format($totalCount),
        'total_raw' => $totalCount,
        'districts' => $districts,
        'timestamp' => date('d-M-Y H:i:s')
    ]);

} catch (PDOException $e) {
    // បញ្ជូនសារកំហុសបច្ចេកទេសមកវិញ ដើម្បីងាយស្រួល Debug
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}