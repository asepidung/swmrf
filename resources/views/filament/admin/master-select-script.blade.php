{{--
    Dropdown master (produk, material, supplier, customer) tanpa menunggu server (Ayah, 10 Desember 2026).

    Dulu setiap dibuka dan setiap ketikan bertanya ke server, dan daftarnya dikosongkan selama menunggu. Sekarang daftar diambil
    sekali per halaman, dipakai bersama semua baris, dan disaring di browser. Master yang baru dibuat di tab lain tetap ketemu
    (issue #512): daftar disegarkan di latar saat dropdown dibuka, dan kalau tidak ada yang cocok barulah bertanya ke server.
--}}
<script>
    window.swmMasterSelect = (() => {
        const SEGAR_MS = 15000;
        const simpanan = new Map();

        // Semua baris satu repeater memakai daftar yang sama: data.items.<uuid>.product_id -> data.items.*.product_id
        // `gantung`: isi form yang menentukan daftarnya; tiap nilai punya simpanan sendiri.
        const nilaiForm = ($wire, path) => {
            const [induk, field] = path.split('.*.');
            const nilai = $wire.$get(induk);
            return field ? Object.values(nilai ?? {}).map((b) => String(b?.[field] ?? '')).filter(Boolean).sort() : String(nilai ?? '');
        };

        const isi = ($wire, path, gantung = []) => {
            const kunci = $wire.$id + '|' + JSON.stringify(gantung.map((p) => nilaiForm($wire, p))) + '|' + path.replace(/\.(record-\d+|\d+|[0-9a-f]{8}-[0-9a-f-]{27,})(?=\.)/gi, '.*');
            if (! simpanan.has(kunci)) simpanan.set(kunci, { daftar: null, pada: 0, memuat: null });
            return simpanan.get(kunci);
        };

        const muat = ($wire, path, gantung) => {
            const s = isi($wire, path, gantung);
            if (! s.memuat) {
                s.memuat = Promise.resolve($wire.getFormSelectOptions(path))
                    .then((hasil) => {
                        if (Array.isArray(hasil) && hasil.length) {
                            s.daftar = hasil.map((p) => ({ value: p.value, label: p.label }));
                            s.pada = Date.now();
                        }
                    })
                    .catch(() => {})
                    .finally(() => { s.memuat = null; });
            }
            return s.memuat;
        };

        // Nilai yang sudah dipilih di baris lain repeater yang sama.
        const terpakai = ($wire, path) => {
            const potong = path.split('.');
            const field = potong.pop();
            const baris = potong.pop();
            const semua = $wire.$get(potong.join('.')) ?? {};
            return new Set(Object.entries(semua)
                .filter(([k, b]) => k !== baris && b && b[field] !== null && b[field] !== undefined && b[field] !== '')
                .map(([, b]) => String(b[field])));
        };

        // Salinan baru tiap kali: Choices.js menandai `selected` langsung di objeknya.
        const siapkan = ($wire, path, daftar, sekaliPakai) => {
            const dipakai = sekaliPakai ? terpakai($wire, path) : new Set();
            return daftar.map((p) => ({ ...p, disabled: dipakai.has(String(p.value)) }));
        };

        // Pilihan ganda: yang sudah dipilih ditaruh DI DEPAN menurut urutan pilihnya. Choices.js menyusun ulang yang terpilih
        // menurut urutan daftar (abjad) tiap daftar dibangun ulang (dropdown dibuka, mengetik), padahal urutan pilihan
        // menentukan urutan baris yang dibuat (23 Desember 2026).
        const urutPilihan = ($wire, path, hasil, gantung) => {
            const state = $wire.$get(path);
            if (! Array.isArray(hasil) || ! state || typeof state !== 'object') return hasil;
            const nilai = Object.values(state).map(String);
            if (! nilai.length) return hasil;

            const cache = new Map((isi($wire, path, gantung).daftar ?? []).map((p) => [String(p.value), p]));
            const peta = new Map(hasil.filter((p) => p && p.value !== undefined).map((p) => [String(p.value), p]));
            const depan = nilai.map((n) => peta.get(n) ?? (cache.has(n) ? { ...cache.get(n), disabled: false } : null));
            if (depan.some((p) => p === null)) return hasil;

            return [...depan, ...hasil.filter((p) => ! (p && p.value !== undefined && nilai.includes(String(p.value))))];
        };

        return {
            urut: urutPilihan,

            warm: ($wire, path, gantung) => {
                const s = isi($wire, path, gantung);
                if (! s.daftar && ! s.memuat) muat($wire, path, gantung);
            },

            options: async ($wire, path, sekaliPakai, gantung, el) => {
                const s = isi($wire, path, gantung);
                if (! s.daftar) {
                    await muat($wire, path, gantung);

                    // Kalau selama menunggu orang sudah mengetik, jangan menimpa hasil ketikannya dengan daftar penuh.
                    const cari = el?.querySelector('input.choices__input--cloned')?.value.trim();
                    if (cari) return await window.swmMasterSelect.search($wire, path, cari, sekaliPakai, gantung);
                }
                else if (Date.now() - s.pada > SEGAR_MS) muat($wire, path, gantung);
                return siapkan($wire, path, s.daftar ?? [], sekaliPakai);
            },

            search: async ($wire, path, cari, sekaliPakai, gantung) => {
                const s = isi($wire, path, gantung);
                const kata = cari.toLowerCase();
                const cocok = (s.daftar ?? []).filter((p) => String(p.label).toLowerCase().includes(kata));

                // Angka saja bisa berarti KODE, yang tidak selalu ada di label: tanya server.
                if (cocok.length && ! /^\d+$/.test(kata)) return siapkan($wire, path, cocok, sekaliPakai);

                return await $wire.getFormSelectSearchResults(path, cari);
            },

            label: async ($wire, path, gantung) => {
                const nilai = String($wire.$get(path) ?? '');
                const ada = (isi($wire, path, gantung).daftar ?? []).find((p) => String(p.value) === nilai);
                return ada ? ada.label : await $wire.getFormSelectOptionLabel(path);
            },

            // Pilihan ganda: label semua nilai terpilih.
            labels: async ($wire, path, gantung) => {
                const nilai = Object.values($wire.$get(path) ?? []).map(String);
                const peta = new Map((isi($wire, path, gantung).daftar ?? []).map((p) => [String(p.value), p]));
                return nilai.every((n) => peta.has(n))
                    ? nilai.map((n) => ({ ...peta.get(n) }))
                    : await $wire.getFormSelectOptionLabels(path);
            },
        };
    })();
</script>
