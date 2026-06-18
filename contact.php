<?php
// ═══════════════════════════════════════════
//  SELLEROO — فرم مشاوره (PHPMailer + Gmail SMTP)
// ═══════════════════════════════════════════

// ── تنظیمات ──────────────────────────────
$GMAIL_USER = "amirf200282@gmail.com";   // جیمیل شما
$GMAIL_PASS = "YOUR_APP_PASSWORD_HERE";  // App Password جیمیل (16 رقم)
$ADMIN_EMAIL = "amirf200282@gmail.com";  // ایمیل دریافت
$SAVE_FILE   = __DIR__ . "/leads.json";
// ─────────────────────────────────────────

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
    exit;
}

function clean($val) {
    return htmlspecialchars(strip_tags(trim($val ?? "")), ENT_QUOTES, "UTF-8");
}

$name    = clean($_POST["name"]    ?? "");
$phone   = clean($_POST["phone"]   ?? "");
$status  = clean($_POST["status"]  ?? "");
$message = clean($_POST["message"] ?? "");
$time    = date("Y-m-d H:i:s");
$ip      = $_SERVER["REMOTE_ADDR"] ?? "unknown";

$errors = [];
if (mb_strlen($name) < 2)   $errors[] = "نام وارد نشده است";
if (mb_strlen($phone) < 10) $errors[] = "شماره تماس صحیح نیست";
if (empty($status))          $errors[] = "وضعیت انتخاب نشده است";

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => implode(" | ", $errors)]);
    exit;
}


$record = [
    "id"      => uniqid("lead_"),
    "time"    => $time,
    "name"    => $name,
    "phone"   => $phone,
    "status"  => $status,
    "message" => $message,
    "ip"      => $ip,
];

// ── ذخیره در فایل ────────────────────────
$saved = false;
try {
    $leads = [];
    if (file_exists($SAVE_FILE)) {
        $leads = json_decode(file_get_contents($SAVE_FILE), true) ?? [];
    }
    $leads[] = $record;
    $saved = file_put_contents(
        $SAVE_FILE,
        json_encode($leads, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    ) !== false;
} catch (Exception $e) {}

// ── ارسال با SMTP دستی ───────────────────
function smtp_mail($to, $subject, $body, $gmail_user, $gmail_pass) {
    $smtp_host = "ssl://smtp.gmail.com";
    $smtp_port = 465;

    $socket = fsockopen($smtp_host, $smtp_port, $errno, $errstr, 10);
    if (!$socket) return false;

    $read = fgets($socket, 1024);

    $cmds = [
        "EHLO selleroo.ir",
        "AUTH LOGIN",
        base64_encode($gmail_user),
        base64_encode($gmail_pass),
        "MAIL FROM: <$gmail_user>",
        "RCPT TO: <$to>",
        "DATA",
    ];

    foreach ($cmds as $cmd) {
        fputs($socket, $cmd . "\r\n");
        $read = fgets($socket, 1024);
        if ($cmd === "DATA" && strpos($read, "354") === false) { fclose($socket); return false; }
        if ($cmd !== "DATA" && substr($read, 0, 1) !== "2" && substr($read, 0, 1) !== "3") { fclose($socket); return false; }
    }

    $msg  = "From: Selleroo <$gmail_user>\r\n";
    $msg .= "To: <$to>\r\n";
    $msg .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $msg .= "MIME-Version: 1.0\r\n";
    $msg .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $msg .= $body . "\r\n.\r\n";

    fputs($socket, $msg);
    $read = fgets($socket, 1024);
    fputs($socket, "QUIT\r\n");
    fclose($socket);

    return strpos($read, "250") !== false;
}

$subject  = "[Selleroo] درخواست مشاوره جدید — $name";
$body  = "سلام امیر،\n\n";
$body .= "یک درخواست مشاوره جدید از سایت Selleroo:\n\n";
$body .= "──────────────────\n";
$body .= "نام:     $name\n";
$body .= "شماره:   $phone\n";
$body .= "وضعیت:   $status\n";
$body .= "پیام:    " . ($message ?: "—") . "\n";
$body .= "──────────────────\n";
$body .= "زمان:    $time\n";
$body .= "شناسه:   {$record['id']}\n";

$mail_sent = smtp_mail($ADMIN_EMAIL, $subject, $body, $GMAIL_USER, $GMAIL_PASS);

if ($saved || $mail_sent) {
    echo json_encode([
        "success" => true,
        "message" => "درخواست شما با موفقیت ثبت شد. به زودی تماس می‌گیریم!",
        "id"      => $record["id"],
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "خطا در ثبت. لطفاً مستقیم تماس بگیرید.",
    ]);
}
?>
