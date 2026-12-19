// Lobbyin - JavaScript native (tanpa library)
(() => {
    // ---- Jam & tanggal realtime (WITA) ----
    const jamNodes = document.querySelectorAll('[data-live-clock], #dashboard-clock');
    const tanggalNodes = document.querySelectorAll('[data-live-date]');
    const perbaruiWaktu = () => {
        const now = new Date();
        const jam = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        }).format(now).replace(/\./g, ':');
        const tgl = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Makassar', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(now);
        jamNodes.forEach((n) => { n.textContent = jam; });
        tanggalNodes.forEach((n) => { n.textContent = tgl; });
    };
    if (jamNodes.length || tanggalNodes.length) {
        perbaruiWaktu();
        setInterval(perbaruiWaktu, 1000);
    }

    // ---- Sidebar responsif ----
    const sidebar = document.getElementById('app-sidebar');
    const toggle = document.getElementById('menu-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');
    const setMenu = (buka) => {
        if (!sidebar) return;
        sidebar.classList.toggle('open', buka);
        backdrop?.classList.toggle('visible', buka);
        toggle?.setAttribute('aria-expanded', String(buka));
    };
    toggle?.addEventListener('click', () => setMenu(!sidebar.classList.contains('open')));
    backdrop?.addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setMenu(false); });

    // ---- Tampilkan / sembunyikan password ----
    document.querySelectorAll('[data-password-toggle]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const input = document.getElementById(tombol.getAttribute('aria-controls'));
            if (!input) return;
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
        });
    });
})();
