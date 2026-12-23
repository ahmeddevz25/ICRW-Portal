import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

let lastToastKey = '';
let lastToastAt = 0;

export function notify(type, message, title = '') {
    if (!message) return;

    // Deduplicate identical toast calls triggered by multiple mounted components (e.g. Layout + Page)
    const key = `${type}::${title}::${message}`;
    const now = Date.now();
    if (key === lastToastKey && now - lastToastAt < 1500) {
        return;
    }
    lastToastKey = key;
    lastToastAt = now;

    if (typeof window !== 'undefined' && window.toastr) {
        window.toastr.options = {
            closeButton: true,
            progressBar: true,
            newestOnTop: true,
            preventDuplicates: true,
            positionClass: 'toast-top-right',
            timeOut: type === 'error' ? 5000 : 3500,
        };
        const fn = window.toastr[type] || window.toastr.info;
        fn(message, title || undefined);
        return;
    }
    if (typeof window !== 'undefined' && window.Swal) {
        window.Swal.fire({
            icon: type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success',
            title: title || (type === 'error' ? 'Notice' : 'Success'),
            text: message,
            timer: 2600,
            showConfirmButton: false,
        });
    }
}

export async function confirmAction({
    title = 'Are you sure?',
    text = '',
    icon = 'warning',
    confirmText = 'Yes, Confirm',
    cancelText = 'Cancel',
    confirmColor = '#dc2626',
} = {}) {
    if (typeof window !== 'undefined' && window.Swal) {
        const res = await window.Swal.fire({
            icon,
            title,
            text,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: icon === 'warning',
        });
        return !!res.isConfirmed;
    }
    return window.confirm(text || title);
}

export function useToast() {
    const page = usePage();

    watch(
        () => page.props.flash,
        (flash) => {
            if (!flash) return;
            if (flash.success) notify('success', flash.success);
            if (flash.error) notify('error', flash.error);
            if (flash.warning) notify('warning', flash.warning);
            if (flash.info) notify('info', flash.info);
        },
        { immediate: true, deep: true }
    );

    return {
        success: (msg, title) => notify('success', msg, title),
        error: (msg, title) => notify('error', msg, title),
        warning: (msg, title) => notify('warning', msg, title),
        info: (msg, title) => notify('info', msg, title),
        confirm: confirmAction,
    };
}
