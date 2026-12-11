{{-- Perilaku kolom Aksi yang dipakai bersama Kelola Lencana (PBI-13) dan Kelola Tantangan (PBI-14).
     Disertakan sekali per halaman, sebelum skrip halaman supaya tombol Batal ikut terpasang.

     1. Hapus dua langkah. Tombolnya membawa data-hapus-url, data-hapus-nama, dan data-hapus-akibat.
        Langkah 1 menjelaskan akibatnya, langkah 2 meminta namanya diketik ulang.
     2. Hapus yang tidak diizinkan. Tombolnya membawa data-hapus-ditolak berisi alasannya.
     3. Menu klik kanan pada tr[data-menu-baris]. Isinya dibaca dari elemen data-menu-aksi di baris
        itu dan memilihnya sama dengan mengklik elemen aslinya, jadi aturannya tidak mungkin berbeda
        dengan kolom Aksi. Menu ini jalan pintas; kolom Aksi tetap selalu terlihat. --}}
<x-modal id="modal-hapus-015" judul="Hapus" bahaya>
    <form method="POST" id="form-hapus-015">
        @csrf
        @method('DELETE')
        <p class="ct-hapus__langkah" aria-live="polite" data-hapus-langkah></p>

        <div data-hapus-panel="1">
            <p class="ct-hapus__nama" data-hapus-teks-nama></p>
            <p class="ct-hapus__akibat" data-hapus-teks-akibat></p>
        </div>

        <div data-hapus-panel="2" hidden>
            <label for="hapus-ketik-nama-015" class="ct-hapus__label">
                Ketik <strong data-hapus-teks-nama></strong> untuk melanjutkan
            </label>
            <input type="text" id="hapus-ketik-nama-015" class="ct-hapus__isian" autocomplete="off" spellcheck="false">
        </div>
    </form>
    <x-slot:tombol>
        <x-tombol varian="hantu" data-tutup-modal="modal-hapus-015">Batal</x-tombol>
        <x-tombol varian="sekunder" data-hapus-lanjut>Lanjut</x-tombol>
        <x-tombol varian="bahaya" tipe="submit" form="form-hapus-015" data-hapus-kirim hidden disabled>Ya, hapus</x-tombol>
    </x-slot:tombol>
</x-modal>

<x-modal id="modal-hapus-ditolak-015" judul="Lencana ini tidak bisa dihapus">
    <p class="ct-hapus__nama" data-ditolak-nama></p>
    <p class="ct-hapus__akibat" data-ditolak-alasan></p>
    <x-slot:tombol>
        <x-tombol varian="hantu" data-tutup-modal="modal-hapus-ditolak-015">Mengerti</x-tombol>
        <x-tombol varian="utama" data-ditolak-draf>Jadikan draf</x-tombol>
    </x-slot:tombol>
</x-modal>

<script>
    (function () {
        function tampilkan(modal) {
            modal.classList.remove('hidden');
            modal.removeAttribute('hidden');
            modal.style.display = 'flex';
        }

        // --- Hapus dua langkah ---------------------------------------------------------------
        var modal = document.getElementById('modal-hapus-015');
        var form = document.getElementById('form-hapus-015');
        var isian = document.getElementById('hapus-ketik-nama-015');
        var lanjut = modal.querySelector('[data-hapus-lanjut]');
        var kirim = modal.querySelector('[data-hapus-kirim]');
        var nama = '';

        // Huruf besar-kecil dan spasi berlebih diabaikan: yang diuji kesengajaan, bukan ketelitian.
        function rapikan(teks) { return teks.trim().replace(/\s+/g, ' ').toLowerCase(); }
        function cocok() { return nama !== '' && rapikan(isian.value) === rapikan(nama); }

        function keLangkah(n) {
            modal.querySelector('[data-hapus-langkah]').textContent = 'Langkah ' + n + ' dari 2';
            modal.querySelectorAll('[data-hapus-panel]').forEach(function (panel) {
                panel.hidden = panel.dataset.hapusPanel !== String(n);
            });
            lanjut.hidden = n !== 1;
            kirim.hidden = n !== 2;
            (n === 1 ? lanjut : isian).focus();
        }

        document.querySelectorAll('[data-hapus-url]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                nama = tombol.dataset.hapusNama;
                form.action = tombol.dataset.hapusUrl;
                modal.querySelectorAll('[data-hapus-teks-nama]').forEach(function (el) { el.textContent = nama; });
                modal.querySelector('[data-hapus-teks-akibat]').textContent = tombol.dataset.hapusAkibat;
                isian.value = '';
                kirim.disabled = true;
                tampilkan(modal);
                keLangkah(1);
            });
        });

        lanjut.addEventListener('click', function () { keLangkah(2); });
        isian.addEventListener('input', function () { kirim.disabled = !cocok(); });
        form.addEventListener('submit', function (e) {
            // Enter di isian juga mengirim formulir, jadi syaratnya diperiksa lagi di sini.
            if (!cocok()) { e.preventDefault(); return; }
            kirim.disabled = true;
        });

        // --- Hapus yang tidak diizinkan ------------------------------------------------------
        var ditolak = document.getElementById('modal-hapus-ditolak-015');
        var tombolDraf = ditolak.querySelector('[data-ditolak-draf]');
        var saklar = null;

        document.querySelectorAll('[data-hapus-ditolak]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                saklar = tombol.closest('tr').querySelector('[role="switch"][aria-checked="true"]');
                ditolak.querySelector('[data-ditolak-nama]').textContent = tombol.dataset.hapusNama;
                ditolak.querySelector('[data-ditolak-alasan]').textContent = tombol.dataset.hapusDitolak;
                tombolDraf.hidden = saklar === null; // sudah draf: tidak ada yang perlu ditawarkan
                tampilkan(ditolak);
                (saklar ? tombolDraf : ditolak.querySelector('[data-tutup-modal]')).focus();
            });
        });

        tombolDraf.addEventListener('click', function () { if (saklar) { saklar.click(); } });

        // --- Menu klik kanan -----------------------------------------------------------------
        var menu = null;
        var asalFokus = null;

        function tutupMenu(kembalikanFokus) {
            if (!menu) { return; }
            menu.remove();
            menu = null;
            if (kembalikanFokus && asalFokus) { asalFokus.focus(); }
        }

        function bukaMenu(baris, x, y) {
            var aksi = baris.querySelectorAll('[data-menu-aksi]');
            tutupMenu(false);
            asalFokus = document.activeElement;

            menu = document.createElement('div');
            menu.className = 'ct-menu-baris';
            menu.setAttribute('role', 'menu');
            menu.setAttribute('aria-label', 'Aksi untuk ' + baris.dataset.menuBaris);

            aksi.forEach(function (asal) {
                var item = document.createElement('button');
                item.type = 'button';
                item.setAttribute('role', 'menuitem');
                item.tabIndex = -1;
                item.textContent = asal.dataset.menuAksi;
                item.className = 'ct-menu-baris__item'
                    + (asal.hasAttribute('data-hapus-url') ? ' ct-menu-baris__item--bahaya' : '');
                item.addEventListener('click', function () {
                    tutupMenu(false);
                    asal.click();
                });
                menu.appendChild(item);
            });

            document.body.appendChild(menu);
            // Digeser masuk kalau menunya akan terpotong tepi layar.
            menu.style.left = Math.max(8, Math.min(x, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = Math.max(8, Math.min(y, window.innerHeight - menu.offsetHeight - 8)) + 'px';
            menu.firstElementChild.focus();
        }

        document.querySelectorAll('tr[data-menu-baris]').forEach(function (baris) {
            baris.addEventListener('contextmenu', function (e) {
                // Tautan tetap memakai menu browser supaya "buka di tab baru" tidak hilang.
                if (e.target.closest('a') || !baris.querySelector('[data-menu-aksi]')) { return; }
                e.preventDefault();
                var x = e.clientX;
                var y = e.clientY;
                if (x === 0 && y === 0) { // dibuka lewat papan ketik (Shift+F10)
                    var kotak = e.target.getBoundingClientRect();
                    x = kotak.left;
                    y = kotak.bottom;
                }
                bukaMenu(baris, x, y);
            });
        });

        document.addEventListener('keydown', function (e) {
            if (!menu) { return; }
            var item = Array.prototype.slice.call(menu.children);
            var kini = item.indexOf(document.activeElement);
            var tujuan = { ArrowDown: kini + 1, ArrowUp: kini - 1, Home: 0, End: item.length - 1 }[e.key];
            if (tujuan !== undefined) {
                e.preventDefault();
                item[(tujuan + item.length) % item.length].focus();
            } else if (e.key === 'Escape' || e.key === 'Tab') {
                e.preventDefault();
                tutupMenu(true);
            }
        });
        document.addEventListener('pointerdown', function (e) {
            if (menu && !menu.contains(e.target)) { tutupMenu(false); }
        });
        window.addEventListener('scroll', function () { tutupMenu(false); }, true);
        window.addEventListener('resize', function () { tutupMenu(false); });
    })();
</script>
