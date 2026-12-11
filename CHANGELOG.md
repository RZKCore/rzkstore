# Changelog

## 0.1.3-rc.25 — 2026-12-11

- Corrige a API EDD-like do RZKStore para aceitar o canal de atualização solicitado por clientes WordPress, incluindo `rc`, `beta` e `alpha`.
- Clientes antigos que não enviam canal continuam consultando `stable`; metadados e download assinado ficam vinculados ao mesmo canal para impedir troca de release entre consulta e download.
- A candidata requer CI e homologação no DirectAdmin antes de ser considerada pronta para produção.

## 0.1.3-rc.24 — 2026-12-11

- Adiciona Configurações do sistema para nome/URL pública/fuso/idioma padrão, repositório/canal GitHub e SMTP, sem editar arquivos da aplicação; a chave pública de confiança permanece somente leitura.
- Guarda segredos GitHub/SMTP cifrados no banco, oferece envio de teste ao administrador autenticado e registra na auditoria somente os nomes dos campos alterados.
- Chaves de aplicação, banco, caminhos, chave pública de confiança e chave privada de assinatura permanecem protegidas. CI, pacote DirectAdmin, SHA-256, manifesto e assinatura Ed25519 publicados; homologação em staging pendente.

## 0.1.3-rc.23 — 2026-12-11

- Completa a localização pt-BR/inglês das telas de cadastro/edição de produto, publicação de versão, detalhes do produto e ficha da licença.
- Formata datas conforme o idioma selecionado e adiciona testes de navegação nessas telas com inglês persistido.
- PR #15 integrada; CI do PR, CI do `main` e pipeline da tag passaram. ZIP DirectAdmin, SHA-256, manifesto e assinatura foram publicados na [Release RC23](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.23). Homologação em staging pendente; esta candidata não está pronta para produção.

## 0.1.3-rc.22 — 2026-12-11

- Expande as traduções do painel para auditoria e atualizações; complementa as telas de licença e produto iniciadas na RC21.
- Inclui regressão para auditoria em inglês. CI e assinatura passaram; ZIP, SHA-256, manifesto e assinatura estão na [Release RC22](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.22). Homologação pendente.

## 0.1.3-rc.21 — 2026-12-11

- Inicia a localização do painel administrativo em português e inglês, com escolha persistida na sessão do administrador e traduções para navegação, visão geral, catálogo e licenças.
- Adiciona testes para troca de idioma, persistência entre telas, locale não suportado e bloqueio para contas sem papel de admin.
- PR #13 integrada; auditoria Composer, testes SQLite, smoke test do instalador, migrações MySQL e assinatura passaram. ZIP, SHA-256, manifesto e assinatura estão na [Release RC21](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.21). Homologação pendente.

## 0.1.3-rc.20 — 2026-12-10

- Amplia regressões do contrato EDD-like para licenças expiradas, suspensas, revogadas, incompatibilidade de produto e domínio ainda não ativado.
- PR #12 integrada; suíte SQLite, auditoria Composer, smoke test do instalador, migrações MySQL e empacotamento/assinatura passaram. ZIP, SHA-256, manifesto e assinatura estão na [Release RC20](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.20). O operador confirmou homologação da RC20.

## 0.1.3-rc.19 — 2026-12-10

- Registra a matriz observada dos endpoints EDD-like e da API v1, distinguindo comportamento implementado de compatibilidade legada ainda não verificada.
- Corrige a semântica de limite `0`: o painel agora pode emitir/editar licenças ilimitadas e a API aceita múltiplos domínios, conforme o campo `activations_left="unlimited"` já prometia.
- Inclui regressões para ativação ilimitada e alteração auditável do limite.
- O operador confirmou a homologação da RC19; a candidata não é uma versão estável.
- PR #11 integrada; auditoria Composer, testes SQLite, smoke test do instalador, migrações MySQL e empacotamento/assinatura passaram no CI. ZIP, SHA-256, manifesto e assinatura estão na [Release RC19](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.19).

## 0.1.3-rc.18 — 2026-12-10

- Adiciona edição segura e arquivamento de produtos, filtros de catálogo e página de detalhes das releases com requisitos de compatibilidade.
- Produtos arquivados preservam licenças, versões e downloads existentes; slugs e identificadores permanecem fixos.
- Exige progressão de versão por produto e canal, aceita o canal RC e registra as alterações do catálogo na auditoria.
- PR #10 integrado; auditoria Composer, testes SQLite, smoke test do instalador, migrações MySQL e montagem/assinatura do pacote passaram. O operador confirmou homologação da RC18 em 10/12/2026. ZIP, SHA-256, manifesto e assinatura estão na [Release RC18](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.18). Continua candidata, não uma versão estável.

## 0.1.3-rc.17 — 2026-12-10

- Adiciona ficha detalhada de licença, busca por titular/domínio e edição auditada de titular, validade e limite.
- Suspensão preserva ativações; liberação remove apenas o domínio escolhido; revogação é definitiva.
- Registra motivo e antes/depois das alterações na auditoria administrativa.
- PR #9 integrado ao `main`; auditoria Composer, testes SQLite, smoke test do instalador e migrações MySQL passaram. ZIP, SHA-256, manifesto e assinatura foram publicados na [Release RC17](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.17). O operador confirmou a homologação no DirectAdmin em 10/12/2026.

## 0.1.3-rc.16 — 2026-12-10

- Adiciona o worker CLI direto para processar atualizações e simulações sem depender do scheduler Laravel ou de `proc_open`.
- CI passou; ZIP DirectAdmin, checksum e manifesto assinado publicados na [Release RC16](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.16).
- Operador confirmou a instalação da RC16 no DirectAdmin: atualização #3 `success` e marcador `0.1.3-rc.16`.

## 0.1.3-rc.15 — 2026-12-10

- Adiciona simulação em segundo plano que verifica o pacote da Release sem substituir arquivos, executar migrações ou ativar modo de manutenção.
- CI passou; ZIP DirectAdmin e manifesto assinado publicados na [Release RC15](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.15).

## 0.1.3-rc.14 — 2026-12-10

- Registrar as etapas da atualização no histórico e mostrar o diagnóstico quando uma atualização ou reversão falhar.
- A migração adiciona a coluna de etapa sem apagar registros anteriores. CI passou e o pacote assinado está na [Release RC14](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.14).

## 0.1.3-rc.13 — 2026-12-10

- Adiciona pré-verificação antes da atualização: versão PHP, extensões, conexão ao banco, permissões de diretório e espaço livre; impede enfileiramento quando houver bloqueios essenciais.
- CI passou; ZIP DirectAdmin e manifesto assinado publicados na [Release RC13](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.13).

## 0.1.3-rc.12 — 2026-12-10

- Corrige o histórico do rollback: só registra `rolled_back` depois que o site sai do modo de manutenção; falhas nessa etapa ficam como `rollback_failed`.
- Ensaio de rollback no DirectAdmin/staging ainda pendente.

## Histórico consolidado das RCs anteriores

- Ordenar Releases RC do GitHub pela versão semântica, sem depender da ordem retornada pela API; adicionar regressão RC9/RC10.
- Reconciliar registros de atualização interrompida usando a trava compartilhada do worker, liberando histórico antigo apenas quando o marcador confirma que a instalação já avançou; manter bloqueio quando o destino solicitado ainda não foi instalado.
- Cobrir em CI a reconciliação de uma execução antiga e a proteção contra interferência em um worker ativo.
- Tirar download e instalação do atualizador da requisição web: o painel enfileira a atualização e o scheduler CLI processa uma execução por vez.
- Verificar a assinatura do manifesto e os dados básicos do pacote ao abrir a tela, deixando o download integral e a validação do ZIP para o worker.
- Preservar o modo de manutenção quando uma migração do banco falhar, para não expor arquivos revertidos com o banco possivelmente parcial.
- Tornar o rollback do servidor mais seguro: validar o backup antes da manutenção, manter o site em manutenção se a restauração ou a limpeza de cache falhar e só registrar a reversão depois da conclusão.
- Adicionar cobertura para rejeitar backup interno incompleto antes de alterar os arquivos atuais.

