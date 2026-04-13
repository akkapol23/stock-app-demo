<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
$adminName = htmlspecialchars($_SESSION['name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — SKU Smart Inventory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Prompt', sans-serif; background: #f8fafc; }
    </style>
</head>
<body class="min-h-screen text-slate-800">

<!-- Header -->
<header class="bg-white border-b border-slate-100 px-6 py-4 flex items-center justify-between shadow-sm sticky top-0 z-50">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-purple-700 rounded-xl flex items-center justify-center text-white font-bold shadow-md text-sm">ADM</div>
        <div>
            <h1 class="font-black text-slate-800 text-lg leading-tight">Admin Panel</h1>
            <p class="text-xs text-slate-400">SKU Smart Inventory</p>
        </div>
    </div>
    <div class="flex items-center gap-3">
        <a href="app.php" class="bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold py-2 px-4 rounded-xl transition text-sm flex items-center gap-1">📦 ไปยังแอป</a>
        <span class="hidden md:flex items-center gap-2 text-sm text-slate-500 bg-slate-50 px-3 py-2 rounded-xl">
            <span>👤</span><span class="font-bold text-slate-700"><?= $adminName ?></span>
        </span>
        <a href="logout.php" class="bg-red-50 hover:bg-red-100 text-red-600 font-bold py-2 px-4 rounded-xl transition text-sm">ออกจากระบบ</a>
    </div>
</header>

<div class="max-w-6xl mx-auto p-4 md:p-8">

    <!-- Stats Row -->
    <div id="stats-row" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8"></div>

    <!-- Tab Bar -->
    <div class="bg-slate-100 rounded-2xl p-1.5 flex gap-1 mb-6 overflow-x-auto">
        <button id="tab-pending" onclick="switchTab('pending')" class="admin-tab flex-1 min-w-max py-2.5 px-4 text-sm font-bold rounded-xl transition flex items-center justify-center gap-2">
            ⏳ รออนุมัติ
            <span id="pending-badge" class="hidden bg-red-500 text-white text-xs font-black rounded-full w-5 h-5 flex items-center justify-center"></span>
        </button>
        <button id="tab-users" onclick="switchTab('users')" class="admin-tab flex-1 min-w-max py-2.5 px-4 text-sm font-bold rounded-xl transition">👥 สมาชิกทั้งหมด</button>
        <button id="tab-products" onclick="switchTab('products')" class="admin-tab flex-1 min-w-max py-2.5 px-4 text-sm font-bold rounded-xl transition">📦 สินค้า</button>
        <button id="tab-inventory" onclick="switchTab('inventory')" class="admin-tab flex-1 min-w-max py-2.5 px-4 text-sm font-bold rounded-xl transition">🗄️ คลังสินค้า</button>
        <button id="tab-logs" onclick="switchTab('logs')" class="admin-tab flex-1 min-w-max py-2.5 px-4 text-sm font-bold rounded-xl transition">📋 Logs</button>
    </div>

    <!-- Panels -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 min-h-[400px]">

        <div id="panel-pending" class="space-y-3 hidden"></div>

        <div id="panel-users" class="hidden"></div>

        <div id="panel-products" class="hidden"></div>

        <div id="panel-inventory" class="hidden">
            <div class="flex justify-between items-center mb-4">
                <p class="text-sm text-slate-500 font-bold">แสดงเฉพาะ Lot ที่มีสินค้า (qty > 0)</p>
            </div>
            <div id="panel-inventory-content"></div>
        </div>

        <div id="panel-logs" class="hidden">
            <div class="flex justify-between items-center mb-4">
                <p class="text-sm text-slate-500">ประวัติการรับเข้า-จ่ายออกทั้งหมด</p>
                <button onclick="clearAllLogs()" class="text-xs bg-red-50 text-red-600 hover:bg-red-100 border border-red-200 font-bold px-4 py-2 rounded-xl transition">🗑 ล้างประวัติทั้งหมด</button>
            </div>
            <div id="panel-logs-content"></div>
        </div>

    </div>
</div>

<script src="assets/js/admin.js"></script>
<script>
// Override renderDataTab to use content divs for inventory and logs
const _origRender = renderDataTab;
renderDataTab = function(tab) {
    if (tab === 'inventory') {
        // Put content into panel-inventory
        const el = document.getElementById('panel-inventory');
        if (!el) return;
        const content = document.getElementById('panel-inventory-content') || el;
        const { batches, products } = adminData;
        const active = (batches || []).filter(b => b.qty > 0).sort((a, b) => new Date(a.exp_date) - new Date(b.exp_date));
        if (active.length === 0) { content.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีสินค้าในคลัง</p>'; return; }
        content.innerHTML = `<div class="overflow-x-auto"><table class="w-full text-left">
            <thead class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-100"><tr><th class="py-3 pr-4">SKU</th><th class="py-3 pr-4">ชื่อสินค้า</th><th class="py-3 pr-4">Lot</th><th class="py-3 pr-4 text-center">วันหมดอายุ</th><th class="py-3 text-right">คงเหลือ</th></tr></thead>
            <tbody class="divide-y divide-slate-50">${active.map(b => {
                const p = (products || []).find(pr => pr.id === b.sku);
                const today = new Date(); const exp = new Date(b.exp_date);
                const daysLeft = Math.ceil((exp - today) / 86400000);
                const urgent = daysLeft <= 60;
                return `<tr class="hover:bg-slate-50 ${urgent ? 'bg-red-50/30' : ''}">
                    <td class="py-3 pr-4 font-mono font-bold text-blue-600 text-sm">${esc(b.sku)}</td>
                    <td class="py-3 pr-4 text-slate-700">${p ? esc(p.name) : esc(b.sku)}</td>
                    <td class="py-3 pr-4 font-mono text-xs text-slate-500">${esc(b.lot)}</td>
                    <td class="py-3 pr-4 text-center font-bold ${urgent ? 'text-red-600' : 'text-slate-600'}">${esc(b.exp_date)} ${urgent ? `<span class="text-[10px] bg-red-100 text-red-600 px-1 py-0.5 rounded ml-1">${daysLeft}วัน</span>` : ''}</td>
                    <td class="py-3 text-right font-black text-lg text-slate-800">${b.qty}</td>
                </tr>`;}).join('')}
            </tbody></table></div>
            <div class="mt-4 pt-4 border-t border-slate-100 text-right text-sm text-slate-500">รวมทั้งหมด: <span class="font-black text-slate-800 text-lg">${active.reduce((s, b) => s + b.qty, 0)}</span> หน่วย</div>`;
    } else if (tab === 'logs') {
        const el = document.getElementById('panel-logs-content');
        if (!el) return;
        const { logs } = adminData;
        if (!logs || logs.length === 0) { el.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีประวัติรายการ</p>'; return; }
        el.innerHTML = logs.map(l => `
            <div class="flex items-center justify-between p-4 bg-white rounded-2xl border border-slate-100 shadow-sm mb-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs ${l.type === 'IN' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600'}">${esc(l.type)}</div>
                    <div><p class="font-bold text-sm text-slate-800">${esc(l.detail)}</p><p class="text-xs text-slate-400">🕒 ${esc(l.time)}</p></div>
                </div>
                <span class="font-black text-lg ${l.type === 'IN' ? 'text-green-500' : 'text-red-500'}">${l.type === 'IN' ? '+' : '-'}${l.qty}</span>
            </div>`).join('');
    } else {
        _origRender(tab);
    }
    updateStats();
};

function updateStats() {
    const statsRow = document.getElementById('stats-row');
    if (!statsRow) return;
    const pending = allUsers.filter(u => u.status === 'pending').length;
    const totalUsers = allUsers.filter(u => u.status === 'approved').length;
    const totalProducts = (adminData.products || []).length;
    const totalStock = (adminData.batches || []).reduce((s, b) => s + b.qty, 0);
    statsRow.innerHTML = [
        { label: 'รออนุมัติ', value: pending, color: 'yellow', icon: '⏳' },
        { label: 'ผู้ใช้งาน', value: totalUsers, color: 'blue', icon: '👥' },
        { label: 'รายการสินค้า', value: totalProducts, color: 'purple', icon: '📦' },
        { label: 'หน่วยในคลัง', value: totalStock, color: 'green', icon: '🗄️' }
    ].map(s => `<div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm">
        <div class="flex items-center gap-3 mb-1"><span class="text-2xl">${s.icon}</span></div>
        <p class="text-3xl font-black text-slate-800">${s.value}</p>
        <p class="text-xs text-slate-400 font-bold mt-1">${s.label}</p>
    </div>`).join('');
}
</script>
</body>
</html>
