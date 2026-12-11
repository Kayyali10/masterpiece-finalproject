/* =========================================
   Donation Shared Components
========================================= */


/* Payment Statuses */

export const donationStatuses = Object.freeze({

    pending: {
    label: 'بانتظار الدفع',
    classes: 'bg-amber-500/10 text-amber-600 dark:text-amber-400'
},

    paid: {
        label: 'مدفوع',
        classes: 'bg-success/10 text-success'
    },

    failed: {
        label: 'فشل الدفع',
        classes: 'bg-danger/10 text-danger'
    },

    cancelled: {
        label: 'ملغى',
        classes: 'bg-surface-hover text-muted'
    },

    refunded: {
        label: 'مسترد',
        classes: 'bg-info/10 text-info'
    }

});


/* Payment Methods */

const paymentMethods = Object.freeze({

    stripe: 'Stripe',

    card: 'بطاقة بنكية',

    cash: 'نقدًا',

    bank_transfer: 'تحويل بنكي',

    paypal: 'PayPal'

});


/* Format Amount */

export function formatDonationAmount(amount, currency = 'JOD') {

    if (amount === null || amount === undefined || amount === '') {
        return '—';
    }

    const value = Number(amount);

    const currencyCode = String(currency || 'JOD').toUpperCase();

    if (!Number.isFinite(value)) {
        return '—';
    }

    try {

        return new Intl.NumberFormat('en-JO', {
            style: 'currency',
            currency: currencyCode,
            currencyDisplay: 'code',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(value);

    } catch {

        return `${value.toFixed(2)} ${currencyCode}`;

    }

}


/* Format Date */

export function formatDonationDate(value) {

    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('ar-JO', {

        year: 'numeric',

        month: 'long',

        day: 'numeric'

    }).format(date);

}


/* Payment Method Label */

export function formatPaymentMethod(method) {

    if (!method) return 'غير محدد';

    return Object.hasOwn(paymentMethods, method)
        ? paymentMethods[method]
        : String(method);

}


/* Create Safe DOM Element */

export function createElement(tag, classes = '', text = null) {

    const element = document.createElement(tag);

    if (classes) {
        element.className = classes;
    }

    if (text !== null) {
        element.textContent = String(text);
    }

    return element;

}


/* Payment Status Badge */

export function createStatusBadge(status) {

    const data = Object.hasOwn(donationStatuses, status)
        ? donationStatuses[status]
        : {
            label: 'غير معروف',
            classes: 'bg-surface-hover text-muted'
        };

    return createElement(

        'span',

        `inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ${data.classes}`,

        data.label

    );

}