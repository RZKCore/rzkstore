# Gate de homologação e versão estável

## Estado atual — 11/12/2026

- Última candidata: [`v0.1.3-rc.24`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.24), publicada após CI e assinatura Ed25519. PR #16, CI do `main` e workflow da tag passaram; homologação das configurações online pendente.
- RC24 oferece configuração no painel para app, atualizador GitHub e SMTP. Token GitHub e senha SMTP ficam cifrados no banco; chave pública de confiança é somente leitura. Chaves APP_KEY/banco/assinatura privada e caminhos continuam protegidos no servidor.
- A RC23 completa as traduções pt-BR/inglês dos formulários/detalhes de produto e licença e inclui testes automatizados para essas telas.
- Candidata anterior: [`v0.1.3-rc.22`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.22), publicada após CI e assinatura Ed25519. Homologação pendente.
- Candidata anterior: [`v0.1.3-rc.21`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.21), publicada após CI e assinatura Ed25519. O operador confirmou sua homologação em 11/12/2026.
- Candidata anterior: [`v0.1.3-rc.20`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.20), publicada após CI e assinatura Ed25519. O operador confirmou sua homologação em 11/12/2026.

- Última candidata: [`v0.1.3-rc.19`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.19), publicada como pré-lançamento assinado após CI verde. O operador confirmou sua homologação em 10/12/2026.

- Última candidata: [`v0.1.3-rc.18`](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.18), publicada como pré-lançamento assinado após CI verde. O operador confirmou a homologação do catálogo RC18 no DirectAdmin em 10/12/2026. RC17 também foi homologada.
- CI da RC18 passou: auditoria Composer, testes SQLite, smoke test do instalador, migrações MySQL, montagem do ZIP autossuficiente e assinatura Ed25519.
- O operador confirmou instalação manual da RC8 e atualização enfileirada RC8 → RC9 concluída com `Atualização #11: success`; a validação de hospedagem foi confirmada.
- O DirectAdmin executa `schedule:run`, mas a hospedagem desativou `proc_open`; a RC16 adiciona `rzkstore:update:worker` para evitar essa dependência. PHP CLI 8.3.36 confirmado.
- O estado mais recente inspecionado no DirectAdmin reporta fallback `0.1.0-dev`, sem marcador de versão, com um usuário e sem produtos, licenças ou histórico. Reconciliar domínio, banco, arquivos e backup para identificar a instalação antes de atualizar; não presumir que esse estado contém os dados do ambiente RC16 anterior.
- O serviço Key Server legado permanece ativo. Nenhuma migração de licenças em produção foi feita.

## Validado

- [x] Instalação web em DirectAdmin concluída com sucesso, conforme confirmação do operador.
- [x] Atualização enfileirada do servidor RC8 → RC9 concluída pelo worker CLI; operador confirmou `success`.
- [ ] Em RC11, homologar recuperação de registro `running` antigo e confirmar que uma trava ativa impede reconciliação.
- [x] Confirmar a seleção da versão RC mais alta e validar a RC11 no DirectAdmin, conforme confirmação do operador.
- [x] Validar a pré-verificação de hospedagem da RC13 no DirectAdmin, conforme confirmação do operador.
- [x] Instalar e validar a RC14 no DirectAdmin, conforme confirmação do operador em 10/12/2026.
- [x] Homologar duas simulações sem escrita do pacote RC15 no DirectAdmin, conforme histórico enviado pelo operador em 10/12/2026; a instalação base identificou-se como `0.1.0-dev`.
- [x] Instalar a RC16 via worker CLI anterior no DirectAdmin; operador confirmou atualização #3 `success` e marcador `0.1.3-rc.16`.
- [ ] Executar `rzkstore:update:worker` manualmente e validar o cron direto no DirectAdmin; `schedule:run` não consegue iniciar seus processos porque `proc_open` está desativado.
- [ ] RC12: homologar reversão em staging, verificando backup validado, manutenção, restauração de arquivos, limpeza de cache, saída de manutenção e estado final `rolled_back`; restaurar também o banco quando a atualização tiver iniciado migrações.
- [x] Pacote de atualização inclui SHA-256, manifesto Ed25519 assinado, `vendor/` e Release GitHub de pré-lançamento.
- [x] CI verifica dependências Composer, SQLite, instalador limpo e migrações MySQL.
- [x] CI cobre reconciliação de atualização interrompida quando a trava está livre e garante que um worker ativo não seja alterado; pacote RC11 validado no DirectAdmin pelo operador. Implementação na [PR #2](https://github.com/RZKCore/rzkstore/pull/2).
- [x] API EDD-like preserva licença, produto, ativação de domínio e entrega de ZIP assinado por URL temporária.
- [x] A API escolhe a próxima release de tema após `current_version`; regressão CI cobre `1.4.9 → 1.4.10 → 1.4.11` sem pular versões.
- [x] O tema ZetaFlix envia `current_version`; uma atualização WordPress anterior foi confirmada pelo operador.
- [x] O operador informou que o ensaio de backup/restauração foi validado.
- [x] RC18 integrada pela PR #10; CI e empacotamento assinado passaram.
- [x] O operador confirmou a homologação da RC18 no DirectAdmin em 10/12/2026; a edição/arquivamento do catálogo está validada.
- [x] O operador confirmou a homologação da RC19 em 10/12/2026, incluindo emissão/edição de licença ilimitada (`activation_limit=0`) e ativação em mais de um domínio de teste.
- [x] O operador confirmou a homologação da RC20 em 11/12/2026. A RC adiciona regressões de licença expirada, suspensa, revogada, produto incompatível e domínio não ativado.
- [ ] Homologar a RC21: trocar idioma para inglês, navegar entre visão geral, catálogo e licenças, confirmar persistência da escolha e voltar para português.
- [ ] Homologar a RC22: alternar idioma e confirmar as telas de auditoria e atualizações.
- [ ] Homologar a RC23 em staging: alternar pt-BR/inglês e confirmar cadastro/edição de produto, publicação de versão, ficha da licença, datas e persistência do idioma.
- [ ] Homologar RC24 em staging: salvar configurações online, sair/entrar e confirmar persistência; enviar e-mail de teste; conferir auditoria sem valores secretos; executar simulação de atualização e confirmar que não alterou arquivos nem ativou manutenção.

## Bloqueadores restantes para fechar a homologação

- [x] Confirmar no histórico da hospedagem atualização RC8 → RC9 com status `success`.
- [x] O operador confirmou a atualização WordPress do ZetaFlix `1.4.10 → 1.4.11` sem erro. Confirmar no registro de homologação qual ambiente foi usado e que o pacote corresponde à versão selecionada.
- [ ] RZK Dooplay Companion não está disponível nesta instalação e fica fora da homologação atual. Não declarar compatibilidade com Companion até validar atualização WordPress e revogação de licença em um ambiente que o tenha instalado.
- [ ] Homologar rollback da RC12 em staging: pré-validação, modo de manutenção, restauração dos arquivos, limpeza de cache, saída da manutenção, histórico final e restauração do banco quando migrações tiverem iniciado. Correção de estado `rollback_failed` está incluída na RC12.
- [ ] Homologar em staging a recuperação automática de registros `running`: confirmar que uma execução concluída é reconciliada e que uma execução ativa ou com possível aplicação parcial continua protegida.
- [ ] Confirmar configuração completa no DirectAdmin: extensões PHP, raiz pública `public/`, permissões de `storage/`, limites de upload/tempo e HTTPS. PHP CLI 8.3.36 e cron estão confirmados.
- [ ] Validar recuperação de senha com SMTP real; a auditoria Composer não valida entrega de e-mail.
- [ ] Aprovar e documentar normalização de domínio, `www`, subdomínios, staging e limites de ativações.
- [ ] Concluir a revisão de segurança da aplicação e confirmar ausência de achados críticos/altos. `composer audit` cobre apenas dependências Composer.
- [ ] Completar as fases 0–12 do [plano objetivo](ROADMAP.md), incluindo decisão registrada de gateway/escopo na fase 10 e aceite final do operador na fase 12.

## Gate para Release estável

Não publicar a RC como estável enquanto qualquer fase ou gate aplicável estiver pendente. A aprovação exige homologação WordPress dos produtos disponíveis, declaração explícita das integrações suportadas (Companion permanece não validado), instalação RC18 ou posterior, fluxo de falha/recuperação observado na hospedagem e aceite explícito do operador. A fase comercial exige decisão registrada sobre gateway, moeda, reembolso, regras fiscais e fluxo de compra; se for adiada, aprovar formalmente o corte de escopo antes da estabilidade.

Qualquer correção depois da RC6 exige uma nova tag RC, pacote assinado e nova rodada de homologação. A Release estável deve incluir ZIP instalável, SHA-256, manifesto assinado, notas, requisitos e guia de atualização/rollback.
