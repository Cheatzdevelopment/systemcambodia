<?php
require_once '../config/db.php';
ini_set('memory_limit', '512M');

// ១. ទាញចំនួនសរុប (High-Speed Metadata)
$stmt = $pdo->query("SELECT TABLE_ROWS FROM information_schema.tables 
                     WHERE table_schema = 'cambodia_db' AND table_name = 'people'");
$total_people = $stmt->fetchColumn() ?: 17000000;

// ២. ការវិភាគស្ថិតិស៊ីជម្រៅ (Comprehensive Aggregation)
$stats_stmt = $pdo->query("SELECT 
    IFNULL(SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END), 0) as male,
    IFNULL(SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END), 0) as female,
    IFNULL(AVG(age), 0) as avg_age,
    IFNULL(SUM(CASE WHEN age < 15 THEN 1 ELSE 0 END), 0) as children,
    IFNULL(SUM(CASE WHEN age BETWEEN 15 AND 30 THEN 1 ELSE 0 END), 0) as youth,
    IFNULL(SUM(CASE WHEN age BETWEEN 31 AND 60 THEN 1 ELSE 0 END), 0) as adults,
    IFNULL(SUM(CASE WHEN age > 60 THEN 1 ELSE 0 END), 0) as elderly
    FROM people");
$stats = $stats_stmt->fetch();

// ៣. ទាញស្ថិតិខេត្តទាំងអស់សម្រាប់ Heatmap Visual
$province_stmt = $pdo->query("SELECT province, COUNT(*) as count 
                              FROM people GROUP BY province ORDER BY count DESC");
$province_data = $province_stmt->fetchAll(PDO::FETCH_ASSOC);
$max_pop = !empty($province_data) ? $province_data[0]['count'] : 1;

// ៤. ស្ថិតិនិន្នាការ (Mockup for Chart)
$months = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា'];
$reg_trends = [450000, 520000, 480000, 610000, 590000, 700000];

// បច្ចេកទេសពណ៌ Heatmap
function getHeatColor($count, $max) {
    $ratio = $max > 0 ? ($count / $max) : 0;
    $opacity = 0.15 + ($ratio * 0.85);
    return "rgba(79, 70, 229, $opacity)";
}
?>

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <title>ប្រព័ន្ធវិភាគទិន្នន័យជាតិ - Enterprise Pro 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kantumruy Pro', sans-serif; background-color: #f8fafc; }
        .glass-card { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); border: 1px solid #e2e8f0; }
        .sidebar-gradient { background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); }
        .province { stroke: #fff; stroke-width: 1; cursor: pointer; transition: 0.3s; }
        .province:hover { filter: brightness(0.8); stroke-width: 2.5; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-700">

    <aside class="w-80 sidebar-gradient text-slate-400 flex flex-col shadow-2xl z-50 shrink-0">
        <div class="p-8 border-b border-slate-800 flex items-center space-x-4">
            <div class="bg-indigo-600 p-2.5 rounded-2xl text-white shadow-lg text-xl">🇰🇭</div>
            <div>
                <h1 class="text-white font-black text-xl leading-none uppercase tracking-tighter">Census Pro</h1>
                <p class="text-[9px] text-indigo-400 font-bold uppercase tracking-widest mt-1">Official Data Hub</p>
            </div>
        </div>
        <nav class="flex-1 p-6 space-y-2 mt-4 overflow-y-auto custom-scrollbar">
            <a href="dashboard.php" class="flex items-center space-x-4 p-4 text-white bg-indigo-600/20 border-l-4 border-indigo-500 font-bold rounded-r-2xl"><span>📊</span> <span>ផ្ទាំងវិភាគសរុប</span></a>
            <a href="../public/index.php" class="flex items-center space-x-4 p-4 hover:text-white transition-all"><span>🔍</span> <span>ស្វែងរកប្រជាជន</span></a>
            <div class="pt-10 px-4">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-600 mb-4">តំបន់សកម្មភាពខ្ពស់</p>
                <?php foreach(array_slice($province_data, 0, 5) as $p): ?>
                    <div class="mb-4">
                        <div class="flex justify-between text-[11px] mb-1">
                            <span><?= $p['province'] ?></span>
                            <span class="text-white font-bold"><?= number_format(($p['count']/$total_people)*100, 1) ?>%</span>
                        </div>
                        <div class="w-full bg-slate-800 h-1 rounded-full overflow-hidden">
                            <div class="bg-indigo-500 h-full" style="width: <?= ($p['count']/$max_pop)*100 ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </nav>
    </aside>

    <main class="flex-1 overflow-y-auto p-12 relative custom-scrollbar">
        <header class="flex justify-between items-end mb-12">
            <div>
                <h2 class="text-4xl font-black text-slate-900 tracking-tight leading-none italic">របាយការណ៍ស្ថិតិជាតិ</h2>
                <p class="text-slate-400 mt-3 font-medium uppercase text-[11px] tracking-widest flex items-center">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2 animate-pulse"></span>
                    ប្រព័ន្ធផ្សាយបន្តផ្ទាល់ (Live Feed): <?= date('d M Y') ?>
                </p>
            </div>
            <div class="flex space-x-4">
                <button class="bg-white border border-slate-200 px-6 py-3 rounded-2xl font-black text-xs shadow-sm hover:bg-slate-50 uppercase tracking-widest">📥 PDF Export</button>
                <button onclick="location.reload()" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-black text-xs shadow-xl hover:bg-indigo-700 transition-all uppercase tracking-widest">🚀 Refresh</button>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
            <div class="glass-card p-8 rounded-[3rem] relative overflow-hidden group">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ប្រជាជនសរុប</p>
                <p class="text-4xl font-black text-slate-900"><?= number_format($total_people) ?></p>
                <span class="absolute -right-4 -bottom-4 text-slate-100 text-8xl font-black italic">17M</span>
            </div>
            <div class="glass-card p-8 rounded-[3rem] border-b-8 border-rose-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ភេទស្រី (Female)</p>
                <p class="text-4xl font-black text-rose-600"><?= number_format((float)$stats['female']) ?></p>
            </div>
            <div class="glass-card p-8 rounded-[3rem] border-b-8 border-indigo-500">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ភេទប្រុស (Male)</p>
                <p class="text-4xl font-black text-indigo-600"><?= number_format((float)$stats['male']) ?></p>
            </div>
            <div class="glass-card p-8 rounded-[3rem] bg-indigo-50/50">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">មធ្យមភាគអាយុ</p>
                <p class="text-4xl font-black text-slate-800"><?= round((float)$stats['avg_age'], 1) ?> <span class="text-lg">ឆ្នាំ</span></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
            <div class="lg:col-span-2 glass-card p-10 rounded-[4rem] shadow-sm relative">
                <h3 class="text-2xl font-black text-slate-800 mb-8 flex items-center gap-4 italic">🗺️ ផែនទីដង់ស៊ីតេភូមិសាស្ត្រ</h3>
                <div id="map-container" class="relative bg-slate-50 rounded-[3rem] p-6 flex justify-center items-center h-[500px] border border-slate-100">
                    <svg id="cambodia-svg" viewBox="0 0 1000 800" class="w-full h-full drop-shadow-2xl">
                        <path d="M450,200..." class="province" data-name="Siem Reap" fill="<?= getHeatColor($province_data[array_search('Siem Reap', array_column($province_data, 'province'))]['count'] ?? 0, $max_pop) ?>"></path>
                        <text x="50%" y="50%" text-anchor="middle" class="fill-slate-300 font-bold text-xs uppercase tracking-[0.5em] pointer-events-none italic">Interactive Heatmap Layer Active</text>
                    </svg>

                    <div id="map-tooltip" class="absolute hidden bg-white/95 backdrop-blur-xl p-8 rounded-[2.5rem] shadow-2xl border border-white w-72 z-20 animate__animated animate__fadeIn">
                        <h4 id="tt-province" class="text-2xl font-black text-indigo-950 mb-4 border-b pb-3 tracking-tight italic">---</h4>
                        <div class="space-y-4">
                            <div class="flex justify-between items-end">
                                <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest">ប្រជាជនសរុប</span>
                                <span id="tt-total" class="text-xl font-black text-indigo-600">0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="glass-card p-10 rounded-[4rem] shadow-sm">
                <h3 class="text-2xl font-black text-slate-800 mb-10 italic">📊 រចនាសម្ព័ន្ធអាយុជាតិ</h3>
                <div class="h-72 mb-12">
                    <canvas id="ageDetailedChart"></canvas>
                </div>
                <div class="space-y-5">
                    <div class="flex justify-between items-center p-5 bg-blue-50 rounded-3xl">
                        <span class="text-xs font-black text-blue-600 uppercase tracking-widest">កុមារ (< ១៥)</span>
                        <span class="text-xl font-black text-slate-800"><?= number_format((float)$stats['children']) ?></span>
                    </div>
                    <div class="flex justify-between items-center p-5 bg-indigo-50 rounded-3xl">
                        <span class="text-xs font-black text-indigo-600 uppercase tracking-widest">យុវជន (១៥-៣០)</span>
                        <span class="text-xl font-black text-slate-800"><?= number_format((float)$stats['youth']) ?></span>
                    </div>
                    <div class="flex justify-between items-center p-5 bg-slate-50 rounded-3xl">
                        <span class="text-xs font-black text-slate-500 uppercase tracking-widest">ពេញវ័យ (៣១-៦០)</span>
                        <span class="text-xl font-black text-slate-800"><?= number_format((float)$stats['adults']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-12 glass-card p-12 rounded-[4rem] shadow-sm">
            <h3 class="text-2xl font-black text-slate-900 mb-10 tracking-tight italic uppercase">📋 តារាងស្ថិតិគ្រប់ខេត្ត-ក្រុង</h3>
            <table class="w-full text-left">
                <thead>
                    <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b pb-6">
                        <th class="pb-8 px-4">ឈ្មោះខេត្ត-ក្រុង</th>
                        <th class="pb-8 px-4">ប្រជាជនសរុប</th>
                        <th class="pb-8 px-4 text-center">សមាមាត្រ (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php foreach($province_data as $row): ?>
                    <tr class="hover:bg-slate-50 transition-all group">
                        <td class="py-6 px-4 font-black text-slate-800 text-lg uppercase"><?= $row['province'] ?></td>
                        <td class="py-6 px-4 font-black text-indigo-600 text-lg"><?= number_format($row['count']) ?></td>
                        <td class="py-6 px-4">
                            <div class="flex items-center justify-center gap-4">
                                <div class="w-32 bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-indigo-500 h-full" style="width: <?= ($row['count']/$max_pop)*100 ?>%"></div>
                                </div>
                                <span class="text-[10px] font-black text-slate-400"><?= number_format(($row['count']/$total_people)*100, 1) ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        // ១. នាឡិកា Real-time
        setInterval(() => {
            document.getElementById('realtime-clock').innerText = new Date().toLocaleString('km-KH');
        }, 1000);

        // ២. ក្រាហ្វិកបារ (Age Breakdown)
        new Chart(document.getElementById('ageDetailedChart'), {
            type: 'bar',
            data: {
                labels: ['កុមារ', 'យុវជន', 'ពេញវ័យ', 'មនុស្សចាស់'],
                datasets: [{
                    data: [<?= $stats['children'] ?>, <?= $stats['youth'] ?>, <?= $stats['adults'] ?>, <?= $stats['elderly'] ?>],
                    backgroundColor: ['#38bdf8', '#6366f1', '#4f46e5', '#fbbf24'],
                    borderRadius: 12,
                    barThickness: 25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { 
                    y: { beginAtZero: true, grid: { borderDash: [5,5], color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // ៣. Interactive Map Logic (AJAX Fetch)
        const tooltip = document.getElementById('map-tooltip');
        document.querySelectorAll('.province').forEach(path => {
            path.addEventListener('click', function(e) {
                const provinceName = this.getAttribute('data-name');
                this.style.strokeWidth = "3";
                
                fetch(`get_province_stats.php?province=${encodeURIComponent(provinceName)}`)
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            document.getElementById('tt-province').innerText = res.province;
                            document.getElementById('tt-total').innerText = res.total.toLocaleString();
                            tooltip.style.left = (e.offsetX + 30) + 'px';
                            tooltip.style.top = (e.offsetY - 30) + 'px';
                            tooltip.classList.remove('hidden');
                        }
                    });
            });
        });
    </script>
</body>
</html>