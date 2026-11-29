<link rel="manifest" href="{{ asset('student.webmanifest') }}"/>
<link rel="apple-touch-icon" href="{{ asset('images/pwa/apple-touch-icon.png') }}"/>
<meta name="mobile-web-app-capable" content="yes"/>
<meta name="apple-mobile-web-app-capable" content="yes"/>
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"/>
<meta name="apple-mobile-web-app-title" content="منصة الطالب"/>
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('student-sw.js') }}', {scope: '/student'}).catch(() => {}));
    }
</script>
