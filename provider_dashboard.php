<?php
declare(strict_types=1);

require "db.php";
require "auth.php";

$user = require_role($pdo, ["provider"]);

$stmt = $pdo->prepare(
    "SELECT organization_name, provider_role, animal_type, service_area,
            emergency_support, contact, transportation
     FROM provider_profiles
     WHERE user_id = :id
     LIMIT 1"
);
$stmt->execute(["id" => $user["id"]]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$providerRoleLabels = [
    "vet" => "Veterinarian",
    "shelter" => "Shelter",
    "rescue" => "Rescue Team",
    "other" => "Other",
];

$animalTypeLabels = [
    "dogs" => "Dogs",
    "cats" => "Cats",
    "birds" => "Birds",
    "small_mammals" => "Small mammals",
    "others" => "Others",
];

$yesNo = ["yes" => "Yes", "no" => "No"];
$transport = ["available" => "Available", "not_available" => "Not available"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescue Provider Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <main class="dashboard">
        <div class="brand">♥ ANI Care Rescue Portal</div>
        <span class="badge">Rescue Provider</span>
        <h1>Welcome, <?= e($user["full_name"]) ?></h1>
        <p class="subtitle">
            Manage your rescue profile and respond to animals in need within your service area.
        </p>

        <div class="profile">
            <dl>
                <dt>Full name</dt>
                <dd><?= e($user["full_name"]) ?></dd>
                <dt>Email</dt>
                <dd><?= e($user["email"]) ?></dd>
                <dt>Organization</dt>
                <dd><?= $profile ? e($profile["organization_name"]) : "Not provided" ?></dd>
                <dt>Provider role</dt>
                <dd><?= $profile ? e($providerRoleLabels[$profile["provider_role"]] ?? $profile["provider_role"]) : "Not provided" ?></dd>
                <dt>Animal type</dt>
                <dd><?= $profile ? e($animalTypeLabels[$profile["animal_type"]] ?? $profile["animal_type"]) : "Not provided" ?></dd>
                <dt>Service area</dt>
                <dd><?= $profile ? e($profile["service_area"]) : "Not provided" ?></dd>
                <dt>Emergency support</dt>
                <dd><?= $profile ? e($yesNo[$profile["emergency_support"]] ?? $profile["emergency_support"]) : "Not provided" ?></dd>
                <dt>Contact</dt>
                <dd><?= $profile ? e($profile["contact"]) : "Not provided" ?></dd>
                <dt>Transportation</dt>
                <dd><?= $profile ? e($transport[$profile["transportation"]] ?? $profile["transportation"]) : "Not provided" ?></dd>
            </dl>
        </div>

        <a class="logout" href="logout.php">Sign out</a>
    </main>
</body>
</html>