<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'app.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKU Smart Inventory — เข้าสู่ระบบ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 flex items-center justify-center p-4">

<div class="w-full max-w-md">
    <!-- Logo -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl text-white font-black text-xl shadow-lg mb-4">SKU</div>
        <h1 class="text-2xl font-black text-slate-800">SKU Smart Inventory</h1>
        <p class="text-slate-500 text-sm mt-1">ระบบจัดการคลังสินค้าอัจฉริยะ</p>
    </div>

    <!-- Tabs -->
    <div class="flex bg-slate-100 rounded-2xl p-1 mb-6">
        <button onclick="showTab('login')" id="tab-login" class="flex-1 py-2.5 text-sm font-bold rounded-xl transition tab-btn active-tab">เข้าสู่ระบบ</button>
        <button onclick="showTab('register')" id="tab-register" class="flex-1 py-2.5 text-sm font-bold rounded-xl transition tab-btn">สมัครสมาชิก</button>
    </div>

    <!-- Alert -->
    <div id="alert-box" class="hidden mb-4 p-4 rounded-2xl text-sm font-bold"></div>

    <!-- Login Form -->
    <div id="form-login" class="bg-white rounded-3xl shadow-lg p-8 border border-slate-100">
        <h2 class="text-lg font-black text-slate-800 mb-6">เข้าสู่ระบบ</h2>
        <div class="space-y-4">
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">ชื่อผู้ใช้</label>
                <input type="text" id="login-username" placeholder="กรอกชื่อผู้ใช้..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-blue-500 font-medium transition text-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">รหัสผ่าน</label>
                <input type="password" id="login-password" placeholder="กรอกรหัสผ่าน..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-blue-500 font-medium transition text-slate-800"
                    onkeydown="if(event.key==='Enter') doLogin()">
            </div>
            <button onclick="doLogin()" id="btn-login"
                class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-black py-4 rounded-2xl shadow-lg hover:opacity-90 transition active:scale-95 mt-2">
                เข้าสู่ระบบ
            </button>
        </div>
        <p class="text-center text-xs text-slate-400 mt-6">Admin เริ่มต้น: <span class="font-bold text-slate-600">admin / admin123</span></p>
    </div>

    <!-- Register Form -->
    <div id="form-register" class="hidden bg-white rounded-3xl shadow-lg p-8 border border-slate-100">
        <h2 class="text-lg font-black text-slate-800 mb-6">สมัครสมาชิกใหม่</h2>
        <div class="space-y-4">
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">ชื่อ-นามสกุล</label>
                <input type="text" id="reg-name" placeholder="ชื่อของคุณ..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-indigo-500 font-medium transition text-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">ชื่อผู้ใช้</label>
                <input type="text" id="reg-username" placeholder="ตั้งชื่อผู้ใช้ (อย่างน้อย 3 ตัวอักษร)..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-indigo-500 font-medium transition text-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">รหัสผ่าน</label>
                <input type="password" id="reg-password" placeholder="อย่างน้อย 6 ตัวอักษร..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-indigo-500 font-medium transition text-slate-800">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 block mb-1.5">ยืนยันรหัสผ่าน</label>
                <input type="password" id="reg-password2" placeholder="กรอกรหัสผ่านอีกครั้ง..."
                    class="w-full p-4 rounded-2xl border-2 border-slate-100 outline-none focus:border-indigo-500 font-medium transition text-slate-800"
                    onkeydown="if(event.key==='Enter') doRegister()">
            </div>
            <button onclick="doRegister()" id="btn-register"
                class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-black py-4 rounded-2xl shadow-lg hover:opacity-90 transition active:scale-95">
                สมัครสมาชิก
            </button>
        </div>
        <p class="text-center text-xs text-slate-400 mt-6 leading-relaxed">หลังสมัครแล้วต้องรอ <span class="font-bold text-slate-600">ผู้ดูแลระบบอนุมัติ</span> ก่อนเข้าใช้งานได้</p>
    </div>
</div>

<style>
.active-tab { background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1); color: #1e293b; }
.tab-btn:not(.active-tab) { color: #94a3b8; }
</style>

<script>
function showTab(tab) {
    document.getElementById('form-login').classList.toggle('hidden', tab !== 'login');
    document.getElementById('form-register').classList.toggle('hidden', tab !== 'register');
    document.getElementById('tab-login').classList.toggle('active-tab', tab === 'login');
    document.getElementById('tab-register').classList.toggle('active-tab', tab === 'register');
    hideAlert();
}

function showAlert(msg, type = 'error') {
    const el = document.getElementById('alert-box');
    el.className = `mb-4 p-4 rounded-2xl text-sm font-bold ${type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : type === 'warning' ? 'bg-yellow-50 text-yellow-700 border border-yellow-200' : 'bg-green-50 text-green-700 border border-green-200'}`;
    el.textContent = msg;
    el.classList.remove('hidden');
}
function hideAlert() { document.getElementById('alert-box').classList.add('hidden'); }

async function doLogin() {
    const username = document.getElementById('login-username').value.trim();
    const password = document.getElementById('login-password').value;
    if (!username || !password) return showAlert('กรุณากรอกชื่อผู้ใช้และรหัสผ่าน');
    const btn = document.getElementById('btn-login');
    btn.disabled = true; btn.textContent = 'กำลังเข้าสู่ระบบ...';
    try {
        const fd = new FormData();
        fd.append('action', 'login');
        fd.append('username', username);
        fd.append('password', password);
        const res = await fetch('api/auth.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            window.location.href = data.role === 'admin' ? 'admin.php' : 'app.php';
        } else {
            showAlert(data.message, data.status === 'pending' ? 'warning' : 'error');
        }
    } catch(e) { showAlert('เกิดข้อผิดพลาด กรุณาลองใหม่'); }
    btn.disabled = false; btn.textContent = 'เข้าสู่ระบบ';
}

async function doRegister() {
    const name     = document.getElementById('reg-name').value.trim();
    const username = document.getElementById('reg-username').value.trim();
    const password = document.getElementById('reg-password').value;
    const password2= document.getElementById('reg-password2').value;
    if (!name || !username || !password) return showAlert('กรุณากรอกข้อมูลให้ครบ');
    if (password !== password2) return showAlert('รหัสผ่านไม่ตรงกัน');
    const btn = document.getElementById('btn-register');
    btn.disabled = true; btn.textContent = 'กำลังดำเนินการ...';
    try {
        const fd = new FormData();
        fd.append('action', 'register');
        fd.append('name', name);
        fd.append('username', username);
        fd.append('password', password);
        const res = await fetch('api/auth.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            showAlert(data.message, 'success');
            document.getElementById('reg-name').value = '';
            document.getElementById('reg-username').value = '';
            document.getElementById('reg-password').value = '';
            document.getElementById('reg-password2').value = '';
        } else {
            showAlert(data.message);
        }
    } catch(e) { showAlert('เกิดข้อผิดพลาด กรุณาลองใหม่'); }
    btn.disabled = false; btn.textContent = 'สมัครสมาชิก';
}
</script>
</body>
</html>
