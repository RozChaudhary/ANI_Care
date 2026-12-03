const form = document.getElementById("registerForm");

const roleSelect = document.getElementById("role");
const providerFields = document.getElementById("providerFields");
const providerInputs = providerFields.querySelectorAll("input, select");

async function loadCsrfToken() {
    try {
        const response = await fetch("token.php", { cache: "no-store" });
        const data = await response.json();
        document.getElementById("csrfToken").value = data.csrf_token || "";
    } catch (error) {
        console.error(error);
    }
}

function setProviderRequired(required) {
    providerFields.hidden = !required;
    providerInputs.forEach(function (input) {
        if (required) {
            input.setAttribute("required", "required");
        } else {
            input.removeAttribute("required");
        }
    });
}

roleSelect.addEventListener("change", function () {
    setProviderRequired(roleSelect.value === "provider");
});

function setError(id, message) {
    const el = document.getElementById(id);
    if (el) {
        el.textContent = message || "";
    }
}

function clearErrors() {
    document.querySelectorAll(".error").forEach(function (el) {
        el.textContent = "";
    });
    document.getElementById("formMessage").textContent = "";
}

function validateProvider() {
    let valid = true;

    const organization = document.getElementById("organization_name").value.trim();
    const providerRole = document.getElementById("provider_role").value;
    const animalType = document.getElementById("animal_type").value;
    const serviceArea = document.getElementById("service_area").value.trim();
    const emergency = document.getElementById("emergency_support").value;
    const contact = document.getElementById("contact").value.trim();
    const transportation = document.getElementById("transportation").value;

    if (!organization || organization.length > 150) {
        setError("organizationError", "Please enter your organization name.");
        valid = false;
    }
    if (!providerRole) {
        setError("providerRoleError", "Please select your provider role.");
        valid = false;
    }
    if (!animalType) {
        setError("animalTypeError", "Please select an animal type.");
        valid = false;
    }
    if (!serviceArea || serviceArea.length > 150) {
        setError("serviceAreaError", "Please enter your service area.");
        valid = false;
    }
    if (!emergency) {
        setError("emergencyError", "Please select an option.");
        valid = false;
    }
    if (!contact || contact.length > 50) {
        setError("contactError", "Please enter a contact number.");
        valid = false;
    }
    if (!transportation) {
        setError("transportationError", "Please select an option.");
        valid = false;
    }

    return valid;
}

form.addEventListener("submit", async function (event) {
    event.preventDefault();

    clearErrors();

    const name = document.getElementById("full_name").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;
    const confirm = document.getElementById("confirm_password").value;
    const role = roleSelect.value;

    const formMessage = document.getElementById("formMessage");
    let valid = true;

    if (!name || name.length > 100) {
        setError("nameError", "Please enter a valid name.");
        valid = false;
    }

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
        || email.length > 255) {
        setError("emailError", "Please enter a valid email address.");
        valid = false;
    }

    if (password.length < 8) {
        setError("passwordError", "Password must contain at least 8 characters.");
        valid = false;
    }

    if (password !== confirm) {
        setError("confirmError", "Passwords do not match.");
        valid = false;
    }

    if (!["reporter", "provider"].includes(role)) {
        setError("roleError", "Please choose an account type.");
        valid = false;
    }

    if (role === "provider" && !validateProvider()) {
        valid = false;
    }

    if (!valid) return;

    const button = form.querySelector('button[type="submit"]');
    const originalLabel = button.textContent;
    button.disabled = true;
    button.textContent = "Creating Account...";

    try {
        if (!document.getElementById("csrfToken").value) {
            await loadCsrfToken();
        }

        const response = await fetch("register.php", {
            method: "POST",
            body: new FormData(form)
        });

        const result = await response.json();

        if (result.success) {
            formMessage.textContent = result.message;
            formMessage.style.color = "#2e7d32";
            form.reset();
            setProviderRequired(false);
        } else {
            const errorElement = document.getElementById(result.field);

            if (errorElement && errorElement.classList.contains("error")) {
                errorElement.textContent = result.message;
            } else {
                formMessage.textContent = result.message;
                formMessage.style.color = "red";
            }
        }
    } catch (error) {
        formMessage.textContent =
            "Unable to connect to the server. Please try again.";
        formMessage.style.color = "red";
        console.error(error);
    } finally {
        button.disabled = false;
        button.textContent = originalLabel;
    }
});

loadCsrfToken();