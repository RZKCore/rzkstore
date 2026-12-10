# Gate de homologação e versão estável

## Estado atual — 10/12/2026

- Última candidata: `v0.1.3-rc.16`, publicada como pré-lançamento assinado após CI verde e instalada no DirectAdmin. O operador confirmou atualização #3 `success` e marcador `0.1.3-rc.16`; teste do worker direto e cron ainda pendente. RC15 teve duas simulações aprovadas; RC14, RC13 e RC11 também foram validadas; RC12 aguarda ensaio de rollback.
- CI da RC11 passou: auditoria Composer com exceções estreitas e documentadas, testes SQLite, smoke test do instalador, migrações MySQL e montagem/assinatura do ZIP DirectAdmin.
- O operador confirmou instalação manual da RC8 e atualização enfileirada RC8 → RC9 concluída com `Atualização #11: success`; a validação de hospedagem foi confirmada.
- O DirectAdmin executa `schedule:run`, mas a hospedagem desativou `proc_open`; a RC16 adiciona `rzkstore:update:worker` para evitar essa dependência. PHP CLI 8.3.36 confirmado.
- A instalação atualmente observada reporta `0.1.0-dev`, não tem marcador de versão e contém um usuário, mas nenhum produto, licença ou histórico. Tratar como instalação limpa/staging até reconciliar com o banco e backup anteriores.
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

## Gate para Release estável

Não publicar a RC como estável enquanto algum bloqueador acima estiver pendente. A aprovação exige homologação WordPress dos produtos disponíveis, declaração explícita das integrações suportadas (Companion permanece não validado), instalação RC12 ou posterior, fluxo de falha/recuperação observado na hospedagem e aceite explícito do operador. A loja pública com pedidos e pagamentos é uma fase separada: gateway, moeda, reembolso, regras fiscais e fluxo de compra ainda precisam de decisão e implementação antes de declarar completo o escopo de e-commerce.

Qualquer correção depois da RC6 exige uma nova tag RC, pacote assinado e nova rodada de homologação. A Release estável deve incluir ZIP instalável, SHA-256, manifesto assinado, notas, requisitos e guia de atualização/rollback.
