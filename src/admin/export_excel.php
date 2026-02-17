<?php
require_once '../config/db.php';

// ១. កំណត់ពេលវេលាដំណើរការឱ្យបានយូរ (ព្រោះទិន្នន័យច្រើន)
set_time_limit(0);
ini_set('memory_limit', '512M');

// ២. កំណត់ Header សម្រាប់ប្រាប់ Browser ថាជាឯកសារ Excel (CSV format)
$filename = "cambodia_census_data_" . date('Ymd_His') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// ៣. បើក Output Stream
$output = fopen('php://output', 'w');

// បន្ថែម BOM ដើម្បីឱ្យ Excel បង្ហាញអក្សរខ្មែរបានត្រឹមត្រូវ
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// ៤. ដាក់ចំណងជើង Column
fputcsv($output, ['ID', 'ឈ្មោះពេញ', 'ភេទ', 'អាយុ', 'ខេត្ត/ក្រុង', 'ស្រុក/ខណ្ឌ', 'ឃុំ/សង្កាត់', 'ភូមិ']);

// ៥. ទាញទិន្នន័យដោយប្រើ Unbuffered Query (ដើម្បីកុំឱ្យណែន Memory)
$pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);

// អ្នកអាចបន្ថែមលក្ខខណ្ឌ WHERE ប្រសិនបើចង់ទាញយកតាមខេត្ត (ឧទាហរណ៍៖ ?province=Siem Reap)
$province = $_GET['province'] ?? '';
if ($province) {
    $stmt = $pdo->prepare("SELECT id, name, gender, age, province, district, commune, village FROM people WHERE province = ?");
    $stmt->execute([$province]);
} else {
    $stmt = $pdo->query("SELECT id, name, gender, age, province, district, commune, village FROM people LIMIT 100000"); 
    // សម្គាល់៖ ខ្ញុំដាក់ LIMIT ១សែននាក់ ដើម្បីតេស្តល្បឿនសិន
}

// ៦. បញ្ជូនទិន្នន័យទៅកាន់ឯកសារបន្តិចម្តងៗ (Loop)
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit;