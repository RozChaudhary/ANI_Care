<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

header("Content-Type: application/json; charset=UTF-8");

require "db.php";
require "vendor/autoload.php";

$genericMessage = "If the email is registered, a 6-digit OTP code has been sent.";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$email = trim($_POST["email"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);
    exit;
}

$config = require "mail_config.php";

try {
    $stmt = $pdo->prepare(
        "SELECT id, email FROM users WHERE email = :email LIMIT 1"
    );

    $stmt->execute(["email" => $email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            "success" => true,
            "message" => $genericMessage
        ]);
        exit;
    }

    // Generate 6-digit numeric OTP
    $otp = str_pad((string)random_int(100000, 999999), 6, "0", STR_PAD_LEFT);
    $tokenHash = hash("sha256", $otp);

    $pdo->beginTransaction();

    $delete = $pdo->prepare(
        "DELETE FROM password_resets WHERE user_id = :user_id"
    );
    $delete->execute(["user_id" => $user["id"]]);

    $insert = $pdo->prepare(
        "INSERT INTO password_resets
        (user_id, token_hash, expires_at)
        VALUES
        (:user_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE))"
    );

    $insert->execute([
        "user_id" => $user["id"],
        "token_hash" => $tokenHash
    ]);

    $pdo->commit();

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = "smtp-relay.brevo.com";
    $mail->SMTPAuth = true;
    $mail->Username = $config["username"];
    $mail->Password = $config["app_password"];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->CharSet = "UTF-8";
    $mail->setFrom("masterboomer243@gmail.com", $config["from_name"] ?? "ANI Care");
    $mail->addAddress($user["email"]);

    $mail->isHTML(true);
    $mail->Subject = "ANI Care - Password Reset OTP Code";

    $mail->Body = "
        <div style=\"font-family: Arial, sans-serif; max-width: 500px; margin: auto; padding: 25px; border: 1px solid #e0d6d0; border-radius: 12px; background-color: #ffffff;\">
            <h2 style=\"color: #a74328; margin-top: 0;\">♥ ANI Care Rescue Portal</h2>
            <h3 style=\"color: #292321;\">Password Reset Code</h3>
            <p style=\"color: #65564e; font-size: 15px; line-height: 1.5;\">We received a request to reset your password. Use the 6-digit OTP code below to complete the reset process:</p>
            <div style=\"text-align: center; margin: 25px 0;\">
                <span style=\"display: inline-block; font-size: 32px; font-weight: bold; letter-spacing: 6px; color: #a74328; background: #faf8f6; padding: 14px 28px; border: 2px dashed #a74328; border-radius: 8px;\">
                    {$otp}
                </span>
            </div>
            <p style=\"color: #776b65; font-size: 13px; line-height: 1.5;\">This OTP code is valid for <strong>15 minutes</strong> and can only be used once.</p>
            <p style=\"color: #776b65; font-size: 13px; line-height: 1.5;\">If you did not request this, you can safely ignore this email.</p>
            <hr style=\"border: none; border-top: 1px solid #f1e9e4; margin: 20px 0;\">
            <p style=\"color: #999; font-size: 12px; text-align: center;\">ANI Care - Connecting animals with help.</p>
        </div>
    ";

    $mail->AltBody = "ANI Care Password Reset Code: {$otp}\nThis code expires in 15 minutes.\nIf you did not request this, please ignore this email.";

    $mail->send();

    echo json_encode([
        "success" => true,
        "message" => $genericMessage
    ]);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Password reset OTP request failed: " . $e->getMessage());

    if (isset($tokenHash)) {
        try {
            $cleanup = $pdo->prepare(
                "DELETE FROM password_resets WHERE token_hash = :token_hash"
            );
            $cleanup->execute(["token_hash" => $tokenHash]);
        } catch (Throwable $cleanupError) {
            error_log("Password reset cleanup failed: " . $cleanupError->getMessage());
        }
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "We could not process your request right now. Please try again later."
    ]);
    exit;
}
