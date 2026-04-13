<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$userName = htmlspecialchars($_SESSION['name'] ?? '');
$userRole = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKU Smart Inventory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; overflow: hidden; }
        .glass { background: rgba(255,255,255,0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); }
        .page { display: none; animation: fadeIn 0.3s ease-in-out; }
        .page.active { display: block; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
        .menu-card { transition: all 0.2s ease; }
        .menu-card:active { transform: scale(0.95); }
        .menu-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); }
        #reader-in video, #reader-out video { object-fit: cover !important; border-radius: 1.5rem; }
        .scanner-overlay { position:absolute; top:0; left:0; right:0; bottom:0; z-index:10; pointer-events:none; display:flex; align-items:center; justify-content:center; }
        .scanner-box { width:250px; height:250px; position:relative; }
        .scanner-box::before, .scanner-box::after, .scanner-box .corner-bl, .scanner-box .corner-br { content:''; position:absolute; width:40px; height:40px; border-style:solid; border-width:0; border-color:currentColor; }
        .scanner-box::before { top:0; left:0; border-top-width:4px; border-left-width:4px; border-top-left-radius:16px; }
        .scanner-box::after  { top:0; right:0; border-top-width:4px; border-right-width:4px; border-top-right-radius:16px; }
        .corner-bl { bottom:0; left:0; border-bottom-width:4px; border-left-width:4px; border-bottom-left-radius:16px; }
        .corner-br { bottom:0; right:0; border-bottom-width:4px; border-right-width:4px; border-bottom-right-radius:16px; }
        .scanner-laser { width:100%; height:2px; background-color:currentColor; position:absolute; top:0; box-shadow:0 0 10px currentColor; animation:scan 2s infinite linear; }
        @keyframes scan { 0%{top:0;opacity:0;} 10%{opacity:1;} 90%{opacity:1;} 100%{top:100%;opacity:0;} }
        .lot-card { cursor:pointer; transition:all 0.15s ease; border:2px solid transparent; }
        .lot-card:hover { border-color:#f87171; background:#fff5f5; }
        .lot-card.selected { border-color:#ef4444; background:#fef2f2; }
        .lot-card.recommended { position:relative; }
        .lot-card.recommended::before { content:'แนะนำ FEFO'; position:absolute; top:-10px; left:50%; transform:translateX(-50%); background:#ef4444; color:white; font-size:10px; font-weight:700; padding:2px 10px; border-radius:999px; white-space:nowrap; }
        @media print {
            body * { visibility:hidden; }
            #print-labels-container, #print-labels-container * { visibility:visible; }
            #print-labels-container { position:absolute; left:0; top:0; width:100%; display:grid !important; grid-template-columns: repeat(2, 1fr); gap: 15px; padding: 10px; margin:0; box-sizing: border-box; }
            .print-label-item { width: 100%; box-sizing: border-box; border: 1px dashed #94a3b8; padding: 15px; page-break-inside: avoid; }
            main { overflow: visible !important; padding: 0 !important; }
            .no-print { display:none !important; }
        }
    </style>
</head>
<body class="flex flex-col h-screen text-slate-800">

<header class="bg-white/80 backdrop-blur-xl border-b border-slate-100 p-4 flex justify-between items-center shadow-sm z-50 shrink-0 px-4 md:px-8">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center text-white font-bold shadow-md">SKU</div>
        <h1 id="page-header-title" class="font-bold text-lg leading-tight text-slate-800">หน้าหลัก</h1>
    </div>
    <div class="flex items-center gap-2">
        <button id="btn-back" onclick="switchPage('home-menu')" class="hidden bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-4 rounded-xl transition flex items-center gap-2 text-sm">
            <span>⬅</span> กลับเมนู
        </button>
        <?php if ($userRole === 'admin'): ?>
        <a href="admin.php" class="no-print bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-2 px-4 rounded-xl transition text-sm flex items-center gap-1">
            ⚙️ หลังบ้าน
        </a>
        <?php endif; ?>
        <div class="no-print hidden md:flex items-center gap-2 text-sm text-slate-500 bg-slate-50 px-3 py-2 rounded-xl">
            <span>👤</span> <span class="font-bold text-slate-700"><?= $userName ?></span>
        </div>
        <a href="logout.php" class="no-print bg-red-50 hover:bg-red-100 text-red-600 font-bold py-2 px-4 rounded-xl transition text-sm">ออกจากระบบ</a>
    </div>
</header>

<main class="flex-1 overflow-y-auto p-4 md:p-8 pb-32">

    <div id="home-menu" class="page active max-w-4xl mx-auto w-full">
        <div class="mb-8 mt-4 text-center">
            <h2 class="text-3xl font-black text-slate-800 tracking-tight">ระบบจัดการคลังสินค้า</h2>
            <p id="today-date" class="text-sm text-slate-500 mt-1 font-medium"></p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 md:gap-6">
            <div onclick="switchPage('scan-in')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-green-50 bg-gradient-to-b from-white to-green-50/30">
                <div class="w-16 h-16 bg-green-100 text-green-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">📥</div>
                <h3 class="font-bold text-slate-800 text-lg">รับเข้าสินค้า</h3>
                <p class="text-[11px] text-slate-500 mt-1">สแกน QR เพิ่มสต๊อกอัตโนมัติ</p>
            </div>
            <div onclick="switchPage('scan-out')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-red-50 bg-gradient-to-b from-white to-red-50/30">
                <div class="w-16 h-16 bg-red-100 text-red-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">📤</div>
                <h3 class="font-bold text-slate-800 text-lg">จ่ายออกสินค้า</h3>
                <p class="text-[11px] text-slate-500 mt-1">สแกน QR / ค้นหา Lot ตัดสต๊อก</p>
            </div>
            <div onclick="switchPage('generate-qr')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-purple-50 bg-gradient-to-b from-white to-purple-50/30">
                <div class="w-16 h-16 bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">🖨️</div>
                <h3 class="font-bold text-slate-800 text-lg">สร้าง QR Code</h3>
                <p class="text-[11px] text-slate-500 mt-1">พิมพ์สติกเกอร์แปะกล่อง</p>
            </div>
            <div onclick="switchPage('inventory')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-slate-100 bg-gradient-to-b from-white to-slate-50">
                <div class="w-16 h-16 bg-slate-100 text-slate-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">📋</div>
                <h3 class="font-bold text-slate-800 text-lg">คลังสินค้า</h3>
                <p class="text-[11px] text-slate-500 mt-1">ตรวจสอบยอดคงเหลือ/Lot</p>
            </div>
            <div onclick="switchPage('dashboard')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-blue-50 bg-gradient-to-b from-white to-blue-50/30">
                <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">📊</div>
                <h3 class="font-bold text-slate-800 text-lg">แดชบอร์ด</h3>
                <p class="text-[11px] text-slate-500 mt-1">สรุปภาพรวมและแจ้งเตือน</p>
            </div>
            <div onclick="switchPage('history')" class="menu-card glass p-6 md:p-8 rounded-[32px] flex flex-col items-center text-center cursor-pointer border-2 border-slate-100 bg-gradient-to-b from-white to-slate-50">
                <div class="w-16 h-16 bg-slate-100 text-slate-600 rounded-2xl flex items-center justify-center text-3xl mb-4 shadow-inner">🕒</div>
                <h3 class="font-bold text-slate-800 text-lg">ประวัติรายการ</h3>
                <p class="text-[11px] text-slate-500 mt-1">Logs การทำงานเข้า-ออก</p>
            </div>
        </div>
    </div>

    <div id="scan-in" class="page max-w-xl mx-auto w-full">
        <div class="glass rounded-[40px] p-6 md:p-8 text-center shadow-lg border-2 border-green-50">
            <h3 class="text-2xl font-black mb-2 text-slate-800">สแกนรับเข้าสต๊อก</h3>
            <p class="text-sm text-slate-500 mb-6">วาง QR Code ให้อยู่ในกรอบสีเขียว</p>
            <div id="scanner-wrapper-in" class="relative hidden mb-6">
                <div id="reader-in" class="rounded-3xl overflow-hidden bg-slate-900 shadow-inner min-h-[300px]"></div>
                <div class="scanner-overlay"><div class="scanner-box text-green-500"><div class="corner-bl"></div><div class="corner-br"></div><div class="scanner-laser"></div></div></div>
            </div>
            <div id="result-in" class="hidden text-left bg-green-50 border-2 border-green-200 rounded-3xl p-6 mb-6">
                <div class="flex items-center gap-3 mb-4 border-b border-green-200 pb-4">
                    <div class="w-12 h-12 bg-white text-green-600 rounded-full flex items-center justify-center text-2xl shadow-sm">📦</div>
                    <div><p class="text-xs text-green-700 font-bold">เตรียมรับเข้าสินค้า</p><p id="in-display-sku" class="font-black text-xl text-green-900">---</p></div>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-white p-3 rounded-xl shadow-sm"><p class="text-[10px] text-slate-500 font-bold">LOT NUMBER</p><p id="in-display-lot" class="font-mono font-bold text-slate-800">---</p></div>
                    <div class="bg-white p-3 rounded-xl shadow-sm"><p class="text-[10px] text-slate-500 font-bold">EXPIRY DATE</p><p id="in-display-exp" class="font-bold text-red-600">---</p></div>
                    <div class="bg-white p-3 rounded-xl shadow-sm col-span-2 flex justify-between items-center"><p class="text-xs text-slate-500 font-bold">จำนวนที่จะรับเข้า (Units):</p><p id="in-display-qty" class="font-black text-2xl text-green-600">---</p></div>
                </div>
                <div class="flex gap-3">
                    <button onclick="confirmScanIn()" class="flex-1 bg-green-600 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-green-700 transition active:scale-95">✔ ยืนยันเข้าสต๊อก</button>
                    <button onclick="rescanIn()" class="px-6 bg-white text-slate-600 border border-slate-200 font-bold rounded-2xl hover:bg-slate-50 transition">สแกนใหม่</button>
                </div>
            </div>
        </div>
    </div>

    <div id="scan-out" class="page max-w-xl mx-auto w-full">
        <div class="glass rounded-[40px] p-6 md:p-8 text-center shadow-lg border-2 border-red-50">
            <h3 class="text-2xl font-black mb-2 text-slate-800">สแกนและจ่ายออก</h3>
            <p class="text-sm text-slate-500 mb-6">สแกน QR Code หรือ พิมพ์ค้นหาด้านล่าง</p>
            <div class="mb-6 bg-white p-4 rounded-3xl border-2 border-slate-100 shadow-sm relative z-10 text-left">
                <p class="text-xs font-bold text-slate-500 mb-2">ค้นหาด้วย Lot หรือ SKU (กรณี QR Code หาย)</p>
                <div class="flex gap-2">
                    <input type="text" id="manual-search-input" placeholder="ระบุ Lot Number เช่น L-001..." class="flex-1 p-3 rounded-xl border-2 border-slate-200 outline-none focus:border-red-500 font-mono font-bold uppercase transition">
                    <button onclick="manualSearchOut()" class="bg-slate-800 text-white font-bold px-6 py-3 rounded-xl shadow-md hover:bg-slate-900 transition active:scale-95">ค้นหา</button>
                </div>
            </div>
            <div id="scanner-wrapper-out" class="relative hidden mb-6">
                <div id="reader-out" class="rounded-3xl overflow-hidden bg-slate-900 shadow-inner min-h-[300px]"></div>
                <div class="scanner-overlay"><div class="scanner-box text-red-500"><div class="corner-bl"></div><div class="corner-br"></div><div class="scanner-laser"></div></div></div>
            </div>
            <div id="result-out-fefo" class="hidden text-left rounded-3xl mb-6">
                <div class="bg-orange-50 border-2 border-orange-200 rounded-3xl p-5 mb-4">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-10 h-10 bg-white text-orange-500 rounded-full flex items-center justify-center text-xl shadow-sm">⚠️</div>
                        <div><p class="text-xs text-orange-700 font-bold">กรุณาเลือก Lot ที่ต้องการเบิก</p><p id="fefo-display-sku" class="font-black text-xl text-orange-900">---</p></div>
                    </div>
                    <p class="text-xs text-orange-600 bg-orange-100 rounded-xl px-3 py-2 mt-2">ระบบแนะนำตามหลัก FEFO (หมดอายุก่อน จ่ายออกก่อน)</p>
                </div>
                <div id="fefo-lot-list" class="space-y-3 mb-4 max-h-60 overflow-y-auto pr-2"></div>
                <div id="fefo-qty-section" class="hidden bg-white border-2 border-slate-200 rounded-3xl p-5 mb-4 shadow-sm">
                    <div class="flex justify-between items-center mb-3">
                        <p class="text-sm text-slate-700 font-bold">จำนวนที่ต้องการเบิก</p>
                        <p class="text-xs font-bold bg-blue-50 text-blue-600 px-3 py-1 rounded-lg">คงเหลือ: <span id="fefo-max-qty" class="font-black">0</span></p>
                    </div>
                    <div class="flex gap-2 items-center">
                        <input type="number" id="fefo-input-qty" min="1" placeholder="ระบุจำนวน..." class="flex-1 p-4 rounded-xl border-2 border-slate-200 outline-none focus:border-red-500 focus:bg-red-50 font-black text-center text-2xl text-slate-800 transition">
                        <button onclick="setFefoAllQty()" class="bg-blue-600 text-white font-bold px-6 py-4 rounded-xl shadow-md hover:bg-blue-700 transition active:scale-95">ทั้งหมด</button>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button onclick="confirmFefoOut()" id="btn-confirm-fefo" class="flex-1 bg-red-600 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-red-700 transition active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed" disabled>✔ ตัดสต๊อก</button>
                    <button onclick="rescanOut()" class="px-6 bg-white text-slate-600 border border-slate-200 font-bold rounded-2xl hover:bg-slate-50 transition">ยกเลิก</button>
                </div>
            </div>
            <div id="result-out" class="hidden text-left bg-red-50 border-2 border-red-200 rounded-3xl p-6 mb-6">
                <div class="flex items-center gap-3 mb-4 border-b border-red-200 pb-4">
                    <div class="w-12 h-12 bg-white text-red-600 rounded-full flex items-center justify-center text-2xl shadow-sm">📤</div>
                    <div class="flex-1"><p class="text-xs text-red-700 font-bold">เตรียมจ่ายออกรหัส</p><p id="out-display-sku" class="font-black text-xl text-red-900 leading-tight">---</p></div>
                    <div class="text-right"><p class="text-[10px] text-red-700 font-bold">จาก LOT NUMBER</p><p id="out-display-lot" class="font-mono font-black text-slate-800 text-lg">---</p></div>
                </div>
                <div class="bg-white p-4 rounded-2xl shadow-sm mb-6 border border-slate-100">
                    <div class="flex justify-between items-center mb-2">
                        <p class="text-sm text-slate-600 font-bold">ระบุจำนวนที่ต้องการเบิก</p>
                        <p class="text-xs font-bold bg-blue-50 text-blue-600 px-2 py-1 rounded-lg">ยอดคงเหลือ: <span id="out-display-max" class="font-black">0</span></p>
                    </div>
                    <div class="flex gap-2 items-center">
                        <input type="number" id="out-input-qty" min="1" placeholder="ระบุจำนวน..." class="flex-1 p-4 rounded-xl border-2 border-slate-200 outline-none focus:border-red-500 focus:bg-red-50 font-black text-center text-2xl text-slate-800 transition">
                        <button onclick="setAllQtyOut()" class="bg-blue-600 text-white font-bold px-6 py-4 rounded-xl shadow-md hover:bg-blue-700 transition active:scale-95">ทั้งหมด</button>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button onclick="confirmScanOut()" class="flex-1 bg-red-600 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-red-700 transition active:scale-95">✔ ตัดสต๊อก</button>
                    <button onclick="rescanOut()" class="px-6 bg-white text-slate-600 border border-slate-200 font-bold rounded-2xl hover:bg-slate-50 transition">ยกเลิก</button>
                </div>
            </div>
        </div>
    </div>

    <div id="generate-qr" class="page max-w-5xl mx-auto w-full">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 h-full">
            <div class="glass rounded-[40px] p-8 shadow-sm border-2 border-purple-50 flex flex-col h-full">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center text-2xl">🖨️</div>
                    <div><h3 class="text-xl font-black text-slate-800">สร้างฉลาก QR Code</h3><p class="text-xs text-slate-400">ระบุข้อมูลแล้วเพิ่มลงรายการรอพิมพ์</p></div>
                </div>
                <div class="space-y-4 flex-1">
                    <div><label class="text-xs font-bold text-slate-500 ml-2">รหัสสินค้า (SKU)</label><input type="text" id="lbl-sku" oninput="autoFillProductName()" placeholder="เช่น SKU-101" class="w-full mt-1 p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-purple-500 font-mono font-bold uppercase transition"></div>
                    <div><label class="text-xs font-bold text-slate-500 ml-2">ชื่อสินค้า (Product Name)</label><input type="text" id="lbl-name" placeholder="ชื่อสินค้า..." class="w-full mt-1 p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-purple-500 font-bold transition"></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="text-xs font-bold text-slate-500 ml-2">Lot Number</label><input type="text" id="lbl-lot" placeholder="เช่น L-001" class="w-full mt-1 p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-purple-500 font-bold uppercase transition"></div>
                        <div><label class="text-xs font-bold text-slate-500 ml-2">จำนวนต่อกล่อง</label><input type="number" id="lbl-qty" value="1" class="w-full mt-1 p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-purple-500 font-bold text-center transition"></div>
                    </div>
                    <div><label class="text-xs font-bold text-slate-500 ml-2">วันหมดอายุ (Expiry Date)</label><input type="date" id="lbl-exp" class="w-full mt-1 p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-purple-500 font-bold transition text-slate-600"></div>
                </div>
                <button onclick="addToPrintQueue()" class="w-full mt-8 bg-purple-600 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-purple-700 transition active:scale-95">➕ เพิ่มลงรายการพิมพ์</button>
            </div>
            <div class="flex flex-col h-full bg-white border-2 border-dashed border-slate-200 rounded-[40px] p-6">
                <div class="flex justify-between items-center mb-4 px-2">
                    <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider">รายการรอพิมพ์ (<span id="print-queue-count" class="text-purple-600">0</span>)</h3>
                    <button onclick="clearPrintQueue()" class="text-xs text-red-500 hover:text-red-700 font-bold bg-red-50 px-3 py-1 rounded-full transition">ล้างทั้งหมด</button>
                </div>
                <div id="print-queue-list" class="flex-1 overflow-y-auto space-y-3 min-h-[250px] content-start"><p class="text-center text-slate-400 text-sm mt-10">ยังไม่มีรายการ</p></div>
                <button onclick="printAllLabels()" class="no-print w-full mt-6 bg-slate-800 text-white font-black py-4 rounded-2xl shadow-lg hover:bg-slate-900 transition flex items-center justify-center gap-2"><span>🖨️</span> สั่งพิมพ์คิวทั้งหมด</button>
            </div>
        </div>
        <div id="print-labels-container" class="hidden"></div>
    </div>

    <div id="dashboard" class="page max-w-5xl mx-auto">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="glass p-8 rounded-[40px] shadow-sm flex flex-col items-center border border-slate-100">
                <h3 class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mb-6 w-full">Total Stock Units</h3>
                <div class="relative w-44 h-44">
                    <canvas id="statusChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"><span id="total-items" class="text-4xl font-black">--</span></div>
                </div>
            </div>
            <div class="md:col-span-2 glass p-8 rounded-[40px] shadow-sm overflow-x-auto border border-red-50">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold tracking-tight text-red-600 flex items-center gap-2">⚠️ สินค้าใกล้หมดอายุ</h3>
                    <span class="text-[10px] font-black text-red-600 bg-red-50 px-3 py-1 rounded-full uppercase">FEFO ALERT</span>
                </div>
                <table class="w-full text-left">
                    <thead class="text-slate-400 text-[10px] uppercase font-bold border-b border-slate-100"><tr><th class="pb-4">สินค้า (SKU)</th><th class="pb-4">Lot Number</th><th class="pb-4 text-center">วันหมดอายุ</th><th class="pb-4 text-right">คงเหลือ</th></tr></thead>
                    <tbody id="expiry-list" class="divide-y divide-slate-50"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="inventory" class="page max-w-4xl mx-auto">
        <div class="glass rounded-[40px] p-6 md:p-8 shadow-sm border border-slate-100">
            <h3 class="text-2xl font-black tracking-tight mb-6">รายการคงเหลือในคลัง <span class="text-sm font-normal text-slate-400 bg-slate-100 px-3 py-1 rounded-full">แยกตาม Lot</span></h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="text-slate-400 text-[10px] font-bold uppercase border-b border-slate-100 bg-slate-50"><tr><th class="p-4 rounded-tl-xl">SKU / สินค้า</th><th class="p-4">Lot Number</th><th class="p-4 text-center">วันหมดอายุ</th><th class="p-4 text-right rounded-tr-xl">จำนวน</th></tr></thead>
                    <tbody id="full-list" class="divide-y divide-slate-50"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="history" class="page max-w-2xl mx-auto w-full">
        <div class="glass rounded-[40px] p-6 md:p-8 shadow-sm border border-slate-100">
            <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
                <h3 class="text-2xl font-black text-slate-800">ประวัติการทำรายการ</h3>
                <div class="flex gap-2 flex-wrap">
                    <div class="relative" id="export-dropdown-wrapper">
                        <button onclick="toggleExportMenu()" class="flex items-center gap-2 text-sm text-emerald-700 border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 font-bold px-4 py-2 rounded-xl transition">
                            <span>📊</span> Export Excel <span class="text-xs">▾</span>
                        </button>
                        <div id="export-menu" class="hidden absolute right-0 top-full mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 overflow-hidden min-w-[200px]">
                            <button onclick="exportExcel('logs')" class="w-full text-left px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 transition flex items-center gap-3"><span>📋</span><div><p class="font-bold">ประวัติรายการ</p><p class="text-[11px] text-slate-400 font-normal">ทุก IN/OUT logs</p></div></button>
                            <div class="border-t border-slate-100"></div>
                            <button onclick="exportExcel('inventory')" class="w-full text-left px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 transition flex items-center gap-3"><span>📦</span><div><p class="font-bold">ยอดคงเหลือ</p><p class="text-[11px] text-slate-400 font-normal">สต๊อกแยกตาม Lot</p></div></button>
                            <div class="border-t border-slate-100"></div>
                            <button onclick="exportExcel('all')" class="w-full text-left px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 transition flex items-center gap-3"><span>📁</span><div><p class="font-bold">ทั้งหมด (หลายชีต)</p><p class="text-[11px] text-slate-400 font-normal">Logs + คลัง + สินค้า</p></div></button>
                        </div>
                    </div>
                    <button onclick="clearLogs()" class="text-xs text-red-500 border border-red-200 bg-red-50 hover:bg-red-100 font-bold px-4 py-2 rounded-xl transition">ล้างประวัติ</button>
                </div>
            </div>
            <div id="log-list" class="space-y-3"></div>
            <p id="log-empty" class="hidden text-center text-slate-400 py-8 text-sm">ยังไม่มีรายการ</p>
        </div>
    </div>

</main>

<script src="assets/js/app.js"></script>
</body>
</html>
