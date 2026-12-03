const form = document.getElementById("reportForm");
const useLocationBtn = document.getElementById("useLocationBtn");
const locationStatus = document.getElementById("locationStatus");
const latitudeInput = document.getElementById("latitude");
const longitudeInput = document.getElementById("longitude");
const mapSvg = document.getElementById("mapSvg");
const zoomInBtn = document.getElementById("zoomInBtn");
const zoomOutBtn = document.getElementById("zoomOutBtn");
const uploadZone = document.getElementById("uploadZone");
const photoInput = document.getElementById("photo");
const uploadLabel = document.getElementById("uploadLabel");
const uploadHint = document.getElementById("uploadHint");
const cancelBtn = document.getElementById("cancelBtn");
const formMessage = document.getElementById("formMessage");
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
const userTrigger = document.getElementById("userTrigger");
const userDropdown = document.getElementById("userDropdown");

let mapScale = 1;

function showFormMessage(text, type) {
    formMessage.textContent = text;
    formMessage.className = "form-message show " + type;
}

function clearFormMessage() {
    formMessage.textContent = "";
    formMessage.className = "form-message";
}

function clearFieldErrors() {
    document.querySelectorAll(".field-error").forEach(el => {
        el.textContent = "";
    });
}

// Sidebar mobile toggle
if (menuToggle && sidebar) {
    menuToggle.addEventListener("click", () => {
        sidebar.classList.toggle("open");
    });

    document.addEventListener("click", (event) => {
        if (
            sidebar.classList.contains("open") &&
            !sidebar.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {
            sidebar.classList.remove("open");
        }
    });
}

// User dropdown toggle
if (userTrigger && userDropdown) {
    userTrigger.addEventListener("click", (event) => {
        event.stopPropagation();
        userDropdown.classList.toggle("open");
    });

    document.addEventListener("click", () => {
        userDropdown.classList.remove("open");
    });
}

// Geolocation button
if (useLocationBtn) {
    useLocationBtn.addEventListener("click", () => {
        if (!navigator.geolocation) {
            locationStatus.textContent = "Geolocation is not supported by your browser.";
            locationStatus.className = "location-status error-text";
            return;
        }

        locationStatus.textContent = "Detecting your location...";
        locationStatus.className = "location-status";

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const lat = position.coords.latitude.toFixed(5);
                const lng = position.coords.longitude.toFixed(5);
                latitudeInput.value = lat;
                longitudeInput.value = lng;
                locationStatus.textContent = `Location captured (${lat}, ${lng})`;
                locationStatus.className = "location-status captured";
                document.getElementById("locationError").textContent = "";
            },
            () => {
                locationStatus.textContent = "Unable to retrieve your location. Please allow location access.";
                locationStatus.className = "location-status error-text";
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
}

// Map zoom buttons
function applyMapZoom() {
    if (mapSvg) {
        mapSvg.style.transform = `scale(${mapScale})`;
    }
}

if (zoomInBtn) {
    zoomInBtn.addEventListener("click", () => {
        mapScale = Math.min(1.6, +(mapScale + 0.15).toFixed(2));
        applyMapZoom();
    });
}

if (zoomOutBtn) {
    zoomOutBtn.addEventListener("click", () => {
        mapScale = Math.max(1, +(mapScale - 0.15).toFixed(2));
        applyMapZoom();
    });
}

// Photo upload handling
function handleSelectedFile(file) {
    if (!file) return;

    const validTypes = ["image/jpeg", "image/png"];
    const maxSize = 5 * 1024 * 1024;

    if (!validTypes.includes(file.type)) {
        uploadHint.textContent = "Only JPG and PNG images are allowed.";
        photoInput.value = "";
        return;
    }

    if (file.size > maxSize) {
        uploadHint.textContent = "File exceeds 5MB limit.";
        photoInput.value = "";
        return;
    }

    uploadLabel.textContent = file.name;
    uploadHint.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} MB — Ready to upload`;
}

if (uploadZone && photoInput) {
    uploadZone.addEventListener("click", () => photoInput.click());

    uploadZone.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            photoInput.click();
        }
    });

    photoInput.addEventListener("change", () => {
        handleSelectedFile(photoInput.files[0]);
    });

    uploadZone.addEventListener("dragover", (event) => {
        event.preventDefault();
        uploadZone.classList.add("dragover");
    });

    uploadZone.addEventListener("dragleave", () => {
        uploadZone.classList.remove("dragover");
    });

    uploadZone.addEventListener("drop", (event) => {
        event.preventDefault();
        uploadZone.classList.remove("dragover");
        const file = event.dataTransfer.files[0];
        if (file) {
            const dt = new DataTransfer();
            dt.items.add(file);
            photoInput.files = dt.files;
            handleSelectedFile(file);
        }
    });
}

// Cancel button
if (cancelBtn) {
    cancelBtn.addEventListener("click", () => {
        form.reset();
        latitudeInput.value = "";
        longitudeInput.value = "";
        locationStatus.textContent = "";
        locationStatus.className = "location-status";
        uploadLabel.textContent = "Click to upload or drag and drop";
        uploadHint.textContent = "JPG, PNG (Max 5MB)";
        clearFieldErrors();
        clearFormMessage();
    });
}

// Form submission validation
if (form) {
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearFieldErrors();
        clearFormMessage();

        const animalType = document.getElementById("animal_type").value;
        const condition = document.getElementById("condition").value;
        const description = document.getElementById("description").value.trim();

        let isValid = true;

        if (!animalType) {
            document.getElementById("animalTypeError").textContent = "Please select an animal type.";
            isValid = false;
        }

        if (!condition) {
            document.getElementById("conditionError").textContent = "Please select the animal's condition.";
            isValid = false;
        }

        if (!latitudeInput.value || !longitudeInput.value) {
            document.getElementById("locationError").textContent = "Please click 'Use My Location' to share your location.";
            isValid = false;
        }

        if (!description) {
            document.getElementById("descriptionError").textContent = "Please describe the situation in detail.";
            isValid = false;
        }

        if (!isValid) {
            showFormMessage("Please complete all required fields before submitting.", "error");
            return;
        }

        showFormMessage("Your animal rescue report is ready and validated.", "success");
    });
}
