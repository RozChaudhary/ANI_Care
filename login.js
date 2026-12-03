const form = document.getElementById("LoginForm");
const message = document.getElementById("loginMessage");

async function loadCsrfToken() {
    try {
        const response = await fetch("token.php", { cache: "no-store" });
        const data = await response.json();
        document.getElementById("csrfToken").value = data.csrf_token || "";
    } catch (error) {
        console.error(error);
    }
}

form.addEventListener("submit", async function(event) {
    event.preventDefault();

    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;
    const button = form.querySelector('button[type="submit"]');

    message.textContent = "";
    message.style.color = "#c0392b";
    document.getElementById("emailError").textContent = "";
    document.getElementById("passwordError").textContent = "";

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        document.getElementById("emailError").textContent =
            "Please enter a valid email address.";
        return;
    }

    if (!password) {
        document.getElementById("passwordError").textContent =
            "Please enter your password.";
        return;
    }

    button.disabled = true;
    button.textContent = "Signing In...";

    try {
        if (!document.getElementById("csrfToken").value) {
            await loadCsrfToken();
        }

        const response = await fetch("login.php", {
            method: "POST",
            body: new FormData(form)
        });

        const result = await response.json();

        message.textContent = result.message;
        message.style.color = result.success ? "#2e7d32" : "red";

        if (result.success) {
            form.reset();
            window.location.href = result.redirect || "login.html";
        }

    } catch (error) {
        message.textContent = "Unable to login. Please try again.";
        message.style.color = "red";
        console.error(error);

    } finally {
        button.disabled = false;
        button.textContent = "Sign In to ANI Care ♥";
    }
});

loadCsrfToken();