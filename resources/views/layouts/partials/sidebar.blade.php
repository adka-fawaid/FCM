<aside class="app-sidebar" aria-label="Navigasi utama">
    <a class="brand-lockup" href="{{ route('dashboard') }}">
        <img class="brand-logo" src="{{ asset('img/logo.png') }}" alt="Phapros">
    </a>
    <p class="sidebar-label">MENU UTAMA</p>
    <nav class="sidebar-nav">
        <a class="sidebar-link{{ request()->is('dashboard') ? ' is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->is('dashboard')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m3.5 10 8.5-7 8.5 7v9.25a.75.75 0 0 1-.75.75h-5.5v-6h-4.5v6h-5.5a.75.75 0 0 1-.75-.75V10Z"/></svg></span>Dashboard
        </a>
        <a class="sidebar-link{{ request()->routeIs('entry-form', 'documents.module.create', 'documents.module.edit') ? ' is-active' : '' }}" href="{{ route('entry-form') }}" data-cmf-step-link data-cmf-step-target="cr" @if (request()->routeIs('entry-form', 'documents.module.create', 'documents.module.edit')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M8 4.75h8.5L20 8.2v11.05a.75.75 0 0 1-.75.75H4.75a.75.75 0 0 1-.75-.75V5.5a.75.75 0 0 1 .75-.75H8Z"/><path d="M15.5 4.9v3.6H19M8 12h8M8 15.5h8"/></svg></span>Entry Form
        </a>
        <a class="sidebar-link{{ request()->routeIs('documents.all') ? ' is-active' : '' }}" href="{{ route('documents.all') }}" @if (request()->routeIs('documents.all')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 5.5h14M5 10h14M5 14.5h9M5 19h14"/><path d="M3.5 5.5h.01M3.5 10h.01M3.5 14.5h.01M3.5 19h.01"/></svg></span>Daftar Dokumen
        </a>
        @if (auth()->user()->isAdmin())
            <a class="sidebar-link{{ request()->is('master-anggota*') ? ' is-active' : '' }}" href="{{ route('members.index') }}" @if (request()->is('master-anggota*')) aria-current="page" @endif>
                <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.2a3.3 3.3 0 0 0-3.3-3.3H6.3A3.3 3.3 0 0 0 3 18.8V20M9.5 12.5a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM16 4.7a4 4 0 0 1 0 7.7M17.5 15.6a3.3 3.3 0 0 1 3.5 3.2V20"/></svg></span>Master Anggota
            </a>
        @endif
    </nav>
    <div class="sidebar-bottom">
        <span class="sidebar-bottom-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3.75 6.5h16.5v11h-16.5z"/><path d="m4.5 7.25 7.5 6 7.5-6"/></svg></span>
        <a class="sidebar-bottom-copy" href="mailto:?subject=Bantuan%20Change%20Management%20Form" aria-label="Kirim email ke administrator TI">
            <strong>Butuh bantuan?</strong><small>Hubungi administrator TI.</small>
        </a>
    </div>
</aside>
