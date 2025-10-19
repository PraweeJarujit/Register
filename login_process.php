<?php
// เรียกไฟล์ตั้งค่าฐานข้อมูลและ Session
require __DIR__ . '/config_mysqli.php';
// เรียกไฟล์ฟังก์ชัน CSRF
require __DIR__ . '/csrf.php';

// ตรวจสอบว่าเป็นการส่งข้อมูลแบบ POST หรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: login.php'); exit;
}

// ตรวจสอบ CSRF Token
if (!csrf_check($_POST['csrf'] ?? '')) {
  $_SESSION['flash'] = 'Invalid request. Please try again.';
  header('Location: login.php'); exit;
}

$email = trim($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';

// ตรวจสอบว่ากรอกข้อมูลครบถ้วนหรือไม่
if ($email === '' || $pass === '') {
  $_SESSION['flash'] = 'Email and password are required.';
  header('Location: login.php'); exit;
}

try {
  // 1. ค้นหาผู้ใช้ด้วยอีเมลโดยใช้ Prepared Statement เพื่อป้องกัน SQL Injection
  $stmt = $mysqli->prepare('SELECT id, email, password_hash, display_name FROM users WHERE email = ? LIMIT 1');
  $stmt->bind_param('s', $email); // 's' คือ string
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();
  $stmt->close();

  // 2. ตรวจสอบรหัสผ่าน
  // ตรวจสอบว่าพบผู้ใช้หรือไม่ และตรวจสอบรหัสผ่านที่แฮชไว้ด้วย password_verify()
  $ok = $user && password_verify($pass, $user['password_hash']);
  
  if (!$ok) {
    // หน่วงเวลาเล็กน้อยเพื่อป้องกันการโจมตีแบบ Brute Force
    usleep(250000); // 250ms
    $_SESSION['flash'] = 'Invalid email or password.';
    header('Location: login.php'); exit;
  }

  // 3. ตั้งค่า Session เมื่อเข้าสู่ระบบสำเร็จ
  $_SESSION['user_id'] = (int)$user['id'];
  // ใช้ display_name ถ้ามี ไม่อย่างนั้นใช้อีเมล
  $_SESSION['user_name'] = $user['display_name'] ?: $user['email'];

  // 4. อัพเดท last_login ในฐานข้อมูล (optional but recommended)
  $stmt2 = $mysqli->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
  $stmt2->bind_param('i', $_SESSION['user_id']); // 'i' คือ integer
  $stmt2->execute();
  $stmt2->close();

  // 5. เปลี่ยนเส้นทางไปยังหน้า Dashboard
  header('Location: dashboard.php'); exit;

} catch (Throwable $e) {
  // หากเกิดข้อผิดพลาดร้ายแรง (เช่น ฐานข้อมูลล่ม)
  // error_log('Login Error: ' . $e->getMessage()); 
  $_SESSION['flash'] = 'Server error. Please try again.';
  header('Location: login.php'); exit;
}
?>