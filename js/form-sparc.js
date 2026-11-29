
"use strict";

document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("registerForm");
    const successMessage = document.getElementById("successMessage");
    const newRegister = document.getElementById("newRegister");

    if (!form || !successMessage || !newRegister) return;

    const submitButton = form.querySelector(".submit-btn");

    if (!submitButton) {
        console.error("Submit button not found.");
        return;
    }

    const buttonText = submitButton.querySelector("span");

    if (!buttonText) {
        console.error("Submit button text element not found.");
        return;
    }

    const fields = {
        firstName: document.getElementById("firstName"),
        lastName: document.getElementById("lastName"),
        phone: document.getElementById("phone"),
        email: document.getElementById("email"),
        major: document.getElementById("major")
    };

    if (Object.values(fields).some(field => !field)) {
        console.error("One or more form fields are missing.");
        return;
    }

    let isSubmitting = false;

    // Convert Persian and Arabic digits to English
    function normalizeDigits(value) {
        return value
            .replace(/[۰-۹]/g, d =>
                String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))
            )
            .replace(/[٠-٩]/g, d =>
                String("٠١٢٣٤٥٦٧٨٩".indexOf(d))
            );
    }

    function showError(input, message) {
        const group = input.closest(".form-group");
        const error = group?.querySelector(".error-message");

        if (error) error.textContent = message;

        input.style.borderColor = "#ff596d";
        input.setAttribute("aria-invalid", "true");
    }

    function clearError(input) {
        const group = input.closest(".form-group");
        const error = group?.querySelector(".error-message");

        if (error) error.textContent = "";

        input.style.borderColor = "";
        input.removeAttribute("aria-invalid");
    }

    function validateForm() {

        let valid = true;

        Object.values(fields).forEach(clearError);

        const firstName = fields.firstName.value.trim();
        const lastName = fields.lastName.value.trim();

        const phone = normalizeDigits(
            fields.phone.value.trim()
        ).replace(/[\s-]/g, "");

        const email = fields.email.value.trim();
        const major = fields.major.value.trim();

        fields.phone.value = phone;

        if (firstName.length < 2) {
            showError(
                fields.firstName,
                "لطفاً نام معتبر وارد کنید."
            );
            valid = false;
        }

        if (lastName.length < 2) {
            showError(
                fields.lastName,
                "لطفاً نام خانوادگی معتبر وارد کنید."
            );
            valid = false;
        }

        const phoneRegex = /^(09\d{9}|\+989\d{9})$/;

        if (!phoneRegex.test(phone)) {
            showError(
                fields.phone,
                "شماره تماس معتبر وارد کنید."
            );
            valid = false;
        }

        if (!email || !fields.email.checkValidity()) {
            showError(
                fields.email,
                "لطفاً یک ایمیل معتبر وارد کنید."
            );
            valid = false;
        }

        if (major.length < 2) {
            showError(
                fields.major,
                "لطفاً رشته تحصیلی خود را وارد کنید."
            );
            valid = false;
        }

        return valid;
    }

    // Check hCaptcha response
    function validateCaptcha() {

        const captchaResponse = form.querySelector(
            'textarea[name="h-captcha-response"]'
        );

        if (!captchaResponse || !captchaResponse.value.trim()) {
            alert("لطفاً ابتدا تأیید امنیتی را انجام دهید.");
            return false;
        }

        return true;
    }

    function resetCaptcha() {

        if (window.hcaptcha &&
            typeof window.hcaptcha.reset === "function") {

            window.hcaptcha.reset();
        }
    }

    function setLoading(loading) {

        submitButton.disabled = loading;

        submitButton.setAttribute(
            "aria-busy",
            String(loading)
        );

        buttonText.textContent = loading
            ? "در حال ارسال..."
            : "ثبت‌نام";
    }

    form.addEventListener("submit", async (event) => {

        event.preventDefault();

        if (isSubmitting) return;

        if (!validateForm()) return;

        if (!validateCaptcha()) return;

        isSubmitting = true;
        setLoading(true);

        try {

            const formData = new FormData(form);

            const response = await fetch(
                "https://api.web3forms.com/submit",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },

                    body: JSON.stringify(
                        Object.fromEntries(formData.entries())
                    )
                }
            );

            const result = await response.json().catch(() => null);

            if (!response.ok || !result?.success) {

                throw new Error(
                    result?.message ||
                    "ارسال فرم ناموفق بود."
                );
            }

            form.style.display = "none";

            successMessage.classList.add("active");

            successMessage.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });

        } catch (error) {

            console.error(
                "Form submission failed:",
                error
            );

            alert(
                error.message ||
                "خطایی در ارسال اطلاعات رخ داد. دوباره تلاش کنید."
            );

            isSubmitting = false;

            setLoading(false);

            resetCaptcha();

        }

    });

    newRegister.addEventListener("click", () => {

        form.reset();

        Object.values(fields).forEach(clearError);

        resetCaptcha();

        successMessage.classList.remove("active");

        form.style.display = "block";

        isSubmitting = false;

        setLoading(false);

        fields.firstName.focus();

    });

    Object.values(fields).forEach(input => {

        input.addEventListener("input", () => {
            clearError(input);
        });

    });

});
