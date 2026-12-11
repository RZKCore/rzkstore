<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name', 'RZKStore') }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font:15px/1.5 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f3f5fa;color:#14213d}
        a{color:#4f46e5;text-decoration:none}
        .shell{display:flex;min-height:100vh}
        .side{width:250px;flex:0 0 250px;background:#101a2b;color:#fff;padding:26px 16px}
        .brand{font-size:22px;font-weight:800;letter-spacing:-.03em;margin:0 10px 36px}
        .nav-label{margin:0 10px 10px;color:#8292ac;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
        .side a{display:flex;align-items:center;gap:11px;color:#c5d2e7;text-decoration:none;padding:12px;border-radius:9px;margin:5px 0;font-weight:550}
        .side a:hover,.side a.active{background:#24324b;color:#fff}
        .main{flex:1;min-width:0}
        .top{height:72px;background:#fff;border-bottom:1px solid #e1e6ef;padding:14px 34px;display:flex;justify-content:flex-end;align-items:center;gap:15px}
        .top form{margin:0}
        .top .user-name{font-weight:650;color:#283957}
        .locale-form{display:flex;align-items:center;gap:7px;margin:0}
        .locale-form label{font-size:12px;font-weight:650;color:#687894}
        .locale-form select{min-height:38px;padding:6px 9px;border:1px solid #d9dfeb;border-radius:8px;background:#fff;color:#34415e;font:inherit}
        .content{width:min(100%,1380px);padding:38px 42px;margin:0 auto}
        .page-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:22px;margin-bottom:28px}
        .page-heading h1{margin:0;font-size:32px;line-height:1.2;letter-spacing:-.035em;color:#10203d}
        .page-heading p{margin:8px 0 0}
        .eyebrow{color:#5554df;font-size:12px;font-weight:800;letter-spacing:.1em;margin:0 0 10px!important}
        .muted{color:#687894}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin:26px 0}
        .card{background:#fff;border:1px solid #e0e6ef;border-radius:14px;padding:24px;box-shadow:0 8px 28px #1b2b4608}
        .form-card{max-width:1050px}
        .table-card{padding:22px 24px}
        .section-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}
        .section-heading h2,.card h2{font-size:18px;margin:0;color:#172744}
        .section-heading p{margin:5px 0 0;font-size:14px}
        .value{font-size:32px;font-weight:800;margin-top:8px}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;border-bottom:1px solid #e9edf3;padding:14px 12px;vertical-align:middle}
        th{font-size:11px;color:#73819a;letter-spacing:.08em;text-transform:uppercase;font-weight:750}
        td{font-size:14px}
        .table-scroll{overflow-x:auto}
        .empty-state{text-align:center;color:#687894;padding:36px 16px}
        .pagination{padding-top:18px}
        .status-pill,.pill{display:inline-flex;align-items:center;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:700;background:#f0f0ff;color:#5554df}
        .status-active{background:#e8f8f0;color:#137547}
        .status-draft{background:#fff6df;color:#946200}
        .status-archived{background:#f0f2f6;color:#687894}
        .button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:9px 15px;border:1px solid transparent;border-radius:9px;font:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}
        .button:hover{transform:translateY(-1px)}
        .button-primary{color:#fff;background:#5554df;border-color:#5554df}
        .button-primary:hover{background:#4544c8}
        .button-secondary{color:#34415e;background:#fff;border-color:#d9dfeb}
        .button-secondary:hover{background:#f7f8fc;border-color:#bac5d8}
        .button-small{min-height:34px;padding:6px 10px;font-size:12px}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
        .field{display:flex;flex-direction:column;gap:7px;min-width:0;color:#293956;font-size:13px;font-weight:700}
        .field small{color:#7a879d;font-size:12px;font-weight:450}
        .field-wide{grid-column:1/-1}
        .field input,.field select,.field textarea{width:100%;min-height:44px;padding:10px 12px;border:1px solid #d7deea;border-radius:8px;background:#fff;color:#182743;font:inherit;font-weight:450;outline:none}
        .field textarea{min-height:110px;resize:vertical}
        .field input[type=file]{padding:8px;background:#fafbfe}
        .field input:focus,.field select:focus,.field textarea:focus{border-color:#7775f0;box-shadow:0 0 0 3px #5554df1c}
        .form-actions{display:flex;justify-content:flex-end;padding-top:4px}
        .alert-error,.alert-success{padding:14px 16px;border-radius:10px;margin:0 0 22px}
        .alert-error{background:#fff0f1;border:1px solid #ffd2d5;color:#a82835}
        .alert-error ul{margin:8px 0 0;padding-left:20px}
        .alert-success{background:#eaf8f1;border:1px solid #c4ebd6;color:#176b43}
        .preflight-card{max-width:1050px;margin-bottom:24px}
        .preflight-list{list-style:none;padding:0;margin:0;display:grid;gap:12px}
        .preflight-list li{display:flex;align-items:flex-start;gap:12px;border-top:1px solid #edf0f5;padding-top:12px}
        .preflight-list li:first-child{border-top:0;padding-top:0}
        .preflight-list p{margin:2px 0 0;font-size:13px}
        .preflight-badge{display:inline-flex;flex:none;align-items:center;border-radius:999px;padding:4px 9px;font-size:11px;font-weight:750;background:#f0f2f6;color:#687894}
        .preflight-pass{background:#e8f8f0;color:#137547}
        .preflight-fail{background:#fff0f1;color:#a82835}
        .preflight-warning{background:#fff6df;color:#946200}
        .update-error{margin-top:6px;font-size:12px;color:#a82835}
        .update-error summary{cursor:pointer;font-weight:700}
        .update-error p{max-width:420px;white-space:normal;overflow-wrap:anywhere;margin:6px 0}
        @media(max-width:800px){.side{width:76px;flex-basis:76px;padding:22px 10px}.brand{font-size:0;margin:0 8px 30px}.brand:before{content:"R";font-size:22px}.nav-label{display:none}.side a{font-size:0;justify-content:center}.side a .nav-text{display:none}.content{padding:26px 18px}.top{padding:12px 18px}}
        @media(max-width:560px){.page-heading{align-items:flex-start;flex-direction:column}.page-heading h1{font-size:27px}.form-grid{grid-template-columns:1fr}.field-wide{grid-column:auto}.card{padding:18px}.table-card{padding:16px}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="side">
        <div class="brand">{{ config('app.name', 'RZKStore') }}</div>
        <p class="nav-label">{{ __('admin.panel') }}</p>
        <a href="{{ route('admin.overview') }}">▦ <span class="nav-text">{{ __('admin.overview') }}</span></a>
        <a href="{{ route('admin.products') }}">◈ <span class="nav-text">{{ __('admin.products') }}</span></a>
        <a href="{{ route('admin.licenses') }}">▤ <span class="nav-text">{{ __('admin.licenses') }}</span></a>
        <a href="{{ route('admin.updates') }}">↻ <span class="nav-text">{{ __('admin.updates') }}</span></a>
        <a href="{{ route('admin.audit') }}">◷ <span class="nav-text">{{ __('admin.audit') }}</span></a>
        <a href="{{ route('admin.settings') }}">⚙ <span class="nav-text">{{ __('admin.settings') }}</span></a>
    </aside>
    <main class="main">
        <header class="top">
            <form method="post" action="{{ route('admin.locale') }}" class="locale-form">
                @csrf
                <label for="admin-locale">{{ __('admin.language') }}</label>
                <select id="admin-locale" name="locale" onchange="this.form.submit()" aria-label="{{ __('admin.language') }}">
                    <option value="pt_BR" @selected(app()->getLocale() === 'pt_BR')>Português</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                </select>
            </form>
            <span class="user-name">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="button button-secondary" type="submit">{{ __('admin.logout') }}</button></form>
        </header>
        <section class="content">@yield('content')</section>
    </main>
</div>
</body>
</html>
