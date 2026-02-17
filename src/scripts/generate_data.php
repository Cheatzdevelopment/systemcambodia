<?php
require_once __DIR__ . '/../config/db.php';

// កំណត់ពេលវេលា និងមេម៉ូរីឱ្យបានខ្ពស់បំផុត
set_time_limit(0); 
ini_set('memory_limit', '2048M');

// ១. រៀបចំ Table ឱ្យមាន Index ជាមុនដើម្បីល្បឿនស្វែងរកក្រោយបញ្ចូលចប់
$pdo->exec("CREATE TABLE IF NOT EXISTS people (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    gender ENUM('Male', 'Female'),
    age TINYINT UNSIGNED,
    province VARCHAR(100),
    district VARCHAR(100),
    commune VARCHAR(100),
    village VARCHAR(100)
) ENGINE=InnoDB;");

echo "🚀 ចាប់ផ្ដើមបញ្ចូលទិន្នន័យ ១៧,០០០,០០០ នាក់ ជាមួយអាសយដ្ឋានពិត...\n";

// ២. រៀបចំទិន្នន័យអាសយដ្ឋានពិត (ឧទាហរណ៍៖ ខេត្តគោលៗ)
$geo_data = [
    'Phnom Penh' => [
        'districts' => [
            'ខណ្ឌដូនពេញ' => ['សង្កាត់ផ្សារថ្មីទី១', 'សង្កាត់ចតុមុខ', 'សង្កាត់ជ័យជំនះ'],
            'ខណ្ឌចំការមន' => ['សង្កាត់ទន្លេបាសាក់', 'សង្កាត់បឹងត្របែក', 'សង្កាត់ផ្សារដើមថ្កូវ'],
            'ខណ្ឌ៧មករា' => ['សង្កាត់អូរឫស្សីទី១', 'សង្កាត់វាលវង់', 'សង្កាត់មនោរម្យ']
        ],
        'villages' => ['ភូមិ១', 'ភូមិ២', 'ភូមិ៥', 'ភូមិត្រពាំងឈូក', 'ភូមិមិត្តភាព']
    ],
    'Siem Reap' => [
        'districts' => [
            'ក្រុងសៀមរាប' => ['សង្កាត់សាលាកំរើក', 'សង្កាត់ស្វាយដង្គំ', 'សង្កាត់ស្លក្រាម'],
            'ស្រុកពួក' => ['ឃុំពួក', 'ឃុំកែវពណ៌', 'ឃុំសាស្ត្រា'],
            'ស្រុកប្រាសាទបាគង' => ['ឃុំបាគង', 'ឃុំកណ្តែក', 'ឃុំរលួស']
        ],
        'villages' => ['ភូមិវត្តបូព៌', 'ភូមិមណ្ឌល១', 'ភូមិថ្នល់បាក់', 'ភូមិគោកត្នោត']
    ],
    'Battambang' => [
        'districts' => [
            'ក្រុងបាត់ដំបង' => ['សង្កាត់ស្វាយប៉ោ', 'សង្កាត់ព្រែកព្រះស្តេច', 'សង្កាត់រតនៈ'],
            'ស្រុកសង្កែ' => ['ឃុំអន្លង់វិល', 'ឃុំកំពង់ព្រៀង', 'ឃុំរាំងកេសី']
        ],
        'villages' => ['ភូមិកំពង់ក្រាញ់', 'ភូមិអូរដំបង', 'ភូមិកម្មករ', 'ភូមិស្ដី']
    ]
];

$last_names = ['សុខ', 'ចាន់', 'មាស', 'សៅ', 'ហេង', 'គឹម', 'លី', 'អ៊ុង', 'សេង', 'ជា', 'យិន', 'ឡុង'];
$first_names_m = ['ដារ៉ា', 'បូរ៉ា', 'បញ្ញា', 'សុភ័ក្ត្រ', 'វិបុល', 'តុលា', 'វឌ្ឍនៈ', 'សិលា'];
$first_names_f = ['សោភ័ណ', 'វិច្ឆិកា', 'ធីតា', 'ស្រីមុំ', 'បុប្ផា', 'ម៉ាលី', 'ទេវី', 'វត្តី'];

$total = 17000000;
$batch_size = 5000; // បញ្ចូលម្ដង ៥០០០ ជួរដើម្បីកុំឱ្យគាំង Database

for ($i = 0; $i < ceil($total / $batch_size); $i++) {
    $pdo->beginTransaction();
    $values = [];
    
    for ($j = 0; $j < $batch_size; $j++) {
        if (($i * $batch_size) + $j >= $total) break;

        // កំណត់ភេទ និងឈ្មោះ
        $gender = (rand(0, 1) == 0) ? 'Male' : 'Female';
        $fname = ($gender == 'Male') ? $first_names_m[array_rand($first_names_m)] : $first_names_f[array_rand($first_names_f)];
        $name = $last_names[array_rand($last_names)] . ' ' . $fname;
        
        // ចាប់យកអាសយដ្ឋានពិតតាមលំដាប់លំដោយ
        $prov_key = array_rand($geo_data);
        $dist_key = array_rand($geo_data[$prov_key]['districts']);
        $commune  = $geo_data[$prov_key]['districts'][$dist_key][array_rand($geo_data[$prov_key]['districts'][$dist_key])];
        $village  = $geo_data[$prov_key]['villages'][array_rand($geo_data[$prov_key]['villages'])];

        $values[] = "('$name', '$gender', " . rand(1, 95) . ", '$prov_key', '$dist_key', '$commune', '$village')";
    }

    $sql = "INSERT INTO people (name, gender, age, province, district, commune, village) VALUES " . implode(',', $values);
    $pdo->exec($sql);
    $pdo->commit();

    if ($i % 20 == 0) {
        $percent = round((($i + 1) * $batch_size / $total) * 100, 2);
        echo "✅ រួចរាល់: " . number_format(($i + 1) * $batch_size) . " នាក់ ($percent%)\n";
    }
}

echo "🏁 បញ្ចូលទិន្នន័យ ១៧ លាននាក់ចប់សព្វគ្រប់!";