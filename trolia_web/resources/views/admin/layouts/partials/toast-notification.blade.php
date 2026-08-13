{{-- Toast Notification untuk Session Messages (Success & Error) --}}
@if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showToast(@json(session('success')), 'success');
        });
    </script>
@endif

{{-- Skip error toast jika ada modal verifikasi pengambilan (alert inline di modal yang tampil) --}}
@if(session('error') && !session('open_verify_modal'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showToast(@json(session('error')), 'error');
        });
    </script>
@endif
