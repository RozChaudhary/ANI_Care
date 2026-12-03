const form = document.getElementById("forgotform");
const message = document.getElementById("formMessage");
const emailInput = document.getElementById("email");
const emailError = document.getElementById("emailError");
const submitButton = form.querySelector('button[type="submit"]');

form.addEventListener("submit", async function (event) {
    event.preventDefault();

    emailError.textContent = "";
    message.textContent = "";

    const email = emailInput.value.trim();

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        emailError.textContent = "Please enter a valid email address.";
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = "Sending OTP...";

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form)
        });

        const responseText = await response.text();
        console.log("HTTP Status:", response.status);
        console.log("PHP Response:", responseText);

        let data;
        try {
            data = JSON.parse(responseText);
        } catch (error) {
            message.textContent = "Server returned an invalid response. Check Console (F12).";
            message.style.color = "red";
            return;
        }

        if (response.ok && data.success) {
            message.textContent = data.message + " Redirecting to reset password...";
            message.style.color = "green";

            setTimeout(() => {
                window.location.href = "reset_password.html?email=" + encodeURIComponent(email);
            }, 1500);
        } else {
            message.textContent = data.message || "Something went wrong. Please try again.";
            message.style.color = "red";
        }

    } catch (error) {
        console.error("Forgot password error:", error);
        message.textContent = "Unable to connect to the server. Please try again.";
        message.style.color = "red";
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = "Send OTP Code";
    }
});
