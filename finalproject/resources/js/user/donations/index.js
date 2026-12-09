import api from '../api';


/* =========================================
   Donation Configuration
========================================= */

const donationConfig = Object.freeze({
    minAmount: 1,
    maxAmount: 1000,
    currency: 'USD'
});


/* =========================================
   Initialize Donation Page
========================================= */

function initializeDonationPage() {

    const section = document.getElementById('donation-form');

    if (!section) return;

    const $ = (id) => document.getElementById(id);

    const amountInputs = section.querySelectorAll(
        'input[name="donation_amount"]'
    );

    const customWrapper = $('donation-custom-wrapper');
    const customInput = $('donation-custom-amount');
    const amountError = $('donation-amount-error');
    const donationTotal = $('donation-total');

    const checkoutButton = $('donation-checkout-button');
    const checkoutLabel = $('donation-checkout-label');
    const checkoutError = $('donation-checkout-error');

    const donationIcon = section.querySelector(
        '.donation-card-icon'
    );

    const paymentEnabled =
        section.dataset.paymentEnabled === 'true';


    /* State */

    let selectedAmount = null;
    let isSubmitting = false;
    let pendingRequest = null;


    /* =====================================
       Format Amount
    ===================================== */

    function formatAmount(amount) {

        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);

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

        if (!/^\d{1,4}(?:\.\d{1,2})?$/.test(value)) {
            return {
                valid: false,
                message: 'أدخل مبلغًا صحيحًا بمنزلتين عشريتين كحد أقصى.'
            };
        }

        const amount = Number(value);

        if (
            !Number.isFinite(amount) ||
            amount < donationConfig.minAmount ||
            amount > donationConfig.maxAmount
        ) {
            return {
                valid: false,
                message: 'مبلغ التبرع يجب أن يكون بين 1 و1,000 دولار.'
            };
        }

        return {
            valid: true,
            amount: amount.toFixed(2)
        };

    }


    /* =====================================
       Error Messages
    ===================================== */

    function showAmountError(message = '') {

        amountError.textContent = message;
        amountError.hidden = !message;

        customInput.setAttribute(
            'aria-invalid',
            message ? 'true' : 'false'
        );

    }


    function showCheckoutError(message = '') {

        checkoutError.textContent = message;
        checkoutError.hidden = !message;

    }


    /* =====================================
       Checkout Button State
    ===================================== */

    function updateCheckoutButton() {

        checkoutButton.disabled =
            !paymentEnabled ||
            !selectedAmount ||
            isSubmitting;

        checkoutLabel.textContent = isSubmitting

            ? 'جارٍ تجهيز عملية الدفع...'

            : 'متابعة إلى الدفع';

    }


    /* =====================================
       Update Donation Summary
    ===================================== */

    function updateDonationSummary(
        showValidation = true
    ) {

        const selectedOption = section.querySelector(
            'input[name="donation_amount"]:checked'
        );

        if (!selectedOption) {

            selectedAmount = null;
            donationTotal.textContent = '0.00';

            updateCheckoutButton();

            return;
        }

        const isCustom =
            selectedOption.value === 'custom';

        customWrapper.hidden = !isCustom;

        customInput.disabled =
            !isCustom || isSubmitting;

        const rawAmount = isCustom

            ? customInput.value

            : selectedOption.value;

        const validation = validateAmount(rawAmount);

        if (!validation.valid) {

            selectedAmount = null;
            donationTotal.textContent = '0.00';

            showAmountError(
                isCustom && showValidation
                    ? validation.message
                    : ''
            );

            updateCheckoutButton();

            return;

        }

        selectedAmount = validation.amount;

        showAmountError();

        donationTotal.textContent =
            formatAmount(Number(selectedAmount));

        updateCheckoutButton();

    }


    /* =====================================
       Donation Request ID
    ===================================== */

    function getRequestId(amount) {

        if (pendingRequest) {

            if (pendingRequest.amount !== amount) {

                throw new Error(
                    'توجد محاولة دفع سابقة. أعد اختيار مبلغها أو راجع سجل تبرعاتك أولًا.'
                );

            }

            return pendingRequest.id;

        }

        pendingRequest = {

            id: crypto.randomUUID(),

            amount: amount

        };

        return pendingRequest.id;

    }


    /* =====================================
       Loading State
    ===================================== */

    function setSubmitting(value) {

        isSubmitting = value;

        amountInputs.forEach(input => {

            input.disabled = value;

        });

        customInput.disabled =
            value || customWrapper.hidden;

        checkoutButton.setAttribute(
            'aria-busy',
            value ? 'true' : 'false'
        );

        updateCheckoutButton();

    }


    /* =====================================
       Stripe Donation Checkout
    ===================================== */

    async function startCheckout() {

        if (isSubmitting || !paymentEnabled) {
            return;
        }

        showCheckoutError();

        updateDonationSummary(true);

        if (!selectedAmount) return;


        /* Authentication */

        if (!sessionStorage.getItem('user_token')) {

            window.location.href = '/login';

            return;

        }


        /* Request ID */

        let requestId;

        try {

            requestId = getRequestId(selectedAmount);

        } catch (error) {

            showCheckoutError(error.message);

            return;

        }

        setSubmitting(true);

        let redirecting = false;


        try {

            const response = await api.post(
                '/donations/checkout',
                {
                    amount: selectedAmount,
                    currency: donationConfig.currency,
                    request_id: requestId
                }
            );

            const result = response.data;


            /* Validate API Response */

            if (
                !result.success ||
                !result.data?.checkout_url
            ) {

                throw new Error(
                    'لم يتم إنشاء رابط الدفع.'
                );

            }


            /* Validate Checkout URL */

            const checkoutUrl = new URL(
                result.data.checkout_url
            );

            if (
                checkoutUrl.protocol !== 'https:' ||
                checkoutUrl.hostname !== 'checkout.stripe.com'
            ) {

                throw new Error(
                    'رابط الدفع غير صالح.'
                );

            }


            /* Redirect To Stripe */

            window.location.assign(checkoutUrl.href);

            redirecting = true;


        } catch (error) {

            const status = error.response?.status;

            if (status === 401) return;

            if (status === 422) {

                pendingRequest = null;

                showCheckoutError(
                    'يرجى التأكد من صحة مبلغ التبرع.'
                );

            } else if (status === 409) {

                showCheckoutError(
                    'محاولة الدفع السابقة غير متاحة. يرجى مراجعة سجل تبرعاتك.'
                );

            } else if (status === 429) {

                showCheckoutError(
                    'عدد المحاولات كبير. يرجى المحاولة لاحقًا.'
                );

            } else if (status === 503) {

                showCheckoutError(
                    'خدمة الدفع غير متاحة مؤقتًا. يمكنك إعادة المحاولة بنفس المبلغ.'
                );

            } else {

                showCheckoutError(
                    'تعذر تجهيز عملية الدفع. يرجى إعادة المحاولة بنفس المبلغ.'
                );

            }

        } finally {

            if (!redirecting) {

                setSubmitting(false);

            }

        }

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

        donationIcon.classList.add('is-pulsing');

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
       Events
    ===================================== */

    amountInputs.forEach(input => {

        input.addEventListener('change', () => {

            if (!input.checked) return;

            showCheckoutError();

            updateDonationSummary(false);

            animateDonationIcon();

            if (input.value === 'custom') {

                customInput.focus();

            }

        });

    });


    customInput.addEventListener('input', () => {

        showCheckoutError();

        updateDonationSummary(
            customInput.value !== ''
        );

    });


    customInput.addEventListener('blur', () => {

        if (!customWrapper.hidden) {

            updateDonationSummary(true);

        }

    });


    checkoutButton.addEventListener(
        'click',
        startCheckout
    );


    /* Initial State */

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