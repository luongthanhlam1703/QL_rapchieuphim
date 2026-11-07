<script src="{{ asset('js/staff-session.js') }}?v={{ filemtime(public_path('js/staff-session.js')) }}"
    data-activity-url="{{ route('staff.session.activity') }}"
    data-login-url="{{ route('staff.login') }}"
    data-token="{{ csrf_token() }}"></script>
