
import Swal from 'sweetalert2';
import Toastify from 'toastify-js';

import 'sweetalert2/dist/sweetalert2.min.css';
import 'toastify-js/src/toastify.css';

// Success Toast
export function showSuccess(message) {

    const toast = Toastify({
        text: message,
        duration: 3000,
        close: true,
        gravity: 'top',
        position: 'right',
        stopOnFocus: true,
        style: {
            background: '#14532D',
            borderRadius: '8px'
        }
    }).showToast();

    toast.toastElement.querySelector('.toast-close')?.setAttribute('aria-label', 'إغلاق التنبيه');

}

// Error Toast
export function showError(message) {

    const toast = Toastify({
        text: message,
        duration: 4000,
        close: true,
        gravity: 'top',
        position: 'right',
        stopOnFocus: true,
        style: {
            background: '#DC2626',
            borderRadius: '8px'
        }
    }).showToast();

    toast.toastElement.querySelector('.toast-close')?.setAttribute('aria-label', 'إغلاق التنبيه');

}

// Confirmation Dialog
export async function confirmAction(
    title = 'هل أنت متأكد؟',
    message = 'هل تريد المتابعة؟',
    confirmText = 'متابعة'
) {

    const result = await Swal.fire({

        title: title,
        text: message,
        icon: 'warning',

        showCancelButton: true,

        confirmButtonColor: '#14532D',
        cancelButtonColor: '#64748B',

        confirmButtonText: confirmText,
        cancelButtonText: 'إلغاء',

        reverseButtons: true

    });

    return result.isConfirmed;

}
