{{-- Shared styles for the Personal Practice Plan pages and the dashboard card. --}}
<style>
  .plan-week{ border-top:1px solid var(--line); padding:22px 0 6px; }
  .plan-week:first-child{ border-top:none; padding-top:0; }
  .plan-week-head{ display:flex; align-items:baseline; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:12px; }
  .plan-week-head h4{ font-family:var(--font-display); font-size:17px; font-weight:600; }
  .plan-week-head .k{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.08em; text-transform:uppercase; color:var(--white-faint); }
  .plan-week.is-now .plan-week-head .k{ color:var(--success); }

  .plan-session{ display:flex; gap:14px; align-items:flex-start; padding:12px 0; border-bottom:1px solid var(--line); }
  .plan-session:last-child{ border-bottom:none; }
  .plan-thumb{
    width:96px; aspect-ratio:16/9; border-radius:8px; flex-shrink:0; overflow:hidden;
    background:var(--black-elev); display:flex; align-items:center; justify-content:center;
  }
  .plan-thumb img{ width:100%; height:100%; object-fit:cover; display:block; }
  .plan-thumb svg{ width:16px; height:16px; color:var(--white-faint); }
  .plan-session .t{ font-size:13.5px; font-weight:500; line-height:1.45; }
  .plan-session a.t{ text-decoration:underline; text-underline-offset:3px; text-decoration-color:var(--line-strong); }
  .plan-session .task{ font-size:12.5px; color:var(--white-dim); line-height:1.6; margin-top:4px; }
  .plan-session .m{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); margin-top:5px; }
  .plan-session.is-done .t, .plan-session.is-done .task{ color:var(--white-faint); }
  .plan-session.is-done a.t{ text-decoration-line:line-through; }

  .plan-tick{
    width:26px; height:26px; border-radius:50%; flex-shrink:0; margin-top:2px; cursor:pointer;
    border:1px solid var(--line-strong); background:transparent; color:transparent;
    display:flex; align-items:center; justify-content:center; transition:background .15s, color .15s;
  }
  .plan-tick svg{ width:13px; height:13px; }
  .plan-tick:hover{ color:var(--white-faint); }
  .plan-tick.is-done{ background:var(--success); border-color:var(--success); color:#111; }
  .plan-tick[disabled]{ opacity:.6; cursor:default; }

  .plan-bar{ height:6px; border-radius:999px; background:var(--black-elev); overflow:hidden; }
  .plan-bar > span{ display:block; height:100%; background:var(--success); border-radius:999px; transition:width .25s ease; }

  .plan-meta{ display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .plan-source{ font-family:var(--font-mono); font-size:10.5px; color:var(--white-faint); }

  .plan-chips{ display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
  .plan-chip{
    font-size:11.5px; padding:5px 10px; border-radius:999px; cursor:pointer;
    border:1px solid var(--line); background:transparent; color:var(--white-dim);
  }
  .plan-chip:hover{ color:var(--white); border-color:var(--line-strong); }

  @media(max-width:600px){
    .plan-thumb{ width:72px; }
  }
</style>
