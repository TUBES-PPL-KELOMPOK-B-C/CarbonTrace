{{-- Menerapkan tema tersimpan sebelum lukisan pertama agar tidak sempat berkedip --}}
<script>
    (function () {
        try {
            var t = localStorage.getItem('ct-tema');
            var sah = ['emerald', 'terang', 'ungu', 'samudra', 'cyan', 'merah', 'senja'];
            if (sah.indexOf(t) !== -1) {
                document.documentElement.dataset.tema = t;
            } else {
                document.documentElement.dataset.tema = 'emerald';
            }
        } catch (e) {
            document.documentElement.dataset.tema = 'emerald';
        }
    })();
</script>
