<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Instalação RZKStore</title>
<style>body{font:16px system-ui;background:#f3f5fa;color:#14213d;margin:0}.wrap{max-width:900px;margin:40px auto;padding:24px}.card{background:white;border:1px solid #dde3ef;border-radius:16px;padding:26px;margin:18px 0;box-shadow:0 8px 30px #14213d0b}h1{margin:0 0 8px}p{color:#63718a}.checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}.check{padding:11px;border:1px solid #e5e9f1;border-radius:9px}.ok{color:#13875b}.bad{color:#bd3345}form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}label{font-weight:600;font-size:14px}input{display:block;box-sizing:border-box;width:100%;margin-top:6px;padding:12px;border:1px solid #ccd5e4;border-radius:8px;font:inherit}button{grid-column:1/-1;background:#5856e9;color:white;border:0;border-radius:9px;padding:14px;font-weight:700;font-size:16px;cursor:pointer}.errors{background:#fff0f0;color:#a51e32;padding:15px;border-radius:9px}.note{font-size:14px}@media(max-width:650px){.wrap{margin:10px auto;padding:12px}form{grid-template-columns:1fr}}</style></head>
<body><main class="wrap"><h1>Configurar RZKStore</h1><p>O assistente verifica o servidor e configura o banco e o primeiro administrador.</p>
<section class="card"><h2>Requisitos do servidor</h2><div class="checks">@foreach($requirements as $name => $passed)<div class="check {{ $passed ? 'ok' : 'bad' }}">{{ $passed ? '✓' : '✕' }} {{ $name }}</div>@endforeach</div></section>
<section class="card"><h2>Dados da instalação</h2>@if($errors->any())<div class="errors"><strong>Revise os campos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ route('installer.install') }}">@csrf
<label>Nome da loja<input name="app_name" required maxlength="100" value="{{ old('app_name','RZKStore') }}"></label>
<label>Host MySQL<input name="db_host" required value="{{ old('db_host','localhost') }}"></label>
<label>Porta MySQL<input name="db_port" type="number" required value="{{ old('db_port','3306') }}"></label>
<label>Nome do banco<input name="db_database" required maxlength="100"></label>
<label>Usuário do banco<input name="db_username" required maxlength="100"></label>
<label>Senha do banco<input name="db_password" type="password" autocomplete="new-password"></label>
<label>Nome do administrador<input name="admin_name" required maxlength="100"></label>
<label>E-mail do administrador<input name="admin_email" type="email" required maxlength="190"></label>
<label>Senha do administrador (mínimo 12 caracteres)<input name="admin_password" type="password" minlength="12" required autocomplete="new-password"></label>
<label>Confirme a senha<input name="admin_password_confirmation" type="password" minlength="12" required autocomplete="new-password"></label>
<button type="submit" @disabled(in_array(false, $requirements, true))>Testar conexão e instalar</button></form><p class="note">Use um banco vazio criado no DirectAdmin. O instalador ficará bloqueado após a conclusão.</p></section></main></body></html>
