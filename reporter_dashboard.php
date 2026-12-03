<?php
declare(strict_types=1);

require "db.php";
require "auth.php";

$user = require_role($pdo, ["reporter"]);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$fullName = trim((string) ($user["full_name"] ?? "Reporter"));
$initials = "";
foreach (preg_split('/\s+/', $fullName) as $part) {
    if ($part !== "") {
        $initials .= mb_substr($part, 0, 1);
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}
$initials = mb_strtoupper($initials ?: "R");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report an Animal in Need - ANI Care</title>
    <link rel="stylesheet" href="reporter_dashboard.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="brand-title">♥ ANI Care</div>
                <div class="brand-subtitle">Rescue Portal</div>
            </div>

            <nav class="sidebar-nav" aria-label="Reporter Navigation">
                <a href="reporter_dashboard.php" class="nav-item active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 11l18-5v12L3 13v-2z"></path>
                        <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
                    </svg>
                    <span>Report Animal</span>
                </a>

                <a href="#track-report" class="nav-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <span>Track Report</span>
                </a>

                <a href="#find-rescuer" class="nav-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    <span>Find Rescuer</span>
                </a>

                <a href="#our-rescuers" class="nav-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="4" r="2"></circle>
                        <circle cx="18" cy="8" r="2"></circle>
                        <circle cx="20" cy="16" r="2"></circle>
                        <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                    </svg>
                    <span>Our Rescuers</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <div class="main-wrapper">
            <header class="topbar">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu">☰</button>

                <div class="topbar-right">
                    <div class="user-menu">
                        <button type="button" class="user-trigger" id="userTrigger">
                            <span class="user-avatar"><?= e($initials) ?></span>
                            <span><?= e(mb_strtoupper($fullName)) ?></span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class="user-dropdown" id="userDropdown">
                            <a href="logout.php">Sign out</a>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content">
                <div class="page-header">
                    <div class="page-title-row">
                        <span class="page-title-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 11l18-5v12L3 13v-2z"></path>
                                <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
                            </svg>
                        </span>
                        <h1>Report an Animal in Need</h1>
                    </div>
                    <p class="page-subtitle">Help us rescue and care for animals in distress.</p>
                </div>

                <form id="reportForm" class="report-form" novalidate>
                    <!-- Card 1: Animal Information -->
                    <section class="card">
                        <div class="card-header">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="7" cy="6.5" r="2"></circle>
                                <circle cx="12" cy="5" r="2"></circle>
                                <circle cx="17" cy="6.5" r="2"></circle>
                                <circle cx="5" cy="11.5" r="1.8"></circle>
                                <path d="M12 10c-3 0-5.5 2.4-5.5 5.2 0 1.8 1.4 3.3 3.2 3.3 1 0 1.6-.4 2.3-.4s1.3.4 2.3.4c1.8 0 3.2-1.5 3.2-3.3C17.5 12.4 15 10 12 10z"></path>
                            </svg>
                            <h2>Animal Information</h2>
                        </div>

                        <div class="animal-grid">
                            <div>
                                <div class="field-row">
                                    <div class="field-group">
                                        <label class="field-label" for="animal_type">
                                            Animal Type <span class="required">*</span>
                                        </label>
                                        <div class="select-wrap">
                                            <span class="select-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="currentColor">
                                                    <circle cx="7" cy="6.5" r="2"></circle>
                                                    <circle cx="12" cy="5" r="2"></circle>
                                                    <circle cx="17" cy="6.5" r="2"></circle>
                                                    <path d="M12 10c-3 0-5.5 2.4-5.5 5.2 0 1.8 1.4 3.3 3.2 3.3 1 0 1.6-.4 2.3-.4s1.3.4 2.3.4c1.8 0 3.2-1.5 3.2-3.3C17.5 12.4 15 10 12 10z"></path>
                                                </svg>
                                            </span>
                                            <select id="animal_type" name="animal_type" required>
                                                <option value="">Select animal type</option>
                                                <option value="dogs">Dogs</option>
                                                <option value="cats">Cats</option>
                                                <option value="birds">Birds</option>
                                                <option value="small_mammals">Small mammals</option>
                                                <option value="others">Others</option>
                                            </select>
                                        </div>
                                        <small class="field-error" id="animalTypeError"></small>
                                    </div>

                                    <div class="field-group">
                                        <label class="field-label" for="condition">
                                            Condition <span class="required">*</span>
                                        </label>
                                        <div class="select-wrap">
                                            <span class="select-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="3" y="6" width="18" height="14" rx="2"></rect>
                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                    <line x1="12" y1="10" x2="12" y2="16"></line>
                                                    <line x1="9" y1="13" x2="15" y2="13"></line>
                                                </svg>
                                            </span>
                                            <select id="condition" name="condition" required>
                                                <option value="">Select condition</option>
                                                <option value="injured">Injured</option>
                                                <option value="sick">Sick</option>
                                                <option value="stray">Stray / Abandoned</option>
                                                <option value="trapped">Trapped</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <small class="field-error" id="conditionError"></small>
                                    </div>
                                </div>

                                <div class="age-group">
                                    <span class="field-label">Approximate Age</span>
                                    <div class="radio-row">
                                        <label class="radio-option">
                                            <input type="radio" name="age" value="baby">
                                            <span>Baby</span>
                                        </label>
                                        <label class="radio-option">
                                            <input type="radio" name="age" value="young">
                                            <span>Young</span>
                                        </label>
                                        <label class="radio-option">
                                            <input type="radio" name="age" value="adult">
                                            <span>Adult</span>
                                        </label>
                                        <label class="radio-option">
                                            <input type="radio" name="age" value="old">
                                            <span>Old</span>
                                        </label>
                                        <label class="radio-option">
                                            <input type="radio" name="age" value="unknown">
                                            <span>Unknown</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <aside class="puppy-card">
                                <img src="reporter_puppy.png" alt="Puppy waiting for care">
                                <p class="puppy-caption">Help them get the care they deserve <span>♥</span></p>
                            </aside>
                        </div>
                    </section>

                    <!-- Card 2: Location -->
                    <section class="card">
                        <div class="card-header">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"></path>
                            </svg>
                            <h2>Location</h2>
                        </div>

                        <div class="location-grid">
                            <div class="location-actions">
                                <span class="field-label">Your Location <span class="required">*</span></span>
                                <input type="hidden" id="latitude" name="latitude">
                                <input type="hidden" id="longitude" name="longitude">

                                <button type="button" class="btn-location" id="useLocationBtn">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="3"></circle>
                                        <path d="M12 2v3"></path>
                                        <path d="M12 19v3"></path>
                                        <path d="M2 12h3"></path>
                                        <path d="M19 12h3"></path>
                                        <circle cx="12" cy="12" r="7"></circle>
                                    </svg>
                                    <span>Use My Location</span>
                                </button>

                                <p id="locationStatus" class="location-status" aria-live="polite"></p>
                                <small class="field-error" id="locationError"></small>
                            </div>

                            <div class="map-preview" aria-label="Location map preview">
                                <svg id="mapSvg" class="map-svg" viewBox="0 0 320 160" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                    <rect width="320" height="160" fill="#e7ede2"></rect>
                                    <path d="M0 36 Q 80 18, 160 44 T 320 30" fill="none" stroke="#f7f5ef" stroke-width="8"></path>
                                    <path d="M20 0 L 95 160" fill="none" stroke="#f7f5ef" stroke-width="6"></path>
                                    <path d="M140 0 L 185 160" fill="none" stroke="#f7f5ef" stroke-width="7"></path>
                                    <path d="M0 105 Q 110 92, 220 120 T 320 96" fill="none" stroke="#f7f5ef" stroke-width="8"></path>
                                    <path d="M185 160 C 215 110, 240 125, 295 75 C 308 62, 315 58, 320 55" fill="none" stroke="#cde1ec" stroke-width="14"></path>
                                    <rect x="35" y="52" width="44" height="30" rx="6" fill="#dce6d5"></rect>
                                    <rect x="200" y="20" width="52" height="34" rx="6" fill="#dce6d5"></rect>
                                    <rect x="108" y="64" width="48" height="28" rx="6" fill="#ede9df"></rect>
                                </svg>
                                <div class="map-pin" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"></path>
                                    </svg>
                                </div>
                                <div class="map-controls">
                                    <button type="button" id="zoomInBtn" aria-label="Zoom in">+</button>
                                    <button type="button" id="zoomOutBtn" aria-label="Zoom out">−</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Card 3: Additional Details -->
                    <section class="card" id="additionalDetails" hidden>
                        <div class="card-header">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            <h2>Additional Details</h2>
                        </div>

                        <div class="details-grid">
                            <div class="field-group">
                                <label class="field-label" for="description">
                                    Description <span class="required">*</span>
                                </label>
                                <textarea id="description" name="description" rows="4" maxlength="1000" placeholder="Describe the situation in detail..." required></textarea>
                                <small class="field-error" id="descriptionError"></small>
                            </div>

                            <div class="field-group">
                                <span class="field-label">
                                    Upload Photo <span class="label-optional">(Optional)</span>
                                </span>
                                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" hidden>
                                <div class="upload-zone" id="uploadZone" role="button" tabindex="0" aria-label="Upload animal photo">
                                    <span class="upload-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                    </span>
                                    <span class="upload-title" id="uploadLabel">Click to upload or drag and drop</span>
                                    <span class="upload-hint" id="uploadHint">JPG, PNG (Max 5MB)</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Info Notice -->
                    <div class="info-banner">
                        <span class="info-icon" aria-hidden="true">i</span>
                        <p>Your report will be matched with the most suitable rescuer based on animal type, location and their capabilities.</p>
                    </div>

                    <p id="formMessage" class="form-message" role="status" aria-live="polite"></p>

                    <!-- Action Buttons -->
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" id="cancelBtn">
                            <span aria-hidden="true">←</span>
                            <span>Cancel</span>
                        </button>
                        <button type="submit" class="btn-submit">
                            <span>Submit Report</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="reporter_dashboard.js"></script>
</body>
</html>
