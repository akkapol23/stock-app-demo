// ==================== DATABASE (Local JSON via PHP API) ====================
const API_URL = 'api/data.php';

let products = [];
let batches  = [];
let logs     = [];
let html5QrCode  = null;
let tempScanData = null;
let fefoScanSku  = null;
let selectedFefoLot = null;
let donutChart   = null;
let printQueue   = [];

async function loadDB() {
    try {
        const response = await fetch(API_URL);
        if (response.status === 401) { window.location.href = 'index.php'; return; }
        const data = await response.json();
        products = data.sku_products || [];
        batches  = data.sku_batches  || [];
        logs     = data.sku_logs     || [];
        render();
        if (document.getElementById('dashboard').classList.contains('active')) renderChart();
    } catch (error) {
        console.error('โหลดข้อมูลไม่สำเร็จ:', error);
    }
}

function saveDB() {
    const payload = JSON.stringify({ sku_products: products, sku_batches: batches, sku_logs: logs });
    fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'data=' + encodeURIComponent(payload)
    }).catch(err => console.error('บันทึกข้อมูลไม่สำเร็จ:', err));
}

// ==================== CAMERA ====================
function stopCamera(callback) {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            html5QrCode.clear(); html5QrCode = null;
            if (callback) callback();
        }).catch(() => { html5QrCode = null; if (callback) callback(); });
    } else { if (callback) callback(); }
}

function startScanner(elId, callbackFn) {
    stopCamera(() => {
        html5QrCode = new Html5Qrcode(elId);
        html5QrCode.start(
            { facingMode: 'environment' }, { fps: 15, qrbox: { width: 250, height: 250 } },
            (decodedText) => { if (navigator.vibrate) navigator.vibrate(100); stopCamera(); callbackFn(decodedText); },
            () => {}
        ).catch(() => alert('📷 ไม่สามารถเปิดกล้องได้!\nกรุณาอนุญาตสิทธิ์การใช้กล้อง หรือทดสอบบน HTTPS'));
    });
}

// ==================== ROUTING ====================
function switchPage(id) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    const backBtn     = document.getElementById('btn-back');
    const headerTitle = document.getElementById('page-header-title');
    if (id === 'home-menu') { backBtn.classList.add('hidden'); headerTitle.innerText = 'หน้าหลัก'; }
    else {
        backBtn.classList.remove('hidden');
        const titles = { dashboard: 'แดชบอร์ดสรุป', 'scan-in': 'รับเข้าสินค้า', 'scan-out': 'จ่ายออกสินค้า', 'generate-qr': 'สร้างและพิมพ์ QR Code', inventory: 'ตรวจสอบคลังสินค้า', history: 'ประวัติรายการ' };
        headerTitle.innerText = titles[id] || 'ข้อมูล';
    }
    stopCamera();
    if (id === 'home-menu')   { loadDB(); }
    if (id === 'scan-in')     { document.getElementById('result-in').classList.add('hidden'); document.getElementById('scanner-wrapper-in').classList.remove('hidden'); startScanner('reader-in', handleScanIn); }
    if (id === 'scan-out')    { resetOutPanel(); document.getElementById('scanner-wrapper-out').classList.remove('hidden'); startScanner('reader-out', handleScanOut); }
    if (id === 'generate-qr') { renderPrintQueue(); }
    closeExportMenu();
    render();
    if (id === 'dashboard') renderChart();
}

function resetOutPanel() {
    document.getElementById('result-out').classList.add('hidden');
    document.getElementById('result-out-fefo').classList.add('hidden');
    document.getElementById('scanner-wrapper-out').classList.add('hidden');
    document.getElementById('manual-search-input').value = '';
    selectedFefoLot = null; fefoScanSku = null;
}

// ==================== SCAN IN ====================
function handleScanIn(decodedText) {
    document.getElementById('scanner-wrapper-in').classList.add('hidden');
    let parts = decodedText.split('|');
    if (parts.length < 3) return alert('❌ ไม่ใช่ QR Code สำหรับคลังสินค้านี้');
    tempScanData = { sku: parts[0], lot: parts[1] || '-', qty: parseInt(parts[2]) || 1, exp: parts[3] || '-' };
    document.getElementById('in-display-sku').innerText = tempScanData.sku;
    document.getElementById('in-display-lot').innerText = tempScanData.lot;
    document.getElementById('in-display-qty').innerText = tempScanData.qty;
    document.getElementById('in-display-exp').innerText = tempScanData.exp;
    document.getElementById('result-in').classList.remove('hidden');
}

function confirmScanIn() {
    if (!tempScanData) return;
    let prod = products.find(p => p.id === tempScanData.sku);
    let productName = prod ? prod.name : 'รหัส: ' + tempScanData.sku;
    if (!prod) products.push({ id: tempScanData.sku, name: tempScanData.sku });
    let existingBatch = batches.find(b => b.sku === tempScanData.sku && b.lot === tempScanData.lot);
    if (existingBatch) { existingBatch.qty += tempScanData.qty; }
    else { batches.push({ sku: tempScanData.sku, lot: tempScanData.lot, qty: tempScanData.qty, exp_date: tempScanData.exp }); }
    logs.unshift({ type: 'IN', detail: `${productName} (Lot: ${tempScanData.lot})`, qty: tempScanData.qty, time: new Date().toLocaleString('th-TH') });
    saveDB(); alert('✅ บันทึกรับเข้าสต๊อกเรียบร้อย!'); switchPage('home-menu');
}

function rescanIn() {
    document.getElementById('result-in').classList.add('hidden');
    document.getElementById('scanner-wrapper-in').classList.remove('hidden');
    startScanner('reader-in', handleScanIn);
}

// ==================== SCAN OUT + MANUAL + FEFO ====================
function handleScanOut(decodedText) {
    let parts = decodedText.split('|');
    if (parts.length < 1) return alert('❌ ไม่ใช่รูปแบบข้อมูลที่ถูกต้อง');
    processOutWithSku(parts[0], parts.length > 1 ? parts[1] : null, true);
}

function manualSearchOut() {
    const inputTxt = document.getElementById('manual-search-input').value.toUpperCase().trim();
    if (!inputTxt) return alert('กรุณาระบุรหัส Lot Number หรือ SKU');
    const foundByLot = batches.find(b => b.lot.toUpperCase() === inputTxt && b.qty > 0);
    if (foundByLot) { processOutWithSku(foundByLot.sku, foundByLot.lot, false); }
    else { processOutWithSku(inputTxt, null, false); }
}

function processOutWithSku(sku, scannedLot, isFromScan) {
    const skuBatches = batches.filter(b => b.sku.toUpperCase() === sku.toUpperCase() && b.qty > 0)
                              .sort((a, b) => new Date(a.exp_date) - new Date(b.exp_date));
    if (skuBatches.length === 0) {
        alert('❌ ไม่พบสินค้า หรือสินค้าหมดสต๊อกแล้ว');
        if (isFromScan) rescanOut();
        return;
    }
    stopCamera();
    document.getElementById('scanner-wrapper-out').classList.add('hidden');
    let targetBatch = null;
    if (scannedLot) targetBatch = skuBatches.find(b => b.lot.toUpperCase() === scannedLot.toUpperCase());
    if (targetBatch || skuBatches.length === 1) {
        const batch = targetBatch || skuBatches[0];
        tempScanData = batch;
        document.getElementById('out-display-sku').innerText  = batch.sku;
        document.getElementById('out-display-lot').innerText  = batch.lot;
        document.getElementById('out-display-max').innerText  = batch.qty;
        const qtyInput = document.getElementById('out-input-qty');
        qtyInput.max = batch.qty; qtyInput.value = '';
        document.getElementById('result-out').classList.remove('hidden');
    } else {
        fefoScanSku = sku; selectedFefoLot = null;
        const prod = products.find(p => p.id.toUpperCase() === sku.toUpperCase());
        document.getElementById('fefo-display-sku').innerText = (prod ? prod.name + ' — ' : '') + sku;
        renderFefoLotList(skuBatches, skuBatches[0].lot);
        document.getElementById('fefo-input-qty').value = '';
        document.getElementById('fefo-qty-section').classList.add('hidden');
        document.getElementById('btn-confirm-fefo').disabled = true;
        document.getElementById('result-out-fefo').classList.remove('hidden');
    }
}

function renderFefoLotList(skuBatches, recommendedLot) {
    const container = document.getElementById('fefo-lot-list');
    container.innerHTML = '';
    skuBatches.forEach((b) => {
        const isRecommended = b.lot === recommendedLot;
        const card = document.createElement('div');
        card.className = 'lot-card bg-white rounded-2xl p-4 border-2 border-slate-100' + (isRecommended ? ' recommended mt-4' : '');
        card.dataset.lot = b.lot;
        card.innerHTML = `<div class="flex justify-between items-center"><div><p class="font-black text-slate-800 text-base">${b.lot}</p><p class="text-xs text-slate-500 mt-1">วันหมดอายุ: <span class="font-bold ${isRecommended ? 'text-red-600' : 'text-slate-600'}">${b.exp_date}</span></p></div><div class="text-right"><p class="font-black text-2xl text-slate-800">${b.qty}</p><p class="text-[10px] text-slate-400">หน่วย</p></div></div>`;
        card.addEventListener('click', () => selectFefoLot(b, card));
        container.appendChild(card);
    });
}

function selectFefoLot(batch, cardEl) {
    document.querySelectorAll('.lot-card').forEach(c => c.classList.remove('selected'));
    cardEl.classList.add('selected'); selectedFefoLot = batch;
    document.getElementById('fefo-max-qty').innerText = batch.qty;
    const qtyInput = document.getElementById('fefo-input-qty');
    qtyInput.max = batch.qty; qtyInput.value = '';
    document.getElementById('fefo-qty-section').classList.remove('hidden');
    document.getElementById('btn-confirm-fefo').disabled = false;
}

function setFefoAllQty() { if (selectedFefoLot) document.getElementById('fefo-input-qty').value = selectedFefoLot.qty; }

function confirmFefoOut() {
    if (!selectedFefoLot) return alert('❌ กรุณาเลือก Lot ก่อน');
    const deductQty = parseInt(document.getElementById('fefo-input-qty').value);
    if (!deductQty || deductQty <= 0 || deductQty > selectedFefoLot.qty) return alert(`❌ กรุณาระบุจำนวน 1 ถึง ${selectedFefoLot.qty}`);
    selectedFefoLot.qty -= deductQty;
    const prod = products.find(p => p.id.toUpperCase() === fefoScanSku.toUpperCase());
    const productName = prod ? prod.name : fefoScanSku;
    logs.unshift({ type: 'OUT', detail: `${productName} (Lot: ${selectedFefoLot.lot})`, qty: deductQty, time: new Date().toLocaleString('th-TH') });
    saveDB(); alert('✅ ตัดสต๊อกเรียบร้อย!'); switchPage('home-menu');
}

function setAllQtyOut() { document.getElementById('out-input-qty').value = tempScanData.qty; }

function confirmScanOut() {
    if (!tempScanData) return;
    const deductQty = parseInt(document.getElementById('out-input-qty').value);
    if (!deductQty || deductQty <= 0 || deductQty > tempScanData.qty) return alert(`❌ กรุณาระบุจำนวน 1 ถึง ${tempScanData.qty}`);
    tempScanData.qty -= deductQty;
    const prod = products.find(p => p.id.toUpperCase() === tempScanData.sku.toUpperCase());
    const productName = prod ? prod.name : tempScanData.sku;
    logs.unshift({ type: 'OUT', detail: `${productName} (Lot: ${tempScanData.lot})`, qty: deductQty, time: new Date().toLocaleString('th-TH') });
    saveDB(); alert('✅ ตัดสต๊อกเรียบร้อย!'); switchPage('home-menu');
}

function rescanOut() {
    resetOutPanel();
    document.getElementById('scanner-wrapper-out').classList.remove('hidden');
    startScanner('reader-out', handleScanOut);
}

// ==================== PRINT QUEUE ====================
function autoFillProductName() {
    const skuInput = document.getElementById('lbl-sku').value.toUpperCase();
    const item = products.find(i => i.id === skuInput);
    if (item) document.getElementById('lbl-name').value = item.name;
}

function addToPrintQueue() {
    const sku  = document.getElementById('lbl-sku').value.toUpperCase().trim();
    const name = document.getElementById('lbl-name').value || '-';
    const lot  = document.getElementById('lbl-lot').value.toUpperCase() || '-';
    const qty  = document.getElementById('lbl-qty').value || '1';
    let exp    = document.getElementById('lbl-exp').value;
    if (!sku) return alert('กรุณากรอกรหัส SKU ก่อนครับ');
    if (exp) { const [y, m, d] = exp.split('-'); exp = `${y}-${m}-${d}`; } else { exp = 'N/A'; }
    printQueue.push({ sku, name, lot, qty, exp, qrData: `${sku}|${lot}|${qty}|${exp}` });
    renderPrintQueue();
    document.getElementById('lbl-sku').value = '';
    document.getElementById('lbl-name').value = '';
    document.getElementById('lbl-lot').value = '';
    document.getElementById('lbl-qty').value = '1';
    document.getElementById('lbl-exp').value = '';
    document.getElementById('lbl-sku').focus();
}

function renderPrintQueue() {
    document.getElementById('print-queue-count').innerText = printQueue.length;
    const listEl = document.getElementById('print-queue-list');
    if (printQueue.length === 0) { listEl.innerHTML = '<p class="text-center text-slate-400 text-sm mt-10">ยังไม่มีรายการ</p>'; return; }
    listEl.innerHTML = printQueue.map((item, index) => `
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex justify-between items-center shadow-sm">
            <div class="overflow-hidden">
                <p class="font-bold text-sm text-slate-800">${item.sku} <span class="text-[10px] bg-purple-100 text-purple-600 px-2 py-0.5 rounded-full ml-1">Lot: ${item.lot}</span></p>
                <p class="text-[11px] text-slate-500 truncate w-32 md:w-48 mt-1">${item.name}</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="font-black text-slate-700 bg-white px-2 py-1 rounded border border-slate-200 text-xs">${item.qty} pcs</span>
                <button onclick="removeFromQueue(${index})" class="text-slate-300 hover:text-red-500 transition font-bold text-lg leading-none">✖</button>
            </div>
        </div>`).join('');
}

function removeFromQueue(index) { printQueue.splice(index, 1); renderPrintQueue(); }
function clearPrintQueue() { if (!printQueue.length) return; if (confirm('ต้องการล้างรายการรอพิมพ์ทั้งหมดหรือไม่?')) { printQueue = []; renderPrintQueue(); } }

function printAllLabels() {
    if (!printQueue.length) return alert('ยังไม่มีรายการให้พิมพ์ กรุณาเพิ่มข้อมูลก่อนครับ');
    const container = document.getElementById('print-labels-container');
    container.innerHTML = ''; container.classList.remove('hidden');
    printQueue.forEach((item, index) => {
        const labelDiv = document.createElement('div');
        labelDiv.className = 'print-label-item relative bg-white';
        labelDiv.innerHTML = `
            <div class="border-b-2 border-slate-800 pb-3 mb-4 flex justify-between items-end">
                <h4 class="font-black text-xl tracking-tighter text-slate-800">SKU INVENTORY</h4>
                <span class="text-[10px] font-bold bg-slate-100 px-2 py-1 rounded">QR-LABEL</span>
            </div>
            <div class="flex gap-4">
                <div class="w-32 h-32 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-center shrink-0 p-2" id="qrcode-print-${index}"></div>
                <div class="flex-1 space-y-2">
                    <div><p class="text-[10px] text-slate-500 font-bold leading-none">SKU</p><p class="font-mono font-black text-lg leading-tight">${item.sku}</p></div>
                    <div><p class="text-[10px] text-slate-500 font-bold leading-none">PRODUCT</p><p class="font-bold text-sm leading-tight text-slate-700 truncate">${item.name}</p></div>
                    <div class="grid grid-cols-2 gap-2 mt-2 pt-2 border-t border-slate-100">
                        <div><p class="text-[10px] text-slate-500 font-bold leading-none">LOT</p><p class="font-bold text-xs">${item.lot}</p></div>
                        <div><p class="text-[10px] text-slate-500 font-bold leading-none">QTY</p><p class="font-black text-sm">${item.qty}</p></div>
                    </div>
                </div>
            </div>
            <div class="mt-4 bg-slate-800 text-white p-2 rounded-lg text-center"><p class="text-[10px] font-bold uppercase tracking-wider text-slate-300 mb-1">Expiry Date</p><p class="font-bold">${item.exp}</p></div>`;
        container.appendChild(labelDiv);
        new QRCode(document.getElementById(`qrcode-print-${index}`), { text: item.qrData, width: 100, height: 100, colorDark: '#0f172a', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.L });
    });
    setTimeout(() => { window.print(); setTimeout(() => container.classList.add('hidden'), 500); }, 300);
}

// ==================== EXPORT EXCEL ====================
function toggleExportMenu() { document.getElementById('export-menu').classList.toggle('hidden'); }
function closeExportMenu()  { document.getElementById('export-menu')?.classList.add('hidden'); }
document.addEventListener('click', (e) => { if (!document.getElementById('export-dropdown-wrapper')?.contains(e.target)) closeExportMenu(); });

function exportExcel(type) {
    closeExportMenu();
    const wb = XLSX.utils.book_new();
    const now = new Date();
    const dateStr = now.toLocaleDateString('th-TH');
    const timeStr = now.toLocaleTimeString('th-TH');
    if (type === 'logs' || type === 'all') {
        const logsData = [['ประวัติรายการ SKU Inventory'], [`ส่งออกเมื่อ: ${dateStr} ${timeStr}`], [], ['ลำดับ', 'ประเภท', 'รายละเอียด', 'จำนวน', 'วันที่/เวลา']];
        logs.forEach((l, i) => logsData.push([i + 1, l.type === 'IN' ? 'รับเข้า' : 'จ่ายออก', l.detail, l.type === 'IN' ? l.qty : -l.qty, l.time]));
        if (logs.length === 0) logsData.push(['', '', 'ไม่มีข้อมูล', '', '']);
        const wsLogs = XLSX.utils.aoa_to_sheet(logsData);
        wsLogs['!cols'] = [{ wch: 8 }, { wch: 12 }, { wch: 45 }, { wch: 10 }, { wch: 22 }];
        wsLogs['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: 4 } }, { s: { r: 1, c: 0 }, e: { r: 1, c: 4 } }];
        XLSX.utils.book_append_sheet(wb, wsLogs, 'ประวัติรายการ');
    }
    if (type === 'inventory' || type === 'all') {
        const invData = [['ยอดคงเหลือในคลัง SKU Inventory'], [`ส่งออกเมื่อ: ${dateStr} ${timeStr}`], [], ['รหัสสินค้า (SKU)', 'ชื่อสินค้า', 'Lot Number', 'วันหมดอายุ', 'จำนวนคงเหลือ']];
        const activeBatches = batches.filter(b => b.qty > 0).sort((a, b) => new Date(a.exp_date) - new Date(b.exp_date));
        activeBatches.forEach(b => { const p = products.find(prod => prod.id === b.sku); invData.push([b.sku, p ? p.name : b.sku, b.lot, b.exp_date, b.qty]); });
        if (activeBatches.length === 0) invData.push(['', 'ไม่มีสินค้าในคลัง', '', '', '']);
        invData.push([]); invData.push(['', '', '', 'รวมทั้งหมด', `=SUM(E5:E${4 + activeBatches.length})`]);
        const wsInv = XLSX.utils.aoa_to_sheet(invData);
        wsInv['!cols'] = [{ wch: 14 }, { wch: 30 }, { wch: 14 }, { wch: 16 }, { wch: 16 }];
        wsInv['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: 4 } }, { s: { r: 1, c: 0 }, e: { r: 1, c: 4 } }];
        XLSX.utils.book_append_sheet(wb, wsInv, 'ยอดคงเหลือ');
    }
    if (type === 'all') {
        const prodData = [['รายการสินค้า (Product Master)'], [`ส่งออกเมื่อ: ${dateStr} ${timeStr}`], [], ['รหัสสินค้า (SKU)', 'ชื่อสินค้า']];
        products.forEach(p => prodData.push([p.id, p.name]));
        if (products.length === 0) prodData.push(['ไม่มีข้อมูล', '']);
        const wsProd = XLSX.utils.aoa_to_sheet(prodData);
        wsProd['!cols'] = [{ wch: 16 }, { wch: 40 }];
        wsProd['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: 1 } }, { s: { r: 1, c: 0 }, e: { r: 1, c: 1 } }];
        XLSX.utils.book_append_sheet(wb, wsProd, 'รายการสินค้า');
    }
    const fileDate = now.toISOString().slice(0, 10);
    const fileNames = { logs: 'ประวัติรายการ', inventory: 'ยอดคงเหลือ', all: 'SKU_FullExport' };
    XLSX.writeFile(wb, `${fileNames[type]}_${fileDate}.xlsx`);
}

// ==================== RENDER UI ====================
function render() {
    const totalUnits = batches.reduce((sum, b) => sum + b.qty, 0);
    const totalEl = document.getElementById('total-items');
    if (totalEl) totalEl.innerText = totalUnits;
    const today = new Date();
    const sixtyDaysFromNow = new Date(new Date().setDate(today.getDate() + 60));
    const expiringBatches = batches.filter(b => b.qty > 0 && new Date(b.exp_date) <= sixtyDaysFromNow).sort((a, b) => new Date(a.exp_date) - new Date(b.exp_date));
    const expiryEl = document.getElementById('expiry-list');
    if (expiryEl) expiryEl.innerHTML = expiringBatches.map(b => {
        let p = products.find(prod => prod.id === b.sku);
        return `<tr class="hover:bg-red-50/50 transition"><td class="py-4 font-bold text-sm text-slate-700">${p ? p.name : b.sku} <span class="text-[10px] text-slate-400 block">${b.sku}</span></td><td class="font-mono text-xs text-slate-500">${b.lot}</td><td class="text-center font-bold text-red-600">${b.exp_date}</td><td class="text-right font-black">${b.qty}</td></tr>`;
    }).join('') || '<tr><td colspan="4" class="py-6 text-center text-slate-400 text-sm">ไม่มีสินค้าใกล้หมดอายุ</td></tr>';
    const fullEl = document.getElementById('full-list');
    if (fullEl) {
        const activeBatches = batches.filter(b => b.qty > 0);
        fullEl.innerHTML = activeBatches.map(b => {
            let p = products.find(prod => prod.id === b.sku);
            return `<tr class="hover:bg-slate-50 transition"><td class="p-4"><div class="font-bold text-slate-700">${p ? p.name : b.sku}</div><div class="font-mono font-bold text-blue-600 text-[10px] bg-blue-50 inline-block px-2 py-1 rounded mt-1">${b.sku}</div></td><td class="p-4 font-mono text-slate-500 text-xs">${b.lot}</td><td class="p-4 text-center font-bold text-slate-600">${b.exp_date}</td><td class="p-4 text-right font-black text-lg text-slate-700">${b.qty}</td></tr>`;
        }).join('') || '<tr><td colspan="4" class="py-8 text-center text-slate-400 text-sm">ยังไม่มีสินค้าในคลัง</td></tr>';
    }
    const logEl  = document.getElementById('log-list');
    const emptyEl = document.getElementById('log-empty');
    if (logEl) {
        if (logs.length === 0) { logEl.innerHTML = ''; if (emptyEl) emptyEl.classList.remove('hidden'); }
        else {
            if (emptyEl) emptyEl.classList.add('hidden');
            logEl.innerHTML = logs.map(l => `
                <div class="flex items-center justify-between p-4 bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition mb-3">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center font-black text-xs ${l.type === 'IN' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600'}">${l.type}</div>
                        <div><p class="font-bold text-sm text-slate-800">${l.detail}</p><p class="text-xs text-slate-400 mt-1">🕒 ${l.time}</p></div>
                    </div>
                    <span class="font-black text-xl ${l.type === 'IN' ? 'text-green-500' : 'text-red-500'}">${l.type === 'IN' ? '+' : '-'}${l.qty}</span>
                </div>`).join('');
        }
    }
}

function clearLogs() {
    if (!confirm('ล้างประวัติทั้งหมดใช่ไหม?')) return;
    logs = []; saveDB(); render();
}

// ==================== CHART ====================
function renderChart() {
    if (donutChart) donutChart.destroy();
    const ctx = document.getElementById('statusChart').getContext('2d');
    donutChart = new Chart(ctx, { type: 'doughnut', data: { datasets: [{ data: [1], backgroundColor: ['#3b82f6'], borderWidth: 0 }] }, options: { cutout: '85%', plugins: { legend: { display: false }, tooltip: { enabled: false } }, responsive: true, maintainAspectRatio: false } });
}

// ==================== INIT ====================
window.onload = () => {
    loadDB();
    const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
    document.getElementById('today-date').innerText = new Date().toLocaleDateString('th-TH', options);
    render();
};
