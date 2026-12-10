# Gate de homologação e versão estável

## Estado atual — 10/12/2026

- Última candidata: `v0.1.3-rc.6`, publicada como pré-lançamento assinado em `RZKCore/rzkstore`.
- CI da RC6 passou: `composer audit --locked`, testes SQLite, smoke test do instalador, migrações MySQL e montagem/assinatura do ZIP DirectAdmin.
- O operador confirmou instalação web bem-sucedida, atualização até a RC5 e, em 10/12/2026, atualização para RC6. Após a limpeza de cache e recuperação do modo de manutenção, o painel voltou a funcionar normalmente.
- O serviço Key Server legado permanece ativo. Nenhuma migração de licenças em produção foi feita.

## Validado

- [x] Instalação web em DirectAdmin concluída com sucesso, conforme confirmação do operador.
- [x] Atualização do servidor RC4 → RC5 concluída, conforme confirmação do operador.
- [x] Atualização do servidor para RC6 concluída; o operador confirmou que o painel voltou a funcionar normalmente.
- [ ] Uma melhoria posterior à RC6 protege o rollback com pré-validação do backup e modo de manutenção; publicar em uma nova RC e homologar antes de considerar esse fluxo pronto.
- [x] Pacote de atualização inclui SHA-256, manifesto Ed25519 assinado, `vendor/` e Release GitHub de pré-lançamento.
- [x] CI verifica dependências Composer, SQLite, instalador limpo e migrações MySQL.
- [x] API EDD-like preserva licença, produto, ativação de domínio e entrega de ZIP assinado por URL temporária.
- [x] A API escolhe a próxima release de tema após `current_version`; regressão CI cobre `1.4.9 → 1.4.10 → 1.4.11` sem pular versões.
- [x] O tema ZetaFlix envia `current_version`; uma atualização WordPress anterior foi confirmada pelo operador.
- [x] O operador informou que o ensaio de backup/restauração foi validado.

## Bloqueadores restantes para fechar a homologação

- [ ] Confirmar no painel da hospedagem que o histórico da atualização RC6 terminou sem execuções antigas em `running`.
- [x] O operador confirmou a atualização WordPress do ZetaFlix `1.4.10 → 1.4.11` sem erro. Confirmar no registro de homologação qual ambiente foi usado e que o pacote corresponde à versão selecionada.
- [ ] RZK Dooplay Companion não está disponível nesta instalação e fica fora da homologação atual. Não declarar compatibilidade com Companion até validar atualização WordPress e revogação de licença em um ambiente que o tenha instalado.
- [ ] Em uma nova RC, homologar rollback em staging: pré-validação, modo de manutenção, restauração dos arquivos, limpeza de cache, histórico final e restauração do banco quando migrações tiverem iniciado.
- [ ] Confirmar configuração de produção no DirectAdmin: PHP 8.3+, extensões, raiz pública `public/`, permissões de `storage/`, limites de upload/tempo e HTTPS.
- [ ] Validar recuperação de senha com SMTP real; a auditoria Composer não valida entrega de e-mail.
- [ ] Aprovar e documentar normalização de domínio, `www`, subdomínios, staging e limites de ativações.
- [ ] Concluir a revisão de segurança da aplicação e confirmar ausência de achados críticos/altos. `composer audit` cobre apenas dependências Composer.

## Gate para Release estável

Não publicar a RC como estável enquanto algum bloqueador acima estiver pendente. A aprovação exige homologação WordPress dos produtos disponíveis, declaração explícita das integrações suportadas (Companion permanece não validado), instalação RC6, fluxo de falha/recuperação observado na hospedagem e aceite explícito do operador. A loja pública com pedidos e pagamentos é uma fase separada: gateway, moeda, reembolso, regras fiscais e fluxo de compra ainda precisam de decisão e implementação antes de declarar completo o escopo de e-commerce.

Qualquer correção depois da RC6 exige uma nova tag RC, pacote assinado e nova rodada de homologação. A Release estável deve incluir ZIP instalável, SHA-256, manifesto assinado, notas, requisitos e guia de atualização/rollback.
