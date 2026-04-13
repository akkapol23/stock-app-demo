let allUsers = [];
let adminData = { products: [], batches: [], logs: [] };
let activeTab = 'pending';

async function loadUsers() {
    try {
        const res = await fetch('api/admin.php?action=get_users');
        if (res.status === 403) { window.location.href = 'index.php'; return; }
        allUsers = await res.json();
        renderUsersTab(activeTab);
        updateBadge();
    } catch(e) { console.error('โหลดข้อมูลผู้ใช้ไม่สำเร็จ', e); }
}

async function loadData() {
    try {
        const res = await fetch('api/admin.php?action=get_data');
        adminData = await res.json();
        renderDataTab(activeTab);
    } catch(e) { console.error('โหลดข้อมูลไม่สำเร็จ', e); }
}

function updateBadge() {
    const pending = allUsers.filter(u => u.status === 'pending').length;
    const badge = document.getElementById('pending-badge');
    if (badge) badge.textContent = pending > 0 ? pending : '';
    badge.classList.toggle('hidden', pending === 0);
}

function switchTab(tab) {
    activeTab = tab;
    document.querySelectorAll('.admin-tab').forEach(t => {
        t.classList.remove('bg-white', 'shadow-sm', 'text-slate-800');
        t.classList.add('text-slate-500');
    });
    const activeEl = document.getElementById('tab-' + tab);
    if (activeEl) { activeEl.classList.add('bg-white', 'shadow-sm', 'text-slate-800'); activeEl.classList.remove('text-slate-500'); }

    const tabPanels = ['pending', 'users', 'products', 'inventory', 'logs'];
    tabPanels.forEach(p => { const el = document.getElementById('panel-' + p); if (el) el.classList.add('hidden'); });
    const panel = document.getElementById('panel-' + tab);
    if (panel) panel.classList.remove('hidden');

    if (['pending', 'users'].includes(tab)) renderUsersTab(tab);
    else renderDataTab(tab);
}

function renderUsersTab(tab) {
    if (tab === 'pending') {
        const pending = allUsers.filter(u => u.status === 'pending');
        const el = document.getElementById('panel-pending');
        if (!el) return;
        if (pending.length === 0) { el.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีคำขอสมัครที่รอดำเนินการ</p>'; return; }
        el.innerHTML = pending.map(u => `
            <div class="bg-white rounded-2xl border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-yellow-100 text-yellow-600 rounded-xl flex items-center justify-center font-black text-lg">⏳</div>
                    <div>
                        <p class="font-bold text-slate-800">${esc(u.name)}</p>
                        <p class="text-sm text-slate-500">@${esc(u.username)} · สมัคร ${esc(u.created_at)}</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="approveUser('${u.id}')" class="bg-green-600 hover:bg-green-700 text-white font-bold px-5 py-2.5 rounded-xl transition text-sm">✔ อนุมัติ</button>
                    <button onclick="rejectUser('${u.id}')" class="bg-red-50 hover:bg-red-100 text-red-600 font-bold px-5 py-2.5 rounded-xl transition text-sm border border-red-200">✖ ปฏิเสธ</button>
                </div>
            </div>`).join('');
    }
    if (tab === 'users') {
        const el = document.getElementById('panel-users');
        if (!el) return;
        const statusLabel = { approved: '<span class="bg-green-100 text-green-700 text-xs font-bold px-2 py-0.5 rounded-full">อนุมัติแล้ว</span>', pending: '<span class="bg-yellow-100 text-yellow-700 text-xs font-bold px-2 py-0.5 rounded-full">รอดำเนินการ</span>', rejected: '<span class="bg-red-100 text-red-700 text-xs font-bold px-2 py-0.5 rounded-full">ปฏิเสธแล้ว</span>' };
        const roleLabel = { admin: '<span class="bg-indigo-100 text-indigo-700 text-xs font-bold px-2 py-0.5 rounded-full">Admin</span>', user: '<span class="bg-slate-100 text-slate-600 text-xs font-bold px-2 py-0.5 rounded-full">User</span>' };
        el.innerHTML = `<div class="overflow-x-auto"><table class="w-full text-left">
            <thead class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-100">
                <tr><th class="py-3 pr-4">ชื่อ</th><th class="py-3 pr-4">ชื่อผู้ใช้</th><th class="py-3 pr-4">บทบาท</th><th class="py-3 pr-4">สถานะ</th><th class="py-3 pr-4">วันที่สมัคร</th><th class="py-3">จัดการ</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                ${allUsers.map(u => `<tr class="hover:bg-slate-50 transition">
                    <td class="py-3 pr-4 font-bold text-slate-800">${esc(u.name)}</td>
                    <td class="py-3 pr-4 text-slate-500 font-mono text-sm">@${esc(u.username)}</td>
                    <td class="py-3 pr-4">${roleLabel[u.role] || u.role}</td>
                    <td class="py-3 pr-4">${statusLabel[u.status] || u.status}</td>
                    <td class="py-3 pr-4 text-slate-400 text-sm">${esc(u.created_at)}</td>
                    <td class="py-3">
                        <div class="flex gap-1 flex-wrap">
                            ${u.status === 'pending' ? `<button onclick="approveUser('${u.id}')" class="text-xs bg-green-50 text-green-700 hover:bg-green-100 font-bold px-3 py-1.5 rounded-lg transition">อนุมัติ</button>` : ''}
                            ${u.status !== 'rejected' && u.id !== '1' ? `<button onclick="rejectUser('${u.id}')" class="text-xs bg-red-50 text-red-600 hover:bg-red-100 font-bold px-3 py-1.5 rounded-lg transition">ระงับ</button>` : ''}
                            ${u.id !== '1' ? `<button onclick="deleteUser('${u.id}', '${esc(u.name)}')" class="text-xs bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold px-3 py-1.5 rounded-lg transition">ลบ</button>` : ''}
                            <button onclick="showResetPassword('${u.id}', '${esc(u.name)}')" class="text-xs bg-blue-50 text-blue-600 hover:bg-blue-100 font-bold px-3 py-1.5 rounded-lg transition">รีเซ็ตรหัส</button>
                        </div>
                    </td>
                </tr>`).join('')}
            </tbody></table></div>`;
    }
}

function renderDataTab(tab) {
    if (tab === 'products') {
        const el = document.getElementById('panel-products');
        if (!el) return;
        const { products } = adminData;
        if (!products || products.length === 0) { el.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีข้อมูลสินค้า</p>'; return; }
        el.innerHTML = `<div class="overflow-x-auto"><table class="w-full text-left">
            <thead class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-100"><tr><th class="py-3 pr-4">รหัส SKU</th><th class="py-3">ชื่อสินค้า</th></tr></thead>
            <tbody class="divide-y divide-slate-50">${products.map(p => `<tr class="hover:bg-slate-50"><td class="py-3 pr-4 font-mono font-bold text-blue-600 text-sm">${esc(p.id)}</td><td class="py-3 font-medium text-slate-700">${esc(p.name)}</td></tr>`).join('')}</tbody>
        </table></div>`;
    }
    if (tab === 'inventory') {
        const el = document.getElementById('panel-inventory');
        if (!el) return;
        const { batches, products } = adminData;
        const active = (batches || []).filter(b => b.qty > 0).sort((a, b) => new Date(a.exp_date) - new Date(b.exp_date));
        if (active.length === 0) { el.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีสินค้าในคลัง</p>'; return; }
        el.innerHTML = `<div class="overflow-x-auto"><table class="w-full text-left">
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
    }
    if (tab === 'logs') {
        const el = document.getElementById('panel-logs');
        if (!el) return;
        const { logs } = adminData;
        if (!logs || logs.length === 0) { el.innerHTML = '<p class="text-center text-slate-400 py-12">ไม่มีประวัติรายการ</p>'; return; }
        el.innerHTML = `${logs.map((l, i) => `
            <div class="flex items-center justify-between p-4 bg-white rounded-2xl border border-slate-100 shadow-sm mb-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs ${l.type === 'IN' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600'}">${esc(l.type)}</div>
                    <div><p class="font-bold text-sm text-slate-800">${esc(l.detail)}</p><p class="text-xs text-slate-400">🕒 ${esc(l.time)}</p></div>
                </div>
                <span class="font-black text-lg ${l.type === 'IN' ? 'text-green-500' : 'text-red-500'}">${l.type === 'IN' ? '+' : '-'}${l.qty}</span>
            </div>`).join('')}`;
    }
}

async function approveUser(id) {
    const fd = new FormData(); fd.append('action', 'approve_user'); fd.append('id', id);
    await fetch('api/admin.php', { method: 'POST', body: fd });
    await loadUsers();
}

async function rejectUser(id) {
    if (!confirm('ต้องการปฏิเสธ/ระงับผู้ใช้นี้?')) return;
    const fd = new FormData(); fd.append('action', 'reject_user'); fd.append('id', id);
    await fetch('api/admin.php', { method: 'POST', body: fd });
    await loadUsers();
}

async function deleteUser(id, name) {
    if (!confirm(`ต้องการลบผู้ใช้ "${name}" ออกจากระบบถาวรหรือไม่?`)) return;
    const fd = new FormData(); fd.append('action', 'delete_user'); fd.append('id', id);
    const res = await fetch('api/admin.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) return alert(data.message || 'ลบไม่สำเร็จ');
    await loadUsers();
}

function showResetPassword(id, name) {
    const newPass = prompt(`รีเซ็ตรหัสผ่านสำหรับ "${name}"\nกรอกรหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร):`);
    if (!newPass) return;
    if (newPass.length < 6) return alert('รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    const fd = new FormData(); fd.append('action', 'reset_password'); fd.append('id', id); fd.append('new_password', newPass);
    fetch('api/admin.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => d.success ? alert('รีเซ็ตรหัสผ่านสำเร็จ') : alert(d.message));
}

async function clearAllLogs() {
    if (!confirm('ต้องการล้างประวัติรายการทั้งหมดหรือไม่?\nการกระทำนี้ไม่สามารถย้อนกลับได้')) return;
    const fd = new FormData(); fd.append('action', 'clear_logs');
    await fetch('api/admin.php', { method: 'POST', body: fd });
    adminData.logs = [];
    renderDataTab('logs');
}

function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

window.onload = () => {
    loadUsers();
    loadData();
    switchTab('pending');
};
