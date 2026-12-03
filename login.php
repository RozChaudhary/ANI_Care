<?php
declare(strict_types=1);

require "db.php";
require "auth.php";

auth_start_session();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit;
}

if (!csrf_verify($_POST["csrf_token"] ?? null)) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Your session expired. Please refresh the page and try again."
    ]);

    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    echo json_encode([
        "success" => false,
        "message" => "Please enter your email and password."
    ]);

    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, password, role
        FROM users
        WHERE email = ?"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user["password"])) {
        echo json_encode([
            "success" => false,
            "message" => "Incorrect email or password."
        ]);

        exit;
    }

    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["email"] = $user["email"];
    $_SESSION["role"] = $user["role"];

    $redirect = $user["role"] === "provider"
        ? "provider_dashboard.php"
        : "reporter_dashboard.php";

    echo json_encode([
        "success" => true,
        "message" => "Login successful. Welcome, " . $user["full_name"] . ".",
        "redirect" => $redirect
    ]);

    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);

    exit;
}