<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>
@stack('vendor-scripts')

<div class="pf-offline" wire:offline style="display: none">
    <i class="ti tabler-wifi-off fs-4 text-warning"></i>
    <span>انقطع الاتصال بالإنترنت — سنكمل تلقائيًا فور عودته.</span>
</div>

<script>
    window.toast = function (type = 'success', message = '', opts = {}) {
        if (!message) { return; }
        const allowed = ['success', 'error', 'warning', 'info', 'question'];
        if (type === 'danger') { type = 'error'; }
        return Swal.mixin({
            toast: true,
            position: window.innerWidth < 1200 ? 'top' : 'bottom-start',
            showConfirmButton: false,
            timer: opts.timer || 3500,
            timerProgressBar: true,
            customClass: {
                popup: `app-toast app-toast--${allowed.includes(type) ? type : 'info'}`
            },
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
                toast.addEventListener('click', () => Swal.close());
            }
        }).fire({icon: allowed.includes(type) ? type : 'info', title: message});
    };

    window.confirmAction = function (title, text, onConfirm, isDanger = true, confirmText = 'تأكيد') {
        Swal.fire({
            title: title,
            text: text,
            icon: isDanger ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: isDanger ? '#d33' : '#144935',
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: 'إلغاء',
            reverseButtons: false,
        }).then((result) => {
            if (result.isConfirmed && typeof onConfirm === 'function') {
                onConfirm();
            }
        });
    };

    @foreach (['success', 'error', 'warning', 'info'] as $flashType)
        @if (session($flashType))
            document.addEventListener('DOMContentLoaded', () => window.toast(@js($flashType), @js(session($flashType)), {timer: 5000}));
        @endif
    @endforeach

    document.addEventListener('livewire:init', () => {
        const normalize = (data) => Array.isArray(data) ? data[0] : data;
        Livewire.on('toast', (data) => {
            const payload = normalize(data) || {};
            window.toast(payload.type || 'success', payload.message || '');
        });
        ['success', 'error', 'warning', 'info'].forEach((type) => {
            Livewire.on(type, (message) => window.toast(type, normalize(message)));
        });

        // Never show raw errors: an expired session reloads, anything else gets a friendly message.
        Livewire.hook('request', ({fail}) => {
            fail(({status, preventDefault}) => {
                preventDefault();
                if (status === 419) {
                    window.toast('info', 'انتهت الجلسة، جاري التحديث...');
                    setTimeout(() => window.location.reload(), 1200);
                } else if (status === 401) {
                    window.location.reload();
                } else if (status === 403) {
                    window.toast('error', 'غير مسموح لك بتنفيذ هذا الإجراء.');
                } else if (status === 429) {
                    window.toast('warning', 'طلبات كثيرة، انتظر لحظات ثم حاول مرة أخرى.');
                } else {
                    window.toast('error', 'حدث خطأ غير متوقع، حاول مرة أخرى بعد قليل.');
                }
            });
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => new bootstrap.Tooltip(element));
    });
</script>
@stack('page-scripts')
@livewireScripts
