{{-- Small layer over Filament's prebuilt CSS (the app has no front-end build step). Filament's rules are in @layer, so these win. --}}
<style>
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: color-mix(in oklab, var(--primary-600) 10%, transparent); }
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label { font-weight: 600; }
    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: color-mix(in oklab, var(--primary-400) 14%, transparent); }

    /* Sign-in, password reset and two-factor pages: same backdrop as the public site. */
    .fi-simple-layout { background: var(--primary-950); }
    .fi-simple-main { border-radius: 1rem; }

    /* Two stat cards per row on phones instead of a long single column. */
    @media (max-width: 47.99rem) {
        .fi-grid:has(> .fi-grid-col > .fi-sc-component > .fi-wi-stats-overview-stat) { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
        .fi-wi-stats-overview-stat { padding: 1rem; }
        .fi-wi-stats-overview-stat:has(.fi-wi-stats-overview-stat-chart) { padding-bottom: 2.25rem; }
        .fi-wi-stats-overview-stat .fi-wi-stats-overview-stat-value { font-size: 1.5rem; line-height: 2rem; }
    }

    .dm-soft { font-size: .875rem; text-align: center; color: var(--gray-500); }
    .dark .dm-soft { color: var(--gray-400); }
    .dm-rate { color: var(--c); }
    .dark .dm-rate { color: var(--cd); }

    #senders { display: block; margin-top: -1.5rem; }
    #senders, #policy-guide { scroll-margin-top: 5.5rem; }

    .dm-steps { list-style: none; margin: -.75rem 0; padding: 0; font-size: .875rem; }
    .dm-steps li { display: flex; align-items: center; gap: 1rem; padding: .875rem 0; }
    .dm-steps li + li { border-top: 1px solid color-mix(in oklab, var(--gray-500) 20%, transparent); }
    .dm-steps li > div, .dm-clear > div { flex: 1; min-width: 0; }
    .dm-steps strong, .dm-clear strong { font-weight: 600; overflow-wrap: anywhere; }
    .dm-steps p, .dm-clear p, .dm-more { color: var(--gray-600); margin: .125rem 0 0; font-size: .875rem; }
    .dm-more { margin-top: 1.25rem; }
    .dark :is(.dm-steps p, .dm-clear p, .dm-more) { color: var(--gray-400); }
    .dm-icon { flex: none; display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .625rem; color: var(--c); background: color-mix(in oklab, var(--c) 12%, transparent); }
    .dark .dm-icon { color: var(--cd); }
    .dm-icon svg { width: 1.375rem; height: 1.375rem; }
    .dm-clear { display: flex; align-items: center; gap: 1rem; font-size: .875rem; }
    .dm-clear svg { width: 2rem; height: 2rem; color: var(--success-600); }
    @media (max-width: 40rem) { .dm-steps li { display: grid; grid-template-columns: 2.5rem minmax(0, 1fr); align-items: start; gap: .625rem 1rem; } .dm-steps li > .fi-btn { grid-column: 2; justify-self: start; } }

    .dm-path { list-style: none; margin: 0 0 .5rem; padding: 0; display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: .375rem; font-size: .8125rem; }
    .dm-path li { border-top: .375rem solid color-mix(in oklab, var(--gray-500) 25%, transparent); padding-top: .5rem; color: var(--gray-600); }
    .dm-path li.done, .dm-path li.current { border-color: var(--primary-600); }
    .dm-path strong { display: block; font-weight: 600; }
    .dm-path .current strong { color: var(--primary-700); }
    .dark .dm-path li { color: var(--gray-400); }
    .dark .dm-path li.done, .dark .dm-path li.current { border-color: var(--primary-400); }
    .dark .dm-path .current strong { color: var(--primary-400); }
    @media (max-width: 40rem) {
        .dm-path { grid-auto-flow: row; gap: .25rem; }
        .dm-path li { display: flex; justify-content: space-between; border-top: 0; border-left: .375rem solid color-mix(in oklab, var(--gray-500) 25%, transparent); padding: .375rem .75rem; }
    }
</style>
