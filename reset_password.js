const form = document.getElementById("resetForm");
const message = document.getElementById("formMessage");
const emailInput = document.getElementById("email");
const otpInput = document.getElementById("otp");
const passwordInput = document.getElementById("password");
const confirmPasswordInput = document.getElementById("confirmPassword");
const button = form.querySelector('button[type="submit"]');

// Check URL params for prefilled email
const params = new URLSearchParams(window.location.search);
const emailParam = params.get("email");
if (emailParam) {
    emailInput.value = emailParam;
}

function clearErrors() {
    document.querySelectorAll(".error").forEach(el => el.textContent = "");
    message.textContent = "";
}

function showMessage(text, color = "red") {
    message.textContent = text;
    message.style.color = color;
}

form.addEventListener("submit", async function (event) {
    event.preventDefault();
    clearErrors();

    const email = emailInput.value.trim();
    const otp = otpInput.value.trim();
    const password = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;

    let valid = true;

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        document.getElementById("emailError").textContent = "Please enter a valid email address.";
        valid = false;
    }

    if (!otp || !/^\d{6}$/.test(otp)) {
        document.getElementById("otpError").textContent = "Please enter the 6-digit OTP code.";
        valid = false;
    }

    if (!password || password.length < 8) {
        document.getElementById("passwordError").textContent = "Password must be at least 8 characters long.";
        valid = false;
    }

    if (password !== confirmPassword) {
        document.getElementById("confirmError").textContent = "The passwords do not match.";
        valid = false;
    }

    if (!valid) return;

    button.disabled = true;
    button.textContent = "Resetting Password...";

    const formData = new FormData(form);

    try {
        const response = await fetch("reset_password.php", {
            method: "POST",
            body: formData
        });

        const responseText = await response.text();
        let data;

        try {
            data = JSON.parse(responseText);
        } catch (e) {
            console.error("Non-JSON response:", responseText);
            showMessage("Server returned an invalid response. Please try again.");
            return;
        }

        if (response.ok && data.success) {
            showMessage(data.message + " Redirecting to login...", "green");
            form.reset();
            form.style.display = "none";

            setTimeout(() => {
                window.location.href = "login.html";
            }, 2000);
        } else {
            showMessage(data.message || "Unable to reset password. Please check your OTP and try again.", "red");
        }

    } catch (error) {
        console.error("Reset error:", error);
        showMessage("Unable to connect to the server. Please try again.");
    } finally {
        button.disabled = false;
        button.textContent = "Reset Password";
    }
});
