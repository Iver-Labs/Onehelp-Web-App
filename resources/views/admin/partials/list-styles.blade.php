{{-- Shared styles for admin list pages (Users, Organizations): header, tabs, toolbar, table, row menu, drawer, modal. --}}
<style>
    .um, .al { padding: 0; overflow: hidden; }

    /* Header */
    .al-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.5rem .5rem; }
    .al-title { font-size: 1.25rem; font-weight: 800; color: var(--ad-ink); margin: 0; }
    .al-sub { margin: .15rem 0 0; font-size: .85rem; color: var(--ad-muted); font-variant-numeric: tabular-nums; }
    .al-btn { min-height: 40px; display: inline-flex; align-items: center; justify-content: center; gap: .45rem; }
    .al-btn--icon { padding-inline-start: 14px; padding-inline-end: 16px; }
    .btn-outline-secondary.al-btn {
        --bs-btn-color: var(--ad-ink); --bs-btn-border-color: #D3DEE2; --bs-btn-bg: #fff;
        --bs-btn-hover-bg: var(--ad-bg); --bs-btn-hover-color: var(--ad-ink); --bs-btn-hover-border-color: var(--ad-ink);
        --bs-btn-active-bg: var(--ad-bg); --bs-btn-active-color: var(--ad-ink); --bs-btn-active-border-color: var(--ad-ink);
    }

    /* Tabs */
    .al-tabs { display: flex; gap: .25rem; padding: 0 1.5rem; border-bottom: 1px solid var(--ad-line); overflow-x: auto; overflow-y: hidden; scrollbar-width: none; -ms-overflow-style: none; }
    .al-tabs::-webkit-scrollbar { display: none; }
    .al-tab {
        position: relative; display: inline-flex; align-items: center; gap: .5rem;
        padding: .85rem .75rem; color: var(--ad-muted); font-weight: 600; font-size: .92rem;
        text-decoration: none; white-space: nowrap;
        transition: color .15s ease;
    }
    .al-tab::after { content: ""; position: absolute; left: .5rem; right: .5rem; bottom: -1px; height: 3px; border-radius: 3px 3px 0 0; background: transparent; transition: background-color .15s ease; }
    .al-tab.is-active { color: var(--ad-ink); }
    .al-tab.is-active::after { background: var(--ad-teal); }
    .al-tab__count { min-width: 1.6rem; padding: .05rem .45rem; border-radius: 999px; background: #EDF1F3; color: #4A5A62; font-size: .75rem; font-weight: 700; text-align: center; font-variant-numeric: tabular-nums; }
    .al-tab.is-active .al-tab__count { background: var(--ad-teal-soft); color: var(--ad-teal); }

    /* Toolbar */
    .al-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; padding: 1rem 1.5rem; border-bottom: 1px solid var(--ad-line); background: #FAFCFC; }
    .al-search { position: relative; flex: 1 1 18rem; max-width: 26rem; }
    .al-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: var(--ad-muted); pointer-events: none; }
    .al-search .form-control { padding-left: 2.35rem; }
    .al-status { width: auto; min-width: 9.5rem; }
    .al-clear { font-weight: 600; font-size: .9rem; color: var(--ad-ink); text-decoration: underline; text-underline-offset: 3px; }

    /* Table */
    .al-table > thead th { background: #fff; }
    .al-table > thead th:first-child, .al-table > tbody td:first-child { padding-left: 1.5rem; }
    .al-table > thead th:last-child, .al-table > tbody td:last-child { padding-right: 1.25rem; }
    .al-sort { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; }
    .al-sort i { font-size: .7rem; opacity: .55; }
    th[aria-sort="ascending"] .al-sort, th[aria-sort="descending"] .al-sort { color: var(--ad-ink); }
    th[aria-sort="ascending"] .al-sort i, th[aria-sort="descending"] .al-sort i { opacity: 1; color: var(--ad-teal); }
    .al-muted { color: var(--ad-muted); font-size: .88rem; }
    .al-table tr.is-inactive .al-user__name, .al-table tr.is-inactive .al-avatar { opacity: .6; }

    .al-user { display: flex; align-items: center; gap: .75rem; min-width: 14rem; }
    .al-user__text { min-width: 0; }
    .al-user__name {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: 0; border: 0; background: none; text-align: start;
        font-weight: 700; color: var(--ad-ink); line-height: 1.3;
    }
    .al-user__email { font-size: .82rem; color: var(--ad-muted); overflow-wrap: anywhere; }
    /* In the table, long emails truncate (full address in the title and the profile drawer) */
    .al-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 22rem; }
    .al-user__meta { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .75rem; margin-top: .4rem; }
    .al-you { padding: .05rem .4rem; border-radius: 999px; background: #FFF1D6; color: #8A5A00; font-size: .68rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }

    .al-avatar {
        flex: none; width: 40px; height: 40px; border-radius: 50%;
        display: grid; place-items: center; overflow: hidden;
        font-weight: 800; font-size: .85rem; letter-spacing: .02em;
    }
    .al-avatar img { width: 100%; height: 100%; object-fit: cover; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit; }
    .al-avatar--volunteer { background: var(--ad-teal-soft); color: var(--ad-teal); }
    .al-avatar--organization { background: #E3EEF9; color: #1F5F99; }
    .al-avatar--admin { background: #F4D58D; color: var(--ad-ink); }
    .al-avatar--lg { width: 56px; height: 56px; font-size: 1.1rem; }

    .al-role { display: inline-flex; align-items: center; gap: .4rem; padding: .2rem .6rem; border-radius: 999px; font-size: .8rem; font-weight: 600; white-space: nowrap; }
    .al-role i { font-size: .75rem; }
    .al-role--volunteer { background: var(--ad-teal-soft); color: #1E5F55; }
    .al-role--organization { background: #E3EEF9; color: #1F5F99; }
    .al-role--admin { background: #EDF1F3; color: var(--ad-ink); }

    .al-role--neutral { background: #EDF1F3; color: #3F4F57; }

    /* Verification state: icon + label, never color alone */
    .al-verify { display: inline-flex; align-items: center; gap: .4rem; font-size: .88rem; font-weight: 600; white-space: nowrap; }
    .al-verify i { font-size: .85rem; }
    .al-verify--verified { color: #1C6152; }
    .al-verify--pending { color: #8A5A00; }
    .al-verify--unverified { color: #5B6B73; }

    .al-num { font-weight: 700; color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .al-small { font-size: .78rem; }
    .al-tab__count.is-warning { background: #FFF1D6; color: #8A5A00; }

    .al-status { display: inline-flex; align-items: center; gap: .45rem; font-size: .88rem; font-weight: 600; white-space: nowrap; }
    .al-status::before { content: ""; width: 8px; height: 8px; border-radius: 50%; }
    .al-status--active { color: #1C6152; }
    .al-status--active::before { background: #1F9D7A; }
    .al-status--inactive { color: #5B6B73; }
    .al-status--inactive::before { background: #9AA8AE; }

    .al-more {
        width: 36px; height: 36px; border-radius: 10px;
        display: inline-grid; place-items: center;
        border: 1px solid transparent; background: transparent; color: var(--ad-muted);
        transition: background-color .15s ease, color .15s ease;
    }
    .al-more[aria-expanded="true"] { background: var(--ad-bg); border-color: var(--ad-line); color: var(--ad-ink); }

    /* Menus: outer radius = item radius (8) + menu padding (6) */
    .al-menu { border-radius: 14px; padding: 6px; border-color: var(--ad-line); box-shadow: 0 12px 32px rgba(16, 40, 56, .14); min-width: 12rem; overscroll-behavior: contain; }
    .al-menu .dropdown-item { border-radius: 8px; display: flex; align-items: center; gap: .6rem; padding: .5rem .7rem; font-size: .9rem; color: var(--ad-text); }
    .al-menu .dropdown-item i { width: 1rem; text-align: center; color: var(--ad-muted); }
    .al-menu .dropdown-item:focus-visible { background: var(--ad-teal-soft); outline: none; }
    .al-menu .al-danger, .al-menu .al-danger i { color: #B23A2A; }
    .al-menu .dropdown-divider { margin: .3rem 0; }

    /* Empty state */
    .al-empty { text-align: center; padding: 3.5rem 1.5rem; color: var(--ad-muted); }
    .al-empty__icon { width: 56px; height: 56px; border-radius: 50%; display: inline-grid; place-items: center; background: var(--ad-bg); font-size: 1.3rem; margin-bottom: .9rem; }
    .al-empty h3 { font-size: 1.1rem; font-weight: 800; color: var(--ad-ink); margin-bottom: .3rem; }
    .al-empty p { margin-bottom: 1rem; }

    .al-pagination { display: flex; justify-content: center; padding: 1rem 1.5rem 1.25rem; border-top: 1px solid var(--ad-line); }
    .al-pagination .pagination { margin: 0; }

    /* Drawer */
    .al-drawer { --bs-offcanvas-width: 420px; }
    .al-drawer .offcanvas-header { border-bottom: 1px solid var(--ad-line); padding: 1rem 1.25rem; }
    .al-drawer .offcanvas-title { font-size: 1.05rem; font-weight: 800; color: var(--ad-ink); }
    .al-drawer .offcanvas-body { padding: 1.25rem; overscroll-behavior: contain; }
    .al-profile__head { display: flex; gap: 1rem; align-items: flex-start; }
    .al-profile__name { font-family: var(--font-display, inherit); font-size: 1.2rem; font-weight: 800; color: var(--ad-ink); line-height: 1.25; }
    .al-profile__chips { display: flex; flex-wrap: wrap; gap: .5rem .75rem; align-items: center; margin-top: .5rem; }
    .al-profile__section { font-family: var(--font-sans, inherit); font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ad-muted); margin: 1.5rem 0 .6rem; }
    .al-dl { display: grid; gap: .55rem; margin: 0; }
    .al-dl > div { display: grid; grid-template-columns: 7.5rem 1fr; gap: .75rem; font-size: .9rem; }
    .al-dl dt { font-weight: 500; color: var(--ad-muted); }
    .al-dl dd { margin: 0; color: var(--ad-text); overflow-wrap: anywhere; }
    .al-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-bottom: .9rem; }
    .al-stats > div { background: var(--ad-bg); border-radius: 12px; padding: .7rem .75rem; display: flex; flex-direction: column; }
    .al-stats strong { font-size: 1.15rem; color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .al-stats span { font-size: .75rem; color: var(--ad-muted); }
    .al-profile__bio { font-size: .9rem; color: var(--ad-text); line-height: 1.6; margin: .9rem 0 0; }
    .al-profile__actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--ad-line); }

    /* Modal: outer radius matches the dialog's inner padding rhythm */
    .al-modal { border: 0; border-radius: 18px; }
    .al-modal .modal-header { border-bottom: 0; padding: 1.25rem 1.5rem .25rem; }
    .al-modal .modal-title { font-size: 1.15rem; font-weight: 800; color: var(--ad-ink); }
    .al-modal .modal-body { padding: .75rem 1.5rem 1rem; }
    .al-modal .modal-footer { border-top: 0; padding: 0 1.5rem 1.25rem; gap: .5rem; }
    .al-modal .modal-footer > * { margin: 0; }

    /* Hover styling only on pointers that can hover (avoids stuck states on touch) */
    @media (hover: hover) {
        .al-tab:hover { color: var(--ad-ink); }
        .al-user__name:hover { color: var(--ad-teal); text-decoration: underline; text-underline-offset: 3px; }
        .al-more:hover { background: var(--ad-bg); color: var(--ad-ink); }
        .al-menu .dropdown-item:hover { background: var(--ad-teal-soft); }
        .al-menu .al-danger:hover { background: #FBE1DD; }
        .al-sort:hover { color: var(--ad-ink); }
        .al-clear:hover { color: var(--ad-teal); }
    }

    @media (max-width: 575.98px) {
        .al-head, .al-toolbar { padding-left: 1rem; padding-right: 1rem; }
        .al-tabs { padding: 0 .75rem; }
        .al-search { max-width: none; flex-basis: 100%; }
        .al-status { flex: 1; }
        .al-table > thead th:first-child, .al-table > tbody td:first-child { padding-left: 1rem; }
        .al-user { min-width: 0; }
        .al-truncate { max-width: calc(100vw - 11rem); }
    }
</style>
