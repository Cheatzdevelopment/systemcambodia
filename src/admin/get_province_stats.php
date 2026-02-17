<?php
/**
 * API Endpoint សម្រាប់ទាញស្ថិតិតាមខេត្ត
 * ប្រើប្រាស់ជាមួយមុខងារ Clickable Map (AJAX Fetch)
 */
header('Content-Type: application/json');
require_once '../config/db.php';

$province = $_GET['province'] ?? '';

// ១. ពិនិត្យមើលថាតើមានការបញ្ជូនឈ្មោះខេត្តមកដែរឬទេ
if (empty($province)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'សូមបញ្ជាក់ឈ្មោះខេត្តដែលអ្នកចង់ស្វែងរក'
    ]);
    exit;
}

try {
    // ២. រត់ Query ដើម្បីទាញស្ថិតិក្នុងខេត្តដែលបានរើស
    // ប្រើ Prepared Statement ដើម្បីការពារ SQL Injection
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
        SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female,
        ROUND(AVG(age), 1) as avg_age
        FROM people 
        WHERE province = ?");
    
    $stmt->execute([$province]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    // ៣. ពិនិត្យមើលប្រសិនបើមានទិន្នន័យ
    if ($data && $data['total'] > 0) {
        // បញ្ជូនទិន្នន័យត្រឡប់ទៅវិញក្នុងទម្រង់ JSON
        echo json_encode([
            'status' => 'success',
            'province' => $province,
            'total' => (int)$data['total'],
            'male' => (int)$data['male'],
            'female' => (int)$data['female'],
            'avg_age' => (float)$data['avg_age']
        ]);
    } else {
        echo json_encode([
            'status' => 'empty',
            'message' => 'មិនមានទិន្នន័យសម្រាប់ខេត្តនេះឡើយ',
            'total' => 0, 'male' => 0, 'female' => 0, 'avg_age' => 0
        ]);
    }

} catch (PDOException $e) {
    // ករណីមានបញ្ហាជាមួយ Database
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'បញ្ហាបច្ចេកទេស៖ ' . $e->getMessage()
    ]);
}