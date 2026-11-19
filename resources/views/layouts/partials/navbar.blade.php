<header class="topbar">
    <button class="menu-toggle" type="button" data-sidebar-toggle aria-label="Sembunyikan menu" aria-expanded="true">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <div class="topbar-context">
        <span class="topbar-kicker">CHANGE MANAGEMENT FORM</span>
    </div>

    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti ke tema gelap" title="Ganti ke tema gelap">
        <svg class="theme-toggle-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.2A8.5 8.5 0 0 1 8.8 3.5 8.5 8.5 0 1 0 20.5 15.2Z"/></svg>
        <svg class="theme-toggle-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
    </button>

    <details class="account-menu">
        <summary class="account-trigger" aria-label="Menu akun {{ auth()->user()->nama }}">
            <span class="account-copy"><strong>{{ auth()->user()->nama }}</strong><span>{{ auth()->user()->nik }}</span></span>
            <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
        </summary>
        <div class="account-dropdown">
            <div class="account-dropdown-name"><strong>{{ auth()->user()->nama }}</strong><span>{{ auth()->user()->nik }}</span></div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="logout-button" type="submit"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M8 4H4.75A.75.75 0 0 0 4 4.75v10.5c0 .41.34.75.75.75H8M12 6l4 4-4 4M7 10h9"/></svg>Keluar</button>
            </form>
        </div>
    </details>
</header>
