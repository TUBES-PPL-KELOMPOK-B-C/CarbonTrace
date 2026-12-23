{{-- Menerapkan tema tersimpan sebelum lukisan pertama agar tidak sempat berkedip --}}
<script>
    (function () {
        try {
            var t = localStorage.getItem('ct-tema');
            if (t === 'emerald' || t === 'terang' || t === 'ungu' || t === 'samudra') {
                document.documentElement.dataset.tema = t;
            } else {
                document.documentElement.dataset.tema = 'emerald';
            }
        } catch (e) {
            document.documentElement.dataset.tema = 'emerald';
        }
    })();
</script>
