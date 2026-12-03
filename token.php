<?php
declare(strict_types=1);

require "auth.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

echo json_encode(["csrf_token" => csrf_token()]);