# RZKStore — nova plataforma

Nova aplicação da RZKCore, construída do zero em Laravel 13. O Key Server atual permanece como referência e serviço ativo até a homologação e migração planejada.

## Objetivo

Uma loja e plataforma de distribuição de produtos digitais (temas, plugins e outros produtos), com licenças, ativações por domínio, downloads autenticados e atualizações independentes do servidor e dos produtos via GitHub Releases.

## Estado

O projeto está em homologação com a candidata assinada `v0.1.3-rc.6`. O operador confirmou a atualização para RC6 na hospedagem, o retorno normal do painel e a atualização do ZetaFlix de `1.4.10` para `1.4.11`. O Companion não está disponível nesta instalação e sua compatibilidade não está validada. Os gates restantes de WordPress e rollback estão listados em [docs/RC-CHECKLIST.md](docs/RC-CHECKLIST.md). O Key Server legado permanece ativo e nenhuma migração de licenças em produção foi feita.

Não declarar estável até fechar os bloqueadores da checklist. As releases `-rc` são pré-lançamentos para staging, não versões estáveis.

O plano priorizado de estabilidade e novas funções está em [docs/ROADMAP.md](docs/ROADMAP.md).

## Requisitos alvo

- PHP 8.3+ e extensões exigidas pelo Laravel 13.
- MySQL/MariaDB compatível, HTTPS e armazenamento gravável fora da área pública.
- Pacote de hospedagem preparado com dependências Composer (`vendor/`) incluídas.
- DirectAdmin apontando o domínio para `public/`; validar alternativa document-root caso o plano não permita isso.

## GitHub Actions e pacotes

O workflow `Test RZKStore` executa `composer audit --locked`, a suíte SQLite, o smoke test HTTP do instalador limpo e as migrações MySQL 8.4 a cada push/PR. Publicar uma tag `v*` constrói o ZIP autossuficiente com `vendor/`, checksum, manifesto, assinatura Ed25519 e GitHub Release; tags `-rc`, `-beta` e `-alpha` são publicadas como pré-lançamentos. Executar manualmente o workflow cria o mesmo pacote assinado como artefato temporário de staging, sem criar tag ou Release. A chave privada Ed25519 permanente está guardada no secret `RZKSTORE_RELEASE_SIGNING_SECRET` do GitHub. A chave pública correspondente já vem no código e no `.env.example`; a instalação pode sobrescrevê-la com `RZKSTORE_RELEASE_SIGNING_PUBLIC_KEY`. Nunca copie a chave privada para a hospedagem. Ainda não há Release estável.

## Princípios de arquitetura

1. Separar catálogo, pedidos, concessões de produto (entitlements), licenças, distribuição e administração.
2. Migrações incrementais, backups e rollback; não sobrescrever configuração de produção em atualização.
3. Compatibilidade versionada com a API atualmente usada pelo Dooplay, ZetaFlix e Companion.
4. Segredos GitHub apenas no servidor; token de leitura mínimo, validação de origem/versão/SHA-256 dos pacotes.
5. Atualizador transacional: verificar pré-condições, baixar para área temporária, validar, backup, aplicar, migrar, health check e reverter se falhar.
6. Instalador web com etapas, validação, proteção CSRF, criação do primeiro administrador e bloqueio persistente após concluir.
7. Pacotes de produção contendo `vendor/`, sem exigir Composer nem SSH na hospedagem.

## Atualizações integradas

O painel consulta por padrão `RZKCore/rzkstore`, sem exigir token para repositório público. Para um repositório privado, configure `RZKSTORE_GITHUB_TOKEN` com leitura de conteúdo e releases. A consulta estável usa a última Release estável; para homologar pré-lançamentos, configure `RZKSTORE_UPDATE_CHANNEL=rc` (ou `beta`/`alpha`) no `.env` e limpe o cache de configuração (`php artisan config:clear`). A página informa quando o canal ainda não tem Release publicada. O repositório público ainda precisa receber a primeira Release oficial para haver pacote disponível.

- **Script RZKStore:** consulta releases oficiais, exibe versão atual/disponível e notas, valida assinatura/checksum e compatibilidade, gera backup, aplica arquivos e migrações, registra auditoria e tenta rollback automático se health check falhar.
- **Temas/plugins:** catálogo de versões e canais (estável/pré-lançamento), metadados de compatibilidade, checksum, entrega privada autorizada pela licença, histórico e endpoint de atualização WordPress compatível.
- Os dois fluxos são independentes: produto pode atualizar sem atualizar o servidor e vice-versa. Nenhum pacote é executado apenas por ser baixado do GitHub.

## E-mail operacional

O painel permite recuperar a senha de administrador por link temporário. Antes de usar em produção, configure um mailer de saída funcional no `.env` (`MAIL_MAILER=smtp`, host, porta, usuário, senha e remetente) e teste a entrega. O valor `MAIL_MAILER=log` do `.env.example` é apenas para desenvolvimento e grava a mensagem no log em vez de enviá-la.

## Fases até a versão estável

0. Especificação e inventário dos contratos atuais.
1. Base Laravel, ambientes, CI e regras de segurança.
2. Instalador web e verificador de requisitos.
3. Autenticação, autorização e painel profissional multilíngue.
4. Catálogo multiproduto, versões e canais.
5. Licenças, entitlements, ativações e auditoria.
6. API compatível com integrações atuais e testes de contrato.
7. Distribuição segura de ZIPs para temas/plugins.
8. Atualizador do servidor via GitHub, com backup, health check e rollback.
9. Atualizador integrado de temas/plugins e endpoints WordPress.
10. Loja, pedidos, pagamentos e concessão pós-confirmação — gateway e regras comerciais serão decididos antes desta fase.
11. Auditoria de segurança, testes funcionais e carga compatível com hospedagem.
12. Empacotamento DirectAdmin, documentação, homologação e Release estável.

## Aceite de produção

- Instalação limpa pelo navegador com pacote autossuficiente, sem Composer/SSH na hospedagem.
- Atualização do servidor e dos produtos testada com pacote válido, pacote adulterado, falha durante aplicação e restauração de backup.
- API antiga passa testes de contrato e regressão em cópias de homologação de Dooplay/ZetaFlix/Companion.
- Fluxos de licenças, limites, revogação, pagamentos e downloads auditados.
- Backup efetivamente restaurado; nenhum achado crítico/alto aberto.
- Release estável inclui ZIP instalável, checksum, notas, requisitos e guia de atualização.

## Decisões ainda necessárias

- Gateway(s), moeda(s), pagamento único/assinatura, reembolso e regras fiscais.
- Compra com conta ou entrega por link seguro de e-mail.
- A política de domínio/licença aplicada aos downloads e atualizações.
- Requisitos reais do plano DirectAdmin: versão PHP por domínio, extensões, limite de upload/tempo e possibilidade de apontar para `public/`.
