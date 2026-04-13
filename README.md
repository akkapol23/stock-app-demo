# SKU Smart Inventory — ระบบจัดการคลังสินค้า

ระบบจัดการสต๊อกสินค้า พร้อมระบบล็อกอิน/สมัครสมาชิก และหน้าหลังบ้านสำหรับ Admin

---

## โครงสร้างไฟล์

```
stock-app-demo/
├── index.php          ← หน้าเข้าสู่ระบบ / สมัครสมาชิก
├── app.php            ← แอปหลัก (ต้องล็อกอินก่อน)
├── admin.php          ← หน้าหลังบ้าน Admin (เฉพาะ role=admin)
├── logout.php         ← ออกจากระบบ
│
├── api/
│   ├── auth.php       ← API: login, register, logout, check session
│   ├── data.php       ← API: อ่าน/บันทึกข้อมูลคลัง (products, batches, logs)
│   └── admin.php      ← API: จัดการผู้ใช้ (approve, reject, delete, reset password)
│
├── assets/
│   └── js/
│       ├── app.js     ← JavaScript หน้าหลักทั้งหมด
│       └── admin.js   ← JavaScript หน้า Admin Panel
│
├── data/              ← ไฟล์เก็บข้อมูล (JSON — กัน direct access ด้วย .htaccess)
│   ├── users.json     ← บัญชีผู้ใช้ (สร้างอัตโนมัติเมื่อล็อกอินครั้งแรก)
│   ├── products.json  ← รายการสินค้า
│   ├── batches.json   ← สต๊อกแยก Lot
│   ├── logs.json      ← ประวัติรายการ IN/OUT
│   └── .htaccess      ← ป้องกันการเข้าถึงโดยตรง
│
└── README.md
```

---

## การติดตั้งและรันระบบ

### ความต้องการของระบบ
- **XAMPP** (หรือ WAMP / LAMP / PHP 7.4+)
- **PHP** ≥ 7.4
- Extension: `session`, `json` (ติดมาพร้อม PHP ปกติ)
- ไม่ต้องติดตั้ง Composer หรือ Library เพิ่มเติม

---

### ขั้นตอนการติดตั้ง (XAMPP บน Windows)

**ขั้นตอนที่ 1 — วางโฟลเดอร์โปรเจกต์**
```
วางโฟลเดอร์ stock-app-demo ไว้ที่:
C:\xampp\htdocs\stock-app-demo\
```

**ขั้นตอนที่ 2 — เปิด XAMPP**
1. เปิด XAMPP Control Panel
2. กด **Start** ที่ Apache

**ขั้นตอนที่ 3 — ตรวจสอบสิทธิ์โฟลเดอร์ data/**
- โฟลเดอร์ `data/` ต้องให้ PHP เขียนได้
- บน Windows/XAMPP ปกติใช้งานได้เลย
- บน Linux ให้รัน: `chmod 775 data/`

**ขั้นตอนที่ 4 — เปิดเบราว์เซอร์**
```
http://localhost/stock-app-demo/
```

---

### การติดตั้งบน Linux/Ubuntu (Apache)

```bash
# ย้ายไฟล์
sudo cp -r stock-app-demo /var/www/html/

# ตั้งสิทธิ์โฟลเดอร์ data
sudo chown -R www-data:www-data /var/www/html/stock-app-demo/data
sudo chmod 775 /var/www/html/stock-app-demo/data

# เปิดเบราว์เซอร์
http://localhost/stock-app-demo/
```

---

## บัญชีเริ่มต้น

| บทบาท | ชื่อผู้ใช้ | รหัสผ่าน |
|--------|-----------|----------|
| Admin  | `admin`   | `admin123` |

> **สำคัญ:** เปลี่ยนรหัสผ่าน Admin ทันทีหลังติดตั้ง ผ่านหน้า Admin Panel → จัดการผู้ใช้ → รีเซ็ตรหัสผ่าน

---

## คู่มือการใช้งาน

### 1. เข้าสู่ระบบ (index.php)
- กรอก **ชื่อผู้ใช้** และ **รหัสผ่าน** แล้วกด "เข้าสู่ระบบ"
- Admin จะถูก redirect ไปหน้า `admin.php`
- User ทั่วไปจะถูก redirect ไปหน้า `app.php`

### 2. สมัครสมาชิก
- คลิกแท็บ **"สมัครสมาชิก"**
- กรอกชื่อ, ชื่อผู้ใช้ (≥3 ตัว), รหัสผ่าน (≥6 ตัว)
- หลังสมัครแล้ว **ต้องรอ Admin อนุมัติ** ก่อนเข้าใช้งานได้

---

### 3. ฟังก์ชันหลัก (app.php)

#### 📥 รับเข้าสินค้า (Scan In)
1. กดเมนู "รับเข้าสินค้า"
2. สแกน QR Code ที่มีรูปแบบ: `SKU|LOT|QTY|EXPIRY`
   - ตัวอย่าง: `SKU-101|L-001|50|2025-12-31`
3. ตรวจสอบข้อมูลแล้วกด "ยืนยันเข้าสต๊อก"

#### 📤 จ่ายออกสินค้า (Scan Out)
1. กดเมนู "จ่ายออกสินค้า"
2. สแกน QR หรือพิมพ์รหัส Lot/SKU ในช่องค้นหา
3. ระบบจะแนะนำ Lot ตามหลัก **FEFO** (First Expiry, First Out)
4. ระบุจำนวน แล้วกด "ตัดสต๊อก"

#### 🖨️ สร้าง QR Code
1. กรอก SKU, ชื่อสินค้า, Lot, จำนวน, วันหมดอายุ
2. กด "เพิ่มลงรายการพิมพ์"
3. เพิ่มรายการได้หลายรายการ แล้วกด "สั่งพิมพ์คิวทั้งหมด"

#### 📋 คลังสินค้า
- ดูยอดคงเหลือแยกตาม Lot ทั้งหมด

#### 📊 แดชบอร์ด
- ดูยอดรวมสต๊อกทั้งหมด
- ดูสินค้าที่ใกล้หมดอายุ (ภายใน 60 วัน)

#### 🕒 ประวัติรายการ
- ดู log ทุกรายการ IN/OUT
- Export เป็น Excel ได้ 3 รูปแบบ:
  - ประวัติรายการเท่านั้น
  - ยอดคงเหลือเท่านั้น
  - ทั้งหมด (หลายชีต)

---

### 4. Admin Panel (admin.php)

เข้าถึงได้จากปุ่ม "⚙️ หลังบ้าน" ในหน้าแอปหลัก หรือไปที่ `admin.php` โดยตรง

#### แท็บ ⏳ รออนุมัติ
- แสดงรายชื่อสมาชิกที่สมัครใหม่รอการอนุมัติ
- กด **"อนุมัติ"** เพื่อให้เข้าใช้งานได้
- กด **"ปฏิเสธ"** เพื่อระงับบัญชี

#### แท็บ 👥 สมาชิกทั้งหมด
- ดูรายชื่อผู้ใช้ทั้งหมด พร้อมสถานะ
- สามารถ: อนุมัติ / ระงับ / ลบ / รีเซ็ตรหัสผ่าน

#### แท็บ 📦 สินค้า
- ดูรายการ SKU และชื่อสินค้าทั้งหมดในระบบ

#### แท็บ 🗄️ คลังสินค้า
- ดูสต๊อกทั้งหมดแยก Lot พร้อมไฮไลต์สินค้าใกล้หมดอายุ

#### แท็บ 📋 Logs
- ดูประวัติรายการ IN/OUT ทั้งหมด
- สามารถล้างประวัติทั้งหมดได้

---

## ระบบจัดเก็บข้อมูล

ข้อมูลถูกเก็บในไฟล์ JSON ในโฟลเดอร์ `data/`:

| ไฟล์ | เนื้อหา |
|------|--------|
| `users.json` | บัญชีผู้ใช้ (username, password hash, role, status) |
| `products.json` | รายการ SKU และชื่อสินค้า |
| `batches.json` | สต๊อกแยก Lot (sku, lot, qty, exp_date) |
| `logs.json` | ประวัติรายการ IN/OUT ทั้งหมด |

**Export Excel:** ใช้ปุ่ม Export ในหน้า "ประวัติรายการ" เพื่อดาวน์โหลดข้อมูลเป็นไฟล์ `.xlsx`

---

## ความปลอดภัย

- รหัสผ่านถูก hash ด้วย `password_hash()` (bcrypt) — ไม่เก็บ plain text
- โฟลเดอร์ `data/` ถูกปิดกั้นด้วย `.htaccess` (Deny from all)
- ทุก API endpoint ตรวจสอบ PHP Session ก่อน
- หน้า `admin.php` และ `api/admin.php` ตรวจสอบ `role=admin` เพิ่มเติม

---

## การอัปโหลดขึ้น Git

```bash
# สร้าง .gitignore ก่อน (ไม่ต้อง commit ไฟล์ข้อมูล)
cat > .gitignore << EOF
data/users.json
data/products.json
data/batches.json
data/logs.json
EOF

git init
git add .
git commit -m "Initial commit: SKU Smart Inventory with auth & admin panel"
git remote add origin <your-repo-url>
git push -u origin main
```

> **หมายเหตุ:** ไม่ควร commit ไฟล์ `data/*.json` ที่มีข้อมูลจริงขึ้น Git เพราะอาจมีข้อมูลผู้ใช้ที่เป็นความลับ

---

## แก้ไขปัญหาที่พบบ่อย

| ปัญหา | วิธีแก้ |
|-------|--------|
| เข้าเว็บแล้ว redirect ไม่ถูก | ตรวจสอบว่า PHP session ทำงานได้ (ต้องรันผ่าน localhost ไม่ใช่เปิดไฟล์โดยตรง) |
| บันทึกข้อมูลไม่ได้ | ตรวจสอบสิทธิ์ write ของโฟลเดอร์ `data/` |
| กล้องไม่เปิด | ต้องใช้ HTTPS หรือ localhost เท่านั้น (ข้อกำหนดของเบราว์เซอร์) |
| ไม่เห็นไฟล์ data/ | ถูกปิดกั้นโดย .htaccess ซึ่งเป็นเรื่องปกติและถูกต้อง |
