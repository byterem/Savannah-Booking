<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Owner') | Savannah Grill</title>
    <style>
        :root {
            --cream: #faf6f0;
            --ink: #1f2a24;
            --muted: #6f6a60;
            --green: #1e4a3a;
            --green-soft: #e2efe6;
            --line: #e6ddcd;
            --card: #ffffff;
            --amber-bg: #fbe9cf;
            --amber-ink: #9a5b00;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--cream); color: var(--ink); }
        h1, .brand, .brand-mobile, .stat b { font-family: Georgia, "Times New Roman", serif; }
        a { color: inherit; text-decoration: none; }
        .shell { min-height: 100vh; display: flex; }
        .sidebar { display: none; }
        .page { flex: 1; width: 100%; min-width: 0; max-width: 720px; margin: 0 auto; padding: 0 20px 110px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; padding: 20px 0 8px; }
        .brand-mobile { font-size: 24px; font-weight: 700; color: var(--green); }
        .topbar-right { display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 15px; }
        .logout-link { background: none; border: 0; padding: 0; font: inherit; color: var(--muted); text-decoration: underline; cursor: pointer; }
        h1 { font-size: 38px; line-height: 1.1; margin: 8px 0 20px; font-weight: 700; }
        .flash { border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 15px; }
        .flash.success { background: var(--green-soft); color: var(--green); }
        .flash.error { background: var(--amber-bg); color: var(--amber-ink); }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
        .stat { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; }
        .stat b { display: block; font-size: 28px; line-height: 1.1; }
        .stat span { font-size: 13px; color: var(--muted); }
        .stat.tables-stat { display: none; }
        .list-head { display: none; }
        .booking { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 16px; margin-bottom: 14px; display: grid; grid-template-columns: auto 1fr auto; gap: 6px 8px; grid-template-areas: "time name status" "party party tables" "phone phone phone" "actions actions actions"; }
        .b-time { grid-area: time; font-weight: 700; font-size: 17px; }
        .b-name { grid-area: name; font-weight: 700; font-size: 17px; }
        .b-name::before { content: "· "; font-weight: 400; color: var(--muted); }
        .b-status { grid-area: status; justify-self: end; }
        .b-party { grid-area: party; color: var(--muted); font-size: 15px; }
        .b-tables { grid-area: tables; color: var(--muted); font-size: 14px; justify-self: end; }
        .b-phone { grid-area: phone; color: var(--muted); font-size: 15px; }
        .b-actions { grid-area: actions; display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        .b-actions form { display: flex; flex: 1; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap; }
        .badge.confirmed { background: var(--green-soft); color: var(--green); }
        .badge.pending { background: var(--amber-bg); color: var(--amber-ink); }
        .badge.cancelled { background: #eee9e0; color: var(--muted); }
        .deposit-due { color: var(--amber-ink); }
        .deposit-paid { color: var(--green); font-weight: 600; }
        .btn { display: inline-block; width: 100%; padding: 11px 16px; border-radius: 11px; font-size: 15px; font-weight: 600; border: 1px solid var(--line); background: var(--card); color: var(--ink); cursor: pointer; font-family: inherit; text-align: center; }
        .btn-primary { background: var(--green); border-color: var(--green); color: #fff; }
        .empty { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 24px 16px; color: var(--muted); text-align: center; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; display: flex; gap: 8px; padding: 12px 16px 16px; background: var(--cream); }
        .bottom-nav a { flex: 1; text-align: center; padding: 13px 8px; border-radius: 12px; border: 1px solid var(--line); background: var(--card); font-weight: 600; font-size: 16px; }
        .bottom-nav a.active { background: var(--green); border-color: var(--green); color: #fff; }
        .date-picker { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; margin-bottom: 22px; }
        .date-picker label { display: block; width: 100%; font-size: 14px; color: var(--muted); }
        .date-picker input { flex: 1; min-width: 160px; font-size: 16px; padding: 11px 12px; border: 1px solid var(--line); border-radius: 11px; background: var(--card); color: var(--ink); font-family: inherit; }
        .date-picker .btn { width: auto; padding: 11px 22px; }
        .date-picker .error { color: #b00020; font-size: 14px; width: 100%; }

        @media (min-width: 900px) {
            .sidebar { display: flex; flex-direction: column; width: 250px; flex-shrink: 0; background: var(--green); color: #fff; padding: 26px 20px; position: sticky; top: 0; height: 100vh; }
            .brand { font-size: 24px; font-weight: 700; line-height: 1.2; }
            .role-side { display: block; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 14px; font-weight: 400; color: #d7e5dc; margin-top: 4px; }
            .side-nav { display: flex; flex-direction: column; gap: 6px; margin-top: 34px; }
            .side-nav a { padding: 12px 14px; border-radius: 10px; font-weight: 600; font-size: 16px; color: #eaf2ec; }
            .side-nav a.active { background: rgba(255, 255, 255, .14); color: #fff; }
            .logout-form { margin-top: auto; }
            .logout { background: transparent; border: 1px solid rgba(255, 255, 255, .35); color: #fff; border-radius: 10px; padding: 10px 14px; width: 100%; font-size: 15px; cursor: pointer; font-family: inherit; }
            .page { max-width: none; padding: 32px 40px 40px; margin: 0; }
            .topbar { display: none; }
            .bottom-nav { display: none; }
            h1 { font-size: 42px; }
            .stats { grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
            .stat { padding: 16px 20px; }
            .stat b { font-size: 32px; }
            .list-head { display: grid; grid-template-columns: 100px 1fr 150px 110px 130px 240px; gap: 12px; padding: 12px 18px; background: #f4ecdf; border: 1px solid var(--line); border-bottom: 0; border-radius: 14px 14px 0 0; font-size: 13px; font-weight: 600; color: var(--muted); }
            .booking { grid-template-columns: 100px 1fr 150px 110px 130px 240px; grid-template-areas: "time name party tables status actions" ". phone . . . ."; align-items: center; gap: 4px 12px; padding: 14px 18px; border-radius: 0; margin: 0; border-top: 0; }
            .booking:last-child { border-radius: 0 0 14px 14px; }
            .b-name::before { content: ""; }
            .b-tables, .b-status { justify-self: start; }
            .b-phone { font-size: 13px; }
            .b-actions { margin-top: 0; }
            .b-actions form { flex: none; }
            .btn { width: auto; padding: 8px 14px; font-size: 14px; }
            .date-picker label { width: auto; margin-right: 4px; }
        }
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">Savannah Grill <span class="role-side">{{ auth()->user()->isOwner() ? 'Owner' : 'Receptionist' }}</span></div>
        <nav class="side-nav">
            <a href="{{ route('owner.today') }}" class="{{ $active === 'today' ? 'active' : '' }}">Today</a>
            <a href="{{ route('owner.calendar') }}" class="{{ $active === 'calendar' ? 'active' : '' }}">Calendar</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="logout">Log out</button>
        </form>
    </aside>

    <div class="page">
        <header class="topbar">
            <span class="brand-mobile">Savannah Grill</span>
            <span class="topbar-right">
                {{ auth()->user()->isOwner() ? 'Owner' : 'Receptionist' }}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-link">Log out</button>
                </form>
            </span>
        </header>

        <main>
            @if (session('success'))
                <div class="flash success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash error">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<nav class="bottom-nav">
    <a href="{{ route('owner.today') }}" class="{{ $active === 'today' ? 'active' : '' }}">Today</a>
    <a href="{{ route('owner.calendar') }}" class="{{ $active === 'calendar' ? 'active' : '' }}">Calendar</a>
</nav>
</body>
</html>
