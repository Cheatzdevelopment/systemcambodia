<?php
require_once '../config/db.php';

// ១. កំណត់ចំនួនទិន្នន័យ ១០០ នាក់ក្នុងមួយទំព័រ
$limit = 100;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ២. ទាញយកតម្លៃស្វែងរកទាំងអស់
$f = [
    'name'     => $_GET['name'] ?? '',
    'gender'   => $_GET['gender'] ?? '',
    'age'      => $_GET['age'] ?? '',
    'province' => $_GET['province'] ?? '',
    'district' => $_GET['district'] ?? '',
    'commune'  => $_GET['commune'] ?? '',
    'village'  => $_GET['village'] ?? '',
];

// ៣. បង្កើត Query ស្វែងរកតាមលក្ខខណ្ឌច្រើន
$query_str = "FROM people WHERE 1=1";
$params = [];

if ($f['name'] !== '')     { $query_str .= " AND name LIKE ?";     $params[] = "%{$f['name']}%"; }
if ($f['gender'] !== '')   { $query_str .= " AND gender = ?";      $params[] = $f['gender']; }
if ($f['age'] !== '')      { $query_str .= " AND age = ?";         $params[] = $f['age']; }
if ($f['province'] !== '') { $query_str .= " AND province = ?";    $params[] = $f['province']; }
if ($f['district'] !== '') { $query_str .= " AND district LIKE ?"; $params[] = "%{$f['district']}%"; }
if ($f['commune'] !== '')  { $query_str .= " AND commune LIKE ?";  $params[] = "%{$f['commune']}%"; }
if ($f['village'] !== '')  { $query_str .= " AND village LIKE ?";  $params[] = "%{$f['village']}%"; }

// ៤. រាប់ចំនួនសរុប (Optimized)
$is_searching = !empty(array_filter($f));
if (!$is_searching) {
    $count_stmt = $pdo->query("SELECT TABLE_ROWS FROM information_schema.tables WHERE table_schema = 'cambodia_db' AND table_name = 'people'");
    $total_rows = (int)($count_stmt->fetchColumn() ?: 17000000);
} else {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) $query_str");
    $count_stmt->execute($params);
    $total_rows = (int)$count_stmt->fetchColumn();
}
$total_pages = ceil($total_rows / $limit);

// ៥. ទាញទិន្នន័យបង្ហាញ
$stmt = $pdo->prepare("SELECT * $query_str ORDER BY id DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$people = $stmt->fetchAll();

// បញ្ជី ២៥ ខេត្ត-ក្រុង
$cambodia_provinces = ["Phnom Penh", "Banteay Meanchey", "Battambang", "Kampong Cham", "Kampong Chhnang", "Kampong Speu", "Kampong Thom", "Kampot", "Kandal", "Koh Kong", "Kratie", "Mondulkiri", "Preah Vihear", "Prey Veng", "Pursat", "Ratanakiri", "Siem Reap", "Preah Sihanouk", "Stung Treng", "Svay Rieng", "Takeo", "Oddar Meanchey", "Kep", "Pailin", "Tboung Khmum"];
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ស្វែងរកទិន្នន័យជាតិ - Census Viewer Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        body { font-family: 'Kantumruy Pro', sans-serif; background: #f8fafc; }
        .glass { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .data-row { transition: all 0.2s ease; cursor: pointer; }
        .data-row:hover { background-color: rgba(79, 70, 229, 0.05); transform: scale(1.002); }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="p-0">

    <nav class="glass sticky top-0 z-50 p-5 shadow-sm border-b border-slate-200">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-black text-indigo-900 flex items-center italic">
                <div class="mr-4 bg-indigo-600 p-2.5 rounded-2xl shadow-lg shadow-indigo-300 text-white text-xl">🇰🇭</div>
                ប្រព័ន្ធទិន្នន័យជាតិ
            </h1>
            <div class="flex items-center space-x-6">
                <div class="text-right border-r pr-6 border-slate-200 hidden sm:block">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">ទិន្នន័យសរុប</p>
                    <p class="text-sm font-black text-indigo-600"><?= number_format($total_rows) ?> នាក់</p>
                </div>
                <a href="../admin/dashboard.php" class="px-6 py-3 bg-slate-900 text-white rounded-2xl font-bold hover:bg-indigo-600 transition-all shadow-xl active:scale-95 text-[10px] uppercase tracking-widest">
                    📊 Analytics Hub
                </a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto p-6 lg:p-10">
        <div class="bg-white p-10 rounded-[3rem] shadow-2xl shadow-slate-200/40 mb-12 border border-slate-100 animate__animated animate__fadeInDown">
            <h2 class="text-2xl font-black text-slate-800 tracking-tight mb-10 flex items-center italic uppercase">
                <span class="mr-3">🔍</span> Advanced Data Filtering
            </h2>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <input type="text" name="name" value="<?= htmlspecialchars($f['name']) ?>" placeholder="ឈ្មោះពេញ..." class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 focus:ring-4 focus:ring-indigo-500/20 outline-none font-bold">
                <select name="gender" class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold">
                    <option value="">គ្រប់ភេទ</option>
                    <option value="Male" <?= $f['gender'] == 'Male' ? 'selected' : '' ?>>ប្រុស</option>
                    <option value="Female" <?= $f['gender'] == 'Female' ? 'selected' : '' ?>>ស្រី</option>
                </select>
                <input type="number" name="age" value="<?= htmlspecialchars($f['age']) ?>" placeholder="អាយុ..." class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold">
                <select name="province" class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold text-indigo-600">
                    <option value="">គ្រប់ខេត្ត-ក្រុង</option>
                    <?php foreach($cambodia_provinces as $prov): ?>
                        <option value="<?= $prov ?>" <?= $f['province'] == $prov ? 'selected' : '' ?>><?= $prov ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="district" value="<?= htmlspecialchars($f['district']) ?>" placeholder="ស្រុក/ខណ្ឌ..." class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold">
                <input type="text" name="commune" value="<?= htmlspecialchars($f['commune']) ?>" placeholder="ឃុំ/សង្កាត់..." class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold">
                <input type="text" name="village" value="<?= htmlspecialchars($f['village']) ?>" placeholder="ភូមិ..." class="p-4 bg-slate-50 rounded-2xl ring-1 ring-slate-200 outline-none font-bold">
                <button type="submit" class="bg-indigo-600 text-white font-black rounded-2xl hover:bg-indigo-700 shadow-xl transition-all active:scale-95 uppercase text-[10px] tracking-widest">
                    Search Records 🚀
                </button>
            </form>
        </div>

        <div class="bg-white rounded-[3.5rem] border border-slate-200 overflow-hidden shadow-2xl shadow-slate-200/20 animate__animated animate__fadeInUp">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">
                        <th class="p-8">ID</th>
                        <th class="p-8">ឈ្មោះប្រជាជន</th>
                        <th class="p-8 text-center">ភេទ/អាយុ</th>
                        <th class="p-8">អាសយដ្ឋាន</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php foreach ($people as $p): ?>
                    <tr class="data-row" onclick="showProvinceDetails('<?= addslashes($p['province']) ?>')">
                        <td class="p-8 text-xs font-black text-slate-200">#<?= $p['id'] ?></td>
                        <td class="p-8 font-black text-slate-900 text-2xl tracking-tighter italic uppercase"><?= htmlspecialchars($p['name']) ?></td>
                        <td class="p-8 text-center">
                            <span class="px-5 py-2 rounded-2xl text-[10px] font-black <?= $p['gender'] == 'Male' ? 'bg-blue-50 text-blue-600' : 'bg-rose-50 text-rose-600' ?>">
                                <?= $p['gender'] == 'Male' ? 'ប្រុស' : 'ស្រី' ?> • <?= $p['age'] ?> ឆ្នាំ
                            </span>
                        </td>
                        <td class="p-8">
                            <p class="text-sm font-black text-slate-700"><?= htmlspecialchars($p['province']) ?></p>
                            <p class="text-[9px] text-slate-400 font-bold italic uppercase mt-1"><?= "{$p['district']}, {$p['commune']}" ?></p>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-12 flex justify-center">
            <div class="flex space-x-2 glass p-2 rounded-3xl">
                <?php 
                $query_params = http_build_query($f);
                for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <a href="?page=<?= $i ?>&<?= $query_params ?>" class="px-6 py-3 rounded-2xl font-black transition-all <?= $i == $page ? 'bg-indigo-600 text-white shadow-xl' : 'bg-white text-slate-400 hover:bg-slate-100' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <div id="provinceModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate__animated animate__fadeIn">
        <div class="bg-white w-full max-w-2xl rounded-[4rem] p-12 shadow-2xl relative flex flex-col max-h-[85vh]">
            <button onclick="closeModal()" class="absolute top-10 right-10 text-slate-400 hover:text-rose-500 text-3xl transition-colors z-10">✕</button>
            
            <div class="mb-8">
                <h3 id="modalProvinceName" class="text-4xl font-black text-indigo-950 italic">---</h3>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mt-2">National Geographic Analytics</p>
            </div>

            <div class="bg-indigo-600 p-10 rounded-[3rem] text-white shadow-2xl mb-8 relative overflow-hidden group">
                <p class="text-[11px] font-black uppercase tracking-widest opacity-70 mb-2">ប្រជាជនសរុបក្នុងខេត្ត</p>
                <p id="modalTotalPeople" class="text-6xl font-black tracking-tighter">0</p>
                <a id="exportBtn" href="#" class="absolute right-10 bottom-10 bg-white/20 hover:bg-white/40 p-4 rounded-2xl backdrop-blur-md transition-all">
                    <span class="text-xl">📥</span>
                </a>
            </div>

            <div class="flex-1 overflow-y-auto custom-scrollbar pr-4">
                <div id="modalLoading" class="hidden text-center py-10">
                    <div class="inline-block w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
                <div id="modalContent" class="grid grid-cols-1 gap-4"></div>
            </div>
        </div>
    </div>

    <script>
        function showProvinceDetails(provinceName) {
            const modal = document.getElementById('provinceModal');
            const loading = document.getElementById('modalLoading');
            const content = document.getElementById('modalContent');
            const exportBtn = document.getElementById('exportBtn');
            
            document.getElementById('modalProvinceName').innerText = provinceName;
            exportBtn.href = `../admin/export_excel.php?province=${encodeURIComponent(provinceName)}`;
            modal.classList.remove('hidden');
            loading.classList.remove('hidden');
            content.innerHTML = '';
            document.getElementById('modalTotalPeople').innerText = '...';

            fetch(`../admin/get_province_details.php?province=${encodeURIComponent(provinceName)}`)
                .then(res => res.json())
                .then(data => {
                    loading.classList.add('hidden');
                    if (data.status === 'success') {
                        document.getElementById('modalTotalPeople').innerText = data.total;
                        let html = "";
                        data.districts.forEach(d => {
                            html += `
                                <div class="p-6 bg-slate-50 rounded-[2rem] border border-slate-100 flex justify-between items-center group hover:bg-white hover:shadow-lg transition-all">
                                    <div>
                                        <h4 class="font-black text-slate-800 text-lg italic uppercase italic">${d.district}</h4>
                                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-1">Communes: ${d.commune_count} | Villages: ${d.village_count}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-2xl font-black text-indigo-600">${Number(d.people_count).toLocaleString()}</span>
                                    </div>
                                </div>
                            `;
                        });
                        content.innerHTML = html || "<p class='text-center text-slate-400'>No records found</p>";
                    }
                });
        }

        function closeModal() { document.getElementById('provinceModal').classList.add('hidden'); }
        window.onclick = (e) => { if (e.target == document.getElementById('provinceModal')) closeModal(); }
    </script>
</body>
</html>