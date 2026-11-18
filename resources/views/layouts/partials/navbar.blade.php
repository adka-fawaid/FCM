<header class="topbar">
    <button class="menu-toggle" type="button" data-sidebar-toggle aria-label="Sembunyikan menu" aria-expanded="true">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <div class="topbar-context">
        <span class="topbar-kicker">CHANGE MANAGEMENT FORM</span>
    </div>

    <details class="account-menu">
        <summary class="account-trigger" aria-label="Menu akun {{ auth()->user()->nama }}">
            <span class="account-copy"><strong>{{ auth()->user()->nama }}</strong><span>{{ auth()->user()->nik }}</span></span>
            <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
            <svg class="account-chevron" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg>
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
