# Auditoria de dependências

O CI executa `composer audit --locked --format=json` e valida o relatório com `scripts/check-composer-audit.php`. Qualquer aviso desconhecido, pacote abandonado, alteração no intervalo reportado ou mudança da versão travada interrompe o CI.

## Exceções estritas atuais

O Packagist está reportando dois falsos positivos para `laravel/framework` `v13.46.0`:

- `PKSA-4hy6-m98j-dz9f` / `CVE-2026-114508`: intervalo apresentado como `>=12.45.0|<13.27.0`; a correção oficial começa em `13.27.0`.
- `PKSA-8qx3-n5y5-vvnd` / `CVE-2025-27515`: intervalo apresentado como `<11.44.1|>=12|<12.1.1`; as versões afetadas terminam antes de Laravel 13.

As páginas oficiais confirmam os limites corrigidos: [GHSA-5wcm-3v2w-8362](https://github.com/laravel/framework/security/advisories/GHSA-5wcm-3v2w-8362) e [GHSA-78fx-h6xr-vch4](https://github.com/laravel/framework/security/advisories/GHSA-78fx-h6xr-vch4). A exceção só aceita esses IDs, esses intervalos exatos e Laravel `13.46.0`. Ela não desativa a auditoria nem libera outros avisos. Se o lockfile ou o relatório mudar, o CI falha para revisão manual.
