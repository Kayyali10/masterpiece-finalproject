/* =========================================
   WildGuard Donation Page
========================================= */

const donationConfig = Object.freeze({
    minAmount: 1,
    maxAmount: 1000,
    defaultAmount: 20,
    currency: 'JOD',
    paymentEnabled: false
});


/* =========================================
   Initialize Donation Page
========================================= */

function initializeDonationPage() {

    const donationSection =
        document.getElementById('donation-form');

    if (!donationSection) return;


    /* DOM Elements */

    const amountInputs =
        donationSection.querySelectorAll(
            'input[name="donation_amount"]'
        );

    const customWrapper =
        document.getElementById(
            'donation-custom-wrapper'
        );

    const customInput =
        document.getElementById(
            'donation-custom-amount'
        );

    const amountError =
        document.getElementById(
            'donation-amount-error'
        );

    const donationTotal =
        document.getElementById(
            'donation-total'
        );

    const checkoutButton =
        document.getElementById(
            'donation-checkout-button'
        );

    const donationIcon =
        donationSection.querySelector(
            '.donation-card-icon'
        );


    if (
        !amountInputs.length ||
        !customWrapper ||
        !customInput ||
        !amountError ||
        !donationTotal ||
        !checkoutButton
    ) {
        return;
    }


    /* Donation State */

    let selectedAmount = null;

    let amountIsValid = false;


    /* =====================================
       Format Amount
    ===================================== */

    function formatAmount(amount) {

        return new Intl.NumberFormat('en-JO', {

            minimumFractionDigits: 3,

            maximumFractionDigits: 3

        }).format(amount);

    }


    /* =====================================
       Get Selected Option
    ===================================== */

    function getSelectedOption() {

        return donationSection.querySelector(
            'input[name="donation_amount"]:checked'
        );

    }


    /* =====================================
       Validate Amount
    ===================================== */

    function validateAmount(rawValue) {

        const value = String(rawValue).trim();

        if (!value) {
            return {
                valid: false,
                message: 'يرجى إدخال مبلغ التبرع.'
            };
        }

        if (!/^\d+(?:\.\d{1,3})?$/.test(value)) {
            return {
                valid: false,
                message: 'يرجى إدخال مبلغ صحيح بما لا يزيد على ثلاث منازل عشرية.'
            };
        }

        const amount = Number(value);

        if (!Number.isFinite(amount)) {
            return {
                valid: false,
                message: 'يرجى إدخال مبلغ صالح.'
            };
        }

        if (amount < donationConfig.minAmount) {
            return {
                valid: false,
                message: `الحد الأدنى للتبرع هو ${donationConfig.minAmount} دينار أردني.`
            };
        }

        if (amount > donationConfig.maxAmount) {
            return {
                valid: false,
                message: `الحد الأعلى للتبرع هو ${donationConfig.maxAmount} دينار أردني.`
            };
        }

        return {
            valid: true,
            amount
        };

    }


    /* =====================================
       Validation Error
    ===================================== */

    function showAmountError(message = '') {

        amountError.textContent = message;

        amountError.hidden = !message;

        customInput.setAttribute(
            'aria-invalid',
            message ? 'true' : 'false'
        );

    }


    /* =====================================
       Checkout Button State
    ===================================== */

    function updateCheckoutButton() {

        checkoutButton.disabled =
            !donationConfig.paymentEnabled ||
            !amountIsValid;

    }


    /* =====================================
       Update Donation Summary
    ===================================== */

    function updateDonationSummary(
        showValidation = true
    ) {

        const selectedOption = getSelectedOption();

        if (!selectedOption) {

            selectedAmount = null;

            amountIsValid = false;

            donationTotal.textContent = '0.000';

            updateCheckoutButton();

            return;

        }


        const isCustom =
            selectedOption.value === 'custom';


        customWrapper.hidden = !isCustom;

        customInput.disabled = !isCustom;


        const rawAmount = isCustom
            ? customInput.value
            : selectedOption.value;


        const validation = validateAmount(rawAmount);


        if (!validation.valid) {

            selectedAmount = null;

            amountIsValid = false;

            donationTotal.textContent = '0.000';

            showAmountError(
                isCustom && showValidation
                    ? validation.message
                    : ''
            );

            updateCheckoutButton();

            return;

        }


        selectedAmount = validation.amount;

        amountIsValid = true;


        showAmountError();


        donationTotal.textContent =
            formatAmount(selectedAmount);


        updateCheckoutButton();

    }


    /* =====================================
       Heart Animation
    ===================================== */

    function animateDonationIcon() {

        if (!donationIcon) return;

        if (
            window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches
        ) {
            return;
        }

        if (
            donationIcon.classList.contains(
                'is-pulsing'
            )
        ) {
            return;
        }

        donationIcon.classList.add(
            'is-pulsing'
        );

    }


    donationIcon?.addEventListener(
        'animationend',
        () => {

            donationIcon.classList.remove(
                'is-pulsing'
            );

        }
    );


    /* =====================================
       Amount Selection Events
    ===================================== */

    amountInputs.forEach((input) => {

        input.addEventListener('change', () => {

            if (!input.checked) return;

            updateDonationSummary(false);

            animateDonationIcon();

            if (input.value === 'custom') {

                customInput.focus();

            }

        });

    });


    /* =====================================
       Custom Amount Events
    ===================================== */

    customInput.addEventListener('input', () => {

        updateDonationSummary(
            customInput.value !== ''
        );

    });


    customInput.addEventListener('blur', () => {

        if (
            getSelectedOption()?.value === 'custom'
        ) {

            updateDonationSummary(true);

        }

    });


    /* =====================================
       Initial State
    ===================================== */

    updateDonationSummary(false);

}


/* =========================================
   Page Initialization
========================================= */

if (document.readyState === 'loading') {

    document.addEventListener(
        'DOMContentLoaded',
        initializeDonationPage,
        { once: true }
    );

} else {

    initializeDonationPage();

}