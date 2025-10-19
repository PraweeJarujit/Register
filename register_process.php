<?php
require __DIR__ . '/config_mysqli.php';
require __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: register.php'); exit;
}
if (!csrf_check($_POST['csrf'] ?? '')) {
  $_SESSION['flash'] = 'Invalid request. Please try again.';
  header('Location: register.php'); exit;
}

$email           = trim($_POST['email'] ?? '');
$display_name    = trim($_POST['display_name'] ?? '');
$pass            = $_POST['password'] ?? '';
$confirm_pass    = $_POST['confirm_password'] ?? '';

// 1. ตรวจสอบความถูกต้องของข้อมูลเบื้องต้น
if ($email === '' || $pass === '' || $confirm_pass === '') {
  $_SESSION['flash'] = 'Email, password, and confirmation are required.';
  header('Location: register.php'); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash'] = 'Invalid email format.';
    header('Location: register.php'); exit;
}
if ($pass !== $confirm_pass) {
  $_SESSION['flash'] = 'Passwords do not match.';
  header('Location: register.php'); exit;
}
if (strlen($pass) < 8) {
  $_SESSION['flash'] = 'Password must be at least 8 characters long.';
  header('Location: register.php'); exit;
}
// 2. ตรวจสอบว่าอีเมลถูกใช้แล้วหรือไม่
try {
  $stmt = $mysqli->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $stmt->bind_result($count);
  $stmt->fetch();
  $stmt->close();

  if ($count > 0) {
    $_SESSION['flash'] = 'This email is already registered.';
    header('Location: register.php'); exit;
  }

  // 3. สร้างรหัสผ่านที่ถูกแฮช (Hash Password)
  $password_hash = password_hash($pass, PASSWORD_DEFAULT);

  // 4. บันทึกผู้ใช้ใหม่ลงในฐานข้อมูล
  $stmt = $mysqli->prepare('INSERT INTO users (email, display_name, password_hash, created_at) VALUES (?, ?, ?, NOW())');
  // 'sss' คือ string, string, string สำหรับ email, display_name, password_hash ตามลำดับ
  $stmt->bind_param('sss', $email, $display_name, $password_hash);

  if ($stmt->execute()) {
    $_SESSION['success'] = 'Registration successful! You can now sign in.';
    header('Location: login.php'); exit; // ไปหน้า login เมื่อสำเร็จ
  } else {
    $_SESSION['flash'] = 'Registration failed due to a database error.';
    header('Location: register.php'); exit;
  }
  $stmt->close();

} catch (Throwable $e) {
  // บันทึก error เต็มๆ สำหรับผู้ดูแลระบบ
  // error_log('Registration Error: ' . $e->getMessage()); 
  $_SESSION['flash'] = 'Server error. Please try again.';
  header('Location: register.php'); exit;
}
?>