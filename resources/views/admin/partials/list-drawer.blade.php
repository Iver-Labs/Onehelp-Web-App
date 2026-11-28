{{--
    Shared side drawer for admin list pages.
    Any element with data-drawer="key" opens it with the content of <template id="drawer-tpl-key">.
    Also wires [data-autosubmit] filters (inline onchange handlers are blocked by the CSP).
--}}
<div class="offcanvas offcanvas-end al-drawer" tabindex="-1" id="listDrawer" aria-labelledby="listDrawerTitle">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title" id="listDrawerTitle">{{ $drawerTitle ?? 'Details' }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body" id="listDrawerBody"></div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit(); });
    });

    var drawerEl = document.getElementById('listDrawer');
    var drawerBody = document.getElementById('listDrawerBody');
    if (!drawerEl || !window.bootstrap) return;
    var drawer = bootstrap.Offcanvas.getOrCreateInstance(drawerEl);
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-drawer]');
        if (!trigger) return;
        var tpl = document.getElementById('drawer-tpl-' + trigger.getAttribute('data-drawer'));
        if (!tpl) return;
        drawerBody.replaceChildren(tpl.content.cloneNode(true));
        drawer.show(trigger);
    });
})();
</script>
@endpush
