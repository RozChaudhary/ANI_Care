<?php
declare(strict_types=1);

require "db.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("Referrer-Policy: no-referrer");

function respond(int $status, bool $success, string $message): void
{
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, false, "Method not allowed.");
}

$email = trim($_POST["email"] ?? "");
$otp = trim($_POST["otp"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirmPassword"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, false, "Please enter a valid email address.");
}

if (!preg_match('/^\d{6}$/', $otp)) {
    respond(400, false, "Please enter a valid 6-digit OTP code.");
}

if (strlen($password) < 8 || strlen($password) > 1024) {
    respond(400, false, "Password must be at least 8 characters long.");
}

if ($password !== $confirmPassword) {
    respond(400, false, "The passwords do not match.");
}

$tokenHash = hash("sha256", $otp);

try {
    // Locate the user by email
    $userStmt = $pdo->prepare(
        "SELECT id FROM users WHERE email = :email LIMIT 1"
    );
    $userStmt->execute(["email" => $email]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        respond(400, false, "Invalid email or OTP code.");
    }

    $pdo->beginTransaction();

    // Verify OTP matching user_id and token_hash within validity window
    $stmt = $pdo->prepare(
        "SELECT id, user_id
         FROM password_resets
         WHERE user_id = :user_id
           AND token_hash = :token_hash
           AND expires_at > UTC_TIMESTAMP()
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->execute([
        "user_id" => $user["id"],
        "token_hash" => $tokenHash
    ]);

    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        $pdo->rollBack();
        respond(400, false, "Invalid or expired OTP code. Please request a new one.");
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $update = $pdo->prepare(
        "UPDATE users
         SET password = :password
         WHERE id = :user_id"
    );

    $update->execute([
        "password" => $passwordHash,
        "user_id" => $user["id"]
    ]);

    // Delete every reset record for this user
    $delete = $pdo->prepare(
        "DELETE FROM password_resets
         WHERE user_id = :user_id"
    );

    $delete->execute(["user_id" => $user["id"]]);

    $pdo->commit();

    respond(
        200,
        true,
        "Your password has been reset successfully. You can now log in."
    );

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Password reset failed: " . $e->getMessage());
    respond(500, false, "Unable to reset your password. Please try again.");
}
