<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Definir nova senha · RZKStore</title>
    <style>
        body{font:16px system-ui;background:#f3f5fa;color:#14213d;display:grid;min-height:100vh;place-items:center;margin:0}
        .card{box-sizing:border-box;background:white;border:1px solid #dde3ef;border-radius:16px;padding:32px;width:min(430px,calc(100% - 32px));box-shadow:0 12px 40px #14213d12}
        label{display:block;font-weight:600;margin:18px 0}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #ccd5e4;border-radius:8px;font:inherit;margin-top:6px}
        button{width:100%;padding:13px;border:0;border-radius:8px;background:#5856e9;color:white;font-weight:700;font-size:16px;cursor:pointer}
        .error{color:#a51e32}a{color:#4e4de0}
    </style>
</head>
<body>
<main class="card">
    <h1>Definir nova senha</h1>
    <p>Escolha uma senha com pelo menos 12 caracteres.</p>
    @if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>E-mail<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" maxlength="255"></label>
        <label>Nova senha<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
        <label>Confirme a nova senha<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
        <button type="submit">Redefinir senha</button>
    </form>
    <p><a href="{{ route('login') }}">Voltar ao login</a></p>
</main>
</body>
</html>
