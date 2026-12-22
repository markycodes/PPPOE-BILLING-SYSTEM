<div class="page-skeleton {{ ($variant ?? 'app') === 'auth' ? 'page-skeleton-auth' : '' }}" id="page-skeleton" aria-hidden="true">
    @if(($variant ?? 'app') === 'auth')
        <div class="skeleton-auth-card">
            <div class="skeleton-brand"><span class="skeleton-block skeleton-logo"></span><span class="skeleton-block skeleton-brand-name"></span></div>
            <span class="skeleton-block skeleton-eyebrow"></span>
            <span class="skeleton-block skeleton-title"></span>
            <span class="skeleton-block skeleton-copy"></span>
            <span class="skeleton-block skeleton-input"></span>
            <span class="skeleton-block skeleton-input"></span>
            <span class="skeleton-block skeleton-button"></span>
        </div>
    @else
        <div class="skeleton-shell">
            <aside class="skeleton-sidebar">
                <div class="skeleton-brand"><span class="skeleton-block skeleton-logo"></span><span class="skeleton-block skeleton-brand-name"></span></div>
                <span class="skeleton-block skeleton-nav-label"></span>
                @for($item = 0; $item < 7; $item++)
                    <span class="skeleton-block skeleton-nav-item"></span>
                @endfor
            </aside>
            <main class="skeleton-main">
                <div class="skeleton-topbar"><span class="skeleton-block skeleton-copy"></span><span class="skeleton-block skeleton-copy"></span></div>
                <div class="skeleton-content">
                    <span class="skeleton-block skeleton-eyebrow"></span>
                    <span class="skeleton-block skeleton-title"></span>
                    <div class="skeleton-metrics">
                        @for($item = 0; $item < 3; $item++)
                            <span class="skeleton-block skeleton-metric"></span>
                        @endfor
                    </div>
                    <span class="skeleton-block skeleton-panel"></span>
                    <span class="skeleton-block skeleton-table"></span>
                </div>
            </main>
        </div>
    @endif
</div>
