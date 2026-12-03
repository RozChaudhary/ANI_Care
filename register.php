<?php
declare(strict_types=1);

require "db.php";
require "auth.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "field" => "formMessage",
        "message" => "Invalid request."
    ]);
    exit;
}

if (!csrf_verify($_POST["csrf_token"] ?? null)) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "field" => "formMessage",
        "message" => "Your session expired. Please refresh the page and try again."
    ]);
    exit;
}

$name = trim($_POST["full_name"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirm = $_POST["confirm_password"] ?? "";
$role = $_POST["role"] ?? "";

if ($name === "" || strlen($name) > 100) {
    $field = "nameError";
    $message = "Enter a valid name.";

} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    $field = "emailError";
    $message = "Enter a valid email address.";

} elseif (strlen($password) < 8 || strlen($password) > 1024) {
    $field = "passwordError";
    $message = "Password must contain at least 8 characters.";

} elseif ($password !== $confirm) {
    $field = "confirmError";
    $message = "Passwords do not match.";

} elseif (!in_array($role, ["reporter", "provider"], true)) {
    $field = "roleError";
    $message = "Choose a valid account type.";

} else {
    $provider = null;

    if ($role === "provider") {
        $provider = [
            "organization_name" => trim($_POST["organization_name"] ?? ""),
            "provider_role"     => trim($_POST["provider_role"] ?? ""),
            "animal_type"       => trim($_POST["animal_type"] ?? ""),
            "service_area"      => trim($_POST["service_area"] ?? ""),
            "emergency_support" => trim($_POST["emergency_support"] ?? ""),
            "contact"           => trim($_POST["contact"] ?? ""),
            "transportation"    => trim($_POST["transportation"] ?? ""),
        ];

        if ($provider["organization_name"] === "" || strlen($provider["organization_name"]) > 150) {
            $field = "organizationError";
            $message = "Enter a valid organization name.";
        } elseif (!in_array($provider["provider_role"], ["vet", "shelter", "rescue", "other"], true)) {
            $field = "providerRoleError";
            $message = "Choose a valid provider role.";
        } elseif (!in_array($provider["animal_type"], ["dogs", "cats", "birds", "small_mammals", "others"], true)) {
            $field = "animalTypeError";
            $message = "Choose a valid animal type.";
        } elseif ($provider["service_area"] === "" || strlen($provider["service_area"]) > 150) {
            $field = "serviceAreaError";
            $message = "Enter a valid service area.";
        } elseif (!in_array($provider["emergency_support"], ["yes", "no"], true)) {
            $field = "emergencyError";
            $message = "Choose a valid emergency support option.";
        } elseif ($provider["contact"] === "" || strlen($provider["contact"]) > 50) {
            $field = "contactError";
            $message = "Enter a valid contact number.";
        } elseif (!in_array($provider["transportation"], ["available", "not_available"], true)) {
            $field = "transportationError";
            $message = "Choose a valid transportation option.";
        }
    }

    if (isset($field)) {
        // fall through to the error response below
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                echo json_encode([
                    "success" => false,
                    "field" => "emailError",
                    "message" => "This email is already registered."
                ]);
                exit;
            }

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $email, $hashedPassword, $role]);
            $userId = (int) $pdo->lastInsertId();

            if ($role === "provider") {
                $stmt = $pdo->prepare(
                    "INSERT INTO provider_profiles
                     (user_id, organization_name, provider_role, animal_type,
                      service_area, emergency_support, contact, transportation)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $userId,
                    $provider["organization_name"],
                    $provider["provider_role"],
                    $provider["animal_type"],
                    $provider["service_area"],
                    $provider["emergency_support"],
                    $provider["contact"],
                    $provider["transportation"]
                ]);
            }

            $pdo->commit();

            echo json_encode([
                "success" => true,
                "message" => "Registration successful. You can log in."
            ]);
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            http_response_code(500);

            echo json_encode([
                "success" => false,
                "field" => "formMessage",
                "message" => "Registration failed. Please try again."
            ]);
            exit;
        }
    }
}

echo json_encode([
    "success" => false,
    "field" => $field,
    "message" => $message
]);