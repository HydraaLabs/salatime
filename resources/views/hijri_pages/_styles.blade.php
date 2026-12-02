{{-- Month grid styles shared by the Hijri hub calendar and the month pages. --}}
@once
<style>
    .hc-layout { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(280px, .75fr); gap: 22px; align-items: start; }
    .hc-card { padding: 22px; }
    .hc-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .hc-title { text-align: center; min-width: 0; }
    .hc-title h2 { margin: 0; font-size: clamp(1.3rem, 2.6vw, 1.75rem); line-height: 1.2; letter-spacing: -.02em; }
    .hc-title a:hover { color: var(--green-700); }
    .hc-title span { display: block; color: var(--muted); font-size: .9rem; }
    .hc-nav { flex: 0 0 auto; width: 44px; height: 44px; border: 1px solid var(--line); border-radius: 50%; background: white; color: var(--green-800); font: inherit; font-size: 1.4rem; line-height: 1; cursor: pointer; }
    .hc-nav:hover:not(:disabled) { border-color: var(--gold); }
    .hc-nav:disabled { opacity: .35; cursor: default; }
    [dir="rtl"] .hc-nav { transform: scaleX(-1); }
    .hc-tools { display: flex; flex-wrap: wrap; align-items: end; gap: 10px 14px; margin-top: 18px; padding: 14px; border-radius: 16px; background: var(--mint); }
    .hc-tools label { display: grid; gap: 4px; flex: 1 1 180px; color: var(--green-800); font-size: .78rem; font-weight: 800; }
    .hc-tools select { width: 100%; min-height: 42px; padding: 8px 10px; border: 1px solid var(--line); border-radius: 10px; background: white; color: var(--ink); font: inherit; font-size: .92rem; font-weight: 600; }
    .hc-today { min-height: 42px; padding: 8px 16px; border: 0; border-radius: 999px; background: var(--gold); color: #18251e; font: inherit; font-weight: 800; cursor: pointer; }
    .hc-note { margin: 10px 2px 0; color: var(--muted); font-size: .84rem; }
    .hc-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; margin-top: 16px; }
    .hc-wd { padding: 6px 0; color: var(--muted); font-size: .74rem; font-weight: 800; text-align: center; text-transform: uppercase; letter-spacing: .03em; }
    .hc-day { position: relative; display: flex; flex-direction: column; justify-content: space-between; min-height: 78px; padding: 8px 9px; border: 1px solid var(--line); border-radius: 14px; background: white; }
    .hc-day b { font-size: 1.35rem; line-height: 1; color: var(--ink); }
    .hc-day small { color: var(--muted); font-size: .74rem; line-height: 1.2; }
    .hc-day em { overflow: hidden; margin-top: 4px; color: #8a6410; font-size: .68rem; font-style: normal; font-weight: 700; line-height: 1.15; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .hc-day.is-friday { background: #f7faf8; }
    .hc-day.has-event { border-color: #ecd9a6; background: #fdf9ee; }
    .hc-day.has-event::after { content: ""; position: absolute; top: 9px; inset-inline-end: 9px; width: 7px; height: 7px; border-radius: 50%; background: var(--gold); }
    .hc-day.is-today { border: 2px solid var(--green-700); background: var(--green-800); }
    .hc-day.is-today b, .hc-day.is-today small, .hc-day.is-today em { color: white; }
    .hc-pad { min-height: 78px; }
    .hc-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-top: 14px; font-size: .88rem; }
    .hc-foot a { color: var(--green-700); font-weight: 800; }
    .hc-events { padding: 22px; }
    .hc-events h2 { margin: 0 0 12px; font-size: 1.3rem; }
    .hc-events ol { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
    .hc-events li { display: grid; grid-template-columns: 1fr auto; gap: 2px 12px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 14px; }
    .hc-events li strong { font-size: .98rem; }
    .hc-events li span { grid-column: 1; color: var(--muted); font-size: .82rem; }
    .hc-events li mark { grid-row: 1 / span 2; grid-column: 2; align-self: center; padding: 4px 10px; border-radius: 999px; background: #fbf6e7; color: #7a5a12; font-size: .78rem; font-weight: 800; white-space: nowrap; }
    @media (max-width: 900px) { .hc-layout { grid-template-columns: 1fr; } }
    @media (max-width: 640px) {
        .hc-card, .hc-events { padding: 14px; }
        .hc-grid { gap: 4px; }
        .hc-day, .hc-pad { min-height: 58px; padding: 6px; border-radius: 10px; }
        .hc-day b { font-size: 1.05rem; }
        .hc-day small { font-size: .66rem; }
        .hc-day em { display: none; }
        .hc-day.has-event::after { top: 6px; inset-inline-end: 6px; width: 6px; height: 6px; }
        .hc-wd { font-size: .64rem; }
    }
</style>
@endonce
