<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar senha · RZKStore</title>
    <style>
        body{font:16px system-ui;background:#f3f5fa;color:#14213d;display:grid;min-height:100vh;place-items:center;margin:0}
        .card{box-sizing:border-box;background:white;border:1px solid #dde3ef;border-radius:16px;padding:32px;width:min(430px,calc(100% - 32px));box-shadow:0 12px 40px #14213d12}
        label{display:block;font-weight:600;margin:18px 0}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #ccd5e4;border-radius:8px;font:inherit;margin-top:6px}
        button{width:100%;padding:13px;border:0;border-radius:8px;background:#5856e9;color:white;font-weight:700;font-size:16px;cursor:pointer}
        .error{color:#a51e32}.status{color:#087344}a{color:#4e4de0}
    </style>
</head>
<body>
<main class="card">
    <h1>Recuperar senha</h1>
    <p>Informe o e-mail da conta de administrador. Se ela existir, enviaremos um link de redefinição.</p>
    @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    @if(session('status'))<p class="status">{{ session('status') }}</p>@endif
    <form method="post" action="{{ route('password.email') }}">
        @csrf
        <label>E-mail<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255"></label>
        <button type="submit">Enviar instruções</button>
    </form>
    <p><a href="{{ route('login') }}">Voltar ao login</a></p>
</main>
</body>
</html>
