
document.addEventListener("DOMContentLoaded", function () {

    const form = document.querySelector("form");

    if (!form) return;

    const name = document.getElementById("user_name");
    const email = document.getElementById("user_email");
    const contact = document.getElementById("user_contact");
    const address = document.getElementById("address_line_1");
    const postcode = document.getElementById("postcode");
    const city = document.getElementById("city");
    const state = document.getElementById("state");
    const password = document.getElementById("password");
    const confirmPassword =
        document.getElementById("confirm_password");

    function validateForm() {

        // Full name validation.
        if (name) {
            const value = name.value.trim();

            const valid =
                value.length >= 3 &&
                value.length <= 100 &&
                /^[\p{L} '.@\/-]+$/u.test(value);

            name.setCustomValidity(
                valid ? "" : "Enter a valid full name."
            );
        }

        // Email validation.
        if (email) {
            const value = email.value.trim();

            email.setCustomValidity(
                value.length <= 100
                    ? ""
                    : "Email must not exceed 100 characters."
            );
        }

        // Malaysian contact number.
        if (contact) {
            const valid =
                /^(01|\+601)[0-9]{8,9}$/.test(
                    contact.value.trim()
                );

            contact.setCustomValidity(
                valid
                    ? ""
                    : "Enter a valid Malaysian mobile number."
            );
        }

        // Delivery address validation.
        if (address) {
            const length = address.value.trim().length;

            address.setCustomValidity(
                length >= 10 && length <= 200
                    ? ""
                    : "Address must contain 10-200 characters."
            );
        }

        // Postcode validation.
        if (postcode) {
            postcode.setCustomValidity(
                /^[0-9]{5}$/.test(postcode.value.trim())
                    ? ""
                    : "Postcode must contain exactly 5 digits."
            );
        }

        // City validation.
        if (city) {
            city.setCustomValidity(
                city.value.trim() !== ""
                    ? ""
                    : "Please enter your city."
            );
        }

        // State validation.
        if (state) {
            state.setCustomValidity(
                state.value !== ""
                    ? ""
                    : "Please select your state."
            );
        }

        // Password strength for registration only.
        if (password && confirmPassword) {

            const value = password.value;

            const valid =
                Array.from(value).length >= 10 &&
                Array.from(value).length <= 64 &&
                /[A-Z]/.test(value) &&
                /[a-z]/.test(value) &&
                /[0-9]/.test(value) &&
                /[^\p{L}\p{N}\s]/u.test(value);

            password.setCustomValidity(
                valid
                    ? ""
                    : "Use 10-64 characters with uppercase, "
                    + "lowercase, number and special character."
            );

            // Confirm password validation.
            confirmPassword.setCustomValidity(
                password.value === confirmPassword.value
                    ? ""
                    : "Passwords do not match."
            );
        }
    }

    // Validate whenever the customer changes input.
    form.addEventListener("input", validateForm);
    form.addEventListener("change", validateForm);

    // Validate before submitting.
    form.addEventListener("submit", function (event) {

        validateForm();

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });

    validateForm();
});
