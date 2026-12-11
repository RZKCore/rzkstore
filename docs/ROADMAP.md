# Roadmap de melhorias e novas funções do RZKStore

**Atualizado em:** 11/12/2026
**Versão candidata disponível:** `0.1.3-rc.24` ([pacote assinado publicado](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.24); CI do PR, `main` e tag verdes; homologação pendente).

O plano oficial abaixo cobre o caminho até a versão estável, incluindo loja e pagamentos. A fase comercial precisa de decisões do responsável antes da implementação; nenhuma fase pode ser declarada concluída sem seus critérios de saída.

## Plano objetivo até a versão estável — sequência oficial

Cada fase só fecha quando seu critério de saída tem evidência no CI ou em staging. A versão estável só sai depois da fase 12 e da revisão de escopo comercial da fase 10.

| Fase | Entrega verificável | Situação em 10/12/2026 | Critério para fechar |
|---|---|---|---|
| 0. Especificação e inventário dos contratos atuais | Matriz dos endpoints, ações, campos, respostas, autenticação e consumidores Dooplay/ZetaFlix/Companion | Inventário do contrato implementado registrado; comparação com servidor legado, fixtures de referência e decisões de domínio pendentes | Fixtures sanitizadas do servidor legado comparadas ao RZKStore e contratos aprovados, inclusive os limites de suporte do Companion |
| 1. Base Laravel, ambientes, CI e segurança | Aplicação Laravel, configuração por ambiente, CI e proteções essenciais | Base e CI presentes; auditoria completa de segurança pendente | CI verde, segredos fora do código, autorização/CSRF/sessões/logs revisados e sem achados críticos/altos |
| 2. Instalador web e verificador de requisitos | Instalação pelo navegador e bloqueio claro de requisitos ausentes | Implementado; smoke test de instalador e instalação DirectAdmin já confirmados | Instalação limpa reproduzível pelo pacote autossuficiente e verificação no PHP web da hospedagem |
| 3. Autenticação, autorização e painel multilíngue | Papéis e permissões corretos, fluxos de acesso e painel com idioma selecionável | Seletor persistente pt-BR/inglês e Configurações do sistema para app, atualizador GitHub e SMTP (RC24); segredos cifrados e auditoria sem valores. Recuperação SMTP e homologação das configurações pendentes | Testes de acesso por papel, fluxo de idioma em todas as telas, login/recuperação por SMTP real e idiomas suportados revisados |
| 4. Catálogo multiproduto, versões e canais | Cadastro, ciclo de vida, histórico imutável e seleção independente de canal | Implementado e homologado na RC18 em 10/12/2026 | Preservar o histórico e confirmar que não há promoção automática de canal em regressões futuras |
| 5. Licenças, entitlements, ativações e auditoria | Licenças por produto, estado/validade, limites, domínios e trilha administrativa | Gestão administrativa homologada na RC17; limite zero homologado na RC19; regressões adicionais incluídas e CI verde na RC20; homologação pendente | Testes de licença válida/inválida/expirada/suspensa/revogada e de isolamento por produto e domínio |
| 6. API compatível e testes de contrato | Preservar API EDD-like e documentar/testar API versionada | Endpoints existem; fixtures de contrato e regressão de todas as integrações pendentes | Fixtures de sucesso e erro passam; regressão em staging de cada integração declarada suportada |
| 7. Distribuição segura de ZIPs de temas/plugins | Armazenamento privado, autenticação, integridade e entrega autorizada | ZIP privado, SHA-256 e URL temporária implementados; homologação ponta a ponta pendente | ZIP adulterado é recusado; licença e domínio são revalidados; atualização WordPress instala pacote correto |
| 8. Atualizador do servidor via GitHub | Verificação de release/assinatura, backup, migração, health check e rollback | Atualizador e RCs existem; falha de worker/rollback ainda precisa ser ensaiada no DirectAdmin | Em staging, validar sucesso e falha induzida, restaurar arquivos e banco e confirmar estado/saúde final |
| 9. Atualizador WordPress e endpoints de temas/plugins | Atualização no fluxo nativo do WordPress com versão, changelog e download privado | ZetaFlix `1.4.10 → 1.4.11` validado; teste repetível do fluxo e Companion pendentes | Atualizar tema de uma versão escolhida, sem pular, e validar falha, retry e licença; Companion fica fora do suporte se indisponível |
| 10. Loja, pedidos e pagamentos | Checkout, confirmação idempotente, emissão pós-pagamento e reconciliação | Não iniciada; depende de decisão comercial sobre gateway, moeda, planos, impostos, reembolso e chargeback | Decisões registradas e webhooks repetidos/fora de ordem não duplicam pedido ou licença; se checkout for adiado, aprovar formalmente o corte de escopo antes da estabilidade |
| 11. Segurança, testes funcionais e carga | Revisão independente do fluxo de risco, regressões e carga compatível com hospedagem | CI cobre dependências, SQLite, instalador e MySQL; auditoria geral e carga pendentes | Nenhum achado crítico/alto aberto; cenários de abuso/falha e carga-alvo aprovados e documentados |
| 12. DirectAdmin, documentação e Release estável | ZIP instalável, guia, backup/rollback, suporte declarado e release reproduzível | RC24 publicada; homologação pendente; estável bloqueada | Checklist integral assinado pelo operador, restauração comprovada e release estável com ZIP, SHA-256 e manifesto assinado |

**Próximo passo imediato:** homologar a RC24 em staging: salvar as configurações online, confirmar persistência após novo login, enviar e-mail de teste, verificar que segredos não aparecem na auditoria e executar uma simulação segura do atualizador sem instalar. Depois validar recuperação de senha por SMTP real. Em paralelo, comparar contratos com fixtures sanitizadas do servidor legado, sobretudo respostas de sucesso e política de domínio (`www`/staging), e avançar na homologação ponta a ponta das fases 7–9. A fase 10 precisa de decisão explícita sobre gateway e regras comerciais; as fases 11–12 são gates finais e não podem ser substituídas por CI verde isoladamente.

## Situação e escopo atual

- RC24 (`v0.1.3-rc.24`) adiciona configuração online de nome/URL, fuso, idioma padrão, canal/repositório GitHub e SMTP; segredos ficam cifrados, a chave pública de confiança é somente leitura e o pacote assinado inclui arquivos de idioma. PR #16, CI do PR/main/tag e assinatura confirmados; homologação em staging pendente.
- RC9 foi instalada na hospedagem pelo worker CLI a partir da fila; o operador confirmou `Atualização #11: success` e validou o resultado.
- RC10 (`v0.1.3-rc.10`) publicada como pré-lançamento assinado após CI verde; inclui reconciliação protegida de atualizações interrompidas. Instalação em staging ainda pendente.
- RC11 (`v0.1.3-rc.11`) publicada após CI verde; corrige seleção de pré-release pela maior versão semântica. Operador confirmou validação no DirectAdmin em 10/12/2026.
- RC12 (`v0.1.3-rc.12`) inclui correção para só registrar rollback após saída bem-sucedida do modo de manutenção; CI passou e pacote assinado foi publicado. Ensaio no DirectAdmin ainda pendente.
- RC13 (`v0.1.3-rc.13`) adiciona pré-verificação da hospedagem e bloqueia o enfileiramento quando faltam requisitos essenciais; CI passou, pacote assinado foi publicado e o operador confirmou a validação no DirectAdmin em 10/12/2026.
- RC14 (`v0.1.3-rc.14`) acrescenta etapas detalhadas e diagnóstico de falha ao histórico; inclui migração aditiva de banco, CI passou e pacote assinado foi publicado. Operador confirmou instalação e validação no DirectAdmin em 10/12/2026.
- RC15 (`v0.1.3-rc.15`) adiciona simulação completa do pacote sem alterar arquivos nem banco; CI passou, o pacote assinado foi publicado e o operador confirmou a validação no DirectAdmin em 10/12/2026.
- RC16 (`v0.1.3-rc.16`) adiciona o worker CLI direto para processar atualização ou simulação sem `schedule:run`/`proc_open`; CI passou, pacote assinado foi publicado e o operador confirmou instalação via atualização #3 `success` com marcador `0.1.3-rc.16`. Validação do novo worker/cron permanece pendente.
- RC17 (`v0.1.3-rc.17`) acrescenta gestão detalhada de licenças, liberação de domínio individual e auditoria; PR #9, CI, pacote assinado e homologação no DirectAdmin foram confirmados em 10/12/2026.
- RC18 (`v0.1.3-rc.18`) acrescenta gestão do ciclo de vida do catálogo, filtro por canal RC e metadados de compatibilidade; PR #10 integrado; CI, pacote DirectAdmin, SHA-256, manifesto e assinatura Ed25519 publicados na [Release RC18](https://github.com/RZKCore/rzkstore/releases/tag/v0.1.3-rc.18). O operador confirmou a homologação no DirectAdmin em 10/12/2026.
- RC19 (`v0.1.3-rc.19`) documenta os contratos observados e corrige ativações ilimitadas (`activation_limit=0`); CI e pacote assinado passaram e a homologação no DirectAdmin está pendente.
- O cron do DirectAdmin executa `schedule:run`, mas o log mostrou que `proc_open` está desativado e os workers não são iniciados. A instalação observada agora usa fallback `0.1.0-dev`, sem marcador, e tem histórico de atualizações vazio; reconciliar o ambiente antes de instalar uma RC.
- A atualização WordPress do ZetaFlix `1.4.10 → 1.4.11` foi validada pelo operador.
- O RZK Dooplay Companion não está disponível para este ciclo de homologação. Sua compatibilidade permanece não validada e não deve ser anunciada como suportada.
- O Key Server legado continua ativo. A migração de licenças só começa depois de uma decisão e um plano de migração com reconciliação e reversão.
- O produto inicial é o servidor de licenças e atualizações. Checkout/pagamentos não entram na declaração de estabilidade até que sejam implementados e homologados.

## Escopo funcional relacionado às fases e backlog posterior

As entregas preservam licenças, ativações e releases existentes. Gestão de licenças foi homologada na RC17; gestão do catálogo foi homologada na RC18 em 10/12/2026. Este backlog não altera a sequência oficial das fases acima.

### 1. Gestão completa de licença — concluída e homologada na RC17

**Fluxo no painel:** abrir uma licença → ver produto, cliente, validade, limite e domínios ativos → suspender/reativar ou revogar com motivo → liberar um domínio específico, também com motivo.

- Criar tela individual da licença com eventos e alterações em ordem cronológica.
- Permitir editar nome/e-mail do titular, validade e limite de ativações; registrar valor anterior, novo valor, administrador e motivo na auditoria.
- Trocar a ação atual de status por ações explícitas. Suspender preserva ativações; revogar bloqueia validações; liberar domínio remove somente a ativação escolhida.
- Mostrar apenas prefixo da chave. A chave completa não pode ser recuperada porque o sistema armazena somente o hash.
- Adicionar busca por prefixo, cliente/e-mail, produto, domínio e estado.

**Aceite:** um administrador consegue resolver uma troca de domínio sem apagar as outras ativações; cada mudança aparece no histórico; uma licença suspensa ou revogada é recusada pela API; titular e limites continuam consistentes.

### 2. Gestão do catálogo e ciclo de vida das versões — implementada e homologada na RC18

**Fluxo no painel:** abrir produto → editar metadados permitidos → consultar releases → arquivar/reativar produto. Publicar versão continua sendo uma ação separada e cada release publicada permanece imutável.

- Adicionar edição de nome, descrição e status do produto, preservando `slug` e identificador legado depois que houver licença ou release associado.
- Adicionar página de produto com releases, canal, data, tamanho, checksum, assinatura, compatibilidade e notas completas.
- Permitir arquivar e reativar produto; bloquear exclusão quando existirem licenças ou releases.
- Validar sequência semântica por produto e canal; impedir promoção automática entre `rc`, `beta` e `stable`.
- Adicionar busca e filtros por tipo, status e canal.

**Aceite:** arquivar não invalida licenças nem remove versões; uma versão publicada não pode ser sobrescrita; o endpoint de atualização entrega somente o produto e canal solicitados.

### 3. Portal do cliente

**Fluxo do cliente:** entrar → consultar licenças e validade → ver domínios usados → pedir liberação/troca de domínio → consultar downloads e changelog autorizados.

- Associar conta e licença por e-mail verificado, com aprovação administrativa para vínculos ambíguos.
- Mostrar status, produto, validade, limite e domínios; nunca exibir chave completa já emitida.
- Criar solicitação de troca de domínio com motivo e estado (aberta, aprovada, recusada), sem alteração automática até aprovação.
- Exibir apenas downloads de produtos/releases para os quais o cliente tenha licença válida.
- Aplicar autorização por titular, proteção contra enumeração e registro de auditoria.

**Aceite:** um cliente nunca vê licença de outra pessoa; solicitação não muda ativações até ser aprovada; downloads e decisões ficam auditáveis.

### 4. Saúde operacional e alertas

**Fluxo no painel:** ver se o worker rodou recentemente → identificar execuções paradas/falhas → abrir diagnóstico e ação recomendada.

- Registrar batimento do worker e mostrar última execução, duração e resultado.
- Alertar no painel para cron sem atividade, atualização falha ou fila parada; oferecer instrução de recuperação baseada no estado, sem botão de repetição cega.
- Adicionar filtros no histórico por versão, status e período e permitir exportar relatório operacional sem segredos.

**Aceite:** ausência de batimento fica visível após o intervalo configurado; alertas não expõem tokens, chaves ou dados pessoais; repetir uma execução exige que não exista worker/trava ativos.

### 5. Pedidos e pagamentos — corresponde à fase 10 do plano oficial

Antes de implementar checkout, decidir gateway, moeda, planos, impostos, reembolso e chargeback. Depois: catálogo público → pedido → confirmação assinada/idempotente do gateway → emissão automática da licença → recibo e reconciliação. Não iniciar esta etapa até a decisão comercial.

**Aceite:** webhook repetido não duplica pedido nem licença; cancelamento/reembolso atualiza o estado conforme política e mantém trilha financeira.

### Backlog complementar após os gates principais

1. Gestão completa de licença — maior ganho imediato para atendimento e suporte ao ZetaFlix.
2. Gestão de catálogo e ciclo de vida das versões.
3. Portal do cliente e solicitações de troca de domínio.
4. Saúde operacional e alertas, após validar o worker/cron na hospedagem.
5. Pedidos e pagamentos, depois de definir regras comerciais.

Cada entrega deve ter fluxo demonstrável no painel, critérios de aceite acima e publicação independente. Este backlog é complementar; a estabilidade continua bloqueada pelos critérios da sequência oficial e pelo gate final da fase 12.

## Detalhe de operação — fechar a homologação do atualizador

**Prioridade:** bloqueia a versão estável.

1. RC16 instalada e registrada como atualização #3 `success`; validar o worker direto CLI e cron sem depender de `proc_open`.
2. Fazer um ensaio controlado de falha e recuperação do atualizador em staging, com backup de arquivos e banco restaurável. Registrar o resultado separadamente para cada backup.
3. Fechar a revisão de configuração DirectAdmin: PHP/extensões, raiz `public/`, permissões privadas, HTTPS e limites de execução/upload. PHP CLI 8.3.36 e cron já foram confirmados.
4. Validar recuperação de senha com SMTP real e definir a política de domínio/licença (www, subdomínio, staging e troca de domínio).
5. Revisar segurança da aplicação além do Composer: autorização, validação, sessão/CSRF, armazenamento de pacotes, downloads, logs e segredos.
6. Fixar a matriz de suporte da primeira versão: servidor RZKStore e ZetaFlix validados; Companion permanece explicitamente fora do suporte até homologação própria.
7. Atualizar o checklist, criar uma última RC se houver correções, e só então publicar a tag estável assinada com ZIP, SHA-256, notas e instruções de atualização/reversão.

**Aceite:** todos os gates aplicáveis da [checklist RC](RC-CHECKLIST.md) registrados como concluídos; nenhuma falha crítica/alta aberta; atualização e restauração comprovadas em staging; versão e pacote estáveis reproduzíveis pelo GitHub Actions.

**Correção de rollback incluída na RC12:** o comando valida o backup antes de colocar o site em manutenção, mantém o site protegido se a restauração ou limpeza de cache falhar e só marca a execução como revertida depois de sair da manutenção. CI cobre sucesso e falha ao sair da manutenção; o ensaio no DirectAdmin ainda está pendente.

**Correção para timeout HTTP (homologada em RC9):** o painel enfileira a atualização e o agendador CLI executa download, verificação e instalação fora da requisição web. O operador confirmou RC8 → RC9 como `success`; o cron do DirectAdmin executa a cada minuto.

**Recuperação de execução interrompida, implementada na RC10:** registros antigos em `running` são reconciliados somente quando a trava exclusiva confirma que nenhum worker está ativo. A rotina libera registros cujo destino já foi superado pelo marcador instalado e mantém o bloqueio se o destino mais novo puder indicar arquivos parciais que exigem rollback manual. CI cobre recuperação e proteção contra worker ativo; o ensaio específico no DirectAdmin continua pendente. Implementação na [PR #2](https://github.com/RZKCore/rzkstore/pull/2).

**Seleção de pré-release, validada em RC11:** o cliente escolhe a maior versão semântica entre as Releases RC compatíveis, sem depender da ordem retornada pelo GitHub. Regressão RC9/RC10 passou no CI e o operador confirmou a validação da RC11 no DirectAdmin. Implementação na [PR #3](https://github.com/RZKCore/rzkstore/pull/3).

**Correção de estado do rollback na RC12:** o histórico só marca a reversão como concluída depois de o site sair do modo de manutenção. Falha nessa etapa fica registrada como `rollback_failed`, com o site protegido. Implementação na [PR #4](https://github.com/RZKCore/rzkstore/pull/4).

## Detalhe da fase 8 — operação segura e previsível do servidor

**Prioridade:** primeira linha de melhorias após o lançamento estável.

- **Incluído na RC13:** pré-verificação de PHP, extensões necessárias, conexão ao banco, pastas graváveis e espaço em disco; bloqueios essenciais impedem enfileirar a atualização. O backup continua sendo uma confirmação manual.
- **Incluído na RC14:** registrar e exibir a etapa da atualização (download, verificação, backup, aplicação, migrações e health check) e o diagnóstico de falhas no histórico.
- **Incluído e validado na RC15:** simular a atualização em segundo plano, verificando pacote, assinatura, checksum, arquivos essenciais, destinos seguros e espaço, sem aplicar arquivos, executar migrações nem ativar manutenção. O operador confirmou duas simulações aprovadas no DirectAdmin.
- **Incluído na RC16:** worker CLI direto processa uma atualização pendente ou, se não houver, uma simulação. Evita o `proc_open` exigido por `schedule:run`; validar cron e instalação no DirectAdmin.
- **Evolução da pré-verificação:** acrescentar detecção de agendador, requisitos específicos por pacote e validação operacional de backup/restore quando a hospedagem permitir.
- **Atualização com etapas claras:** estados `queued`, `downloading`, `verified`, `backing_up`, `applying`, `migrating`, `health_check`, `success` e `failed`; mostrar horário, versão e ação necessária.
- **Recuperação de execução interrompida:** detectar atualização antiga presa, oferecer diagnóstico e impedir uma segunda execução concorrente.
- **Simulação sem escrita:** entregue e validada na RC15; cobre Release, assinatura, checksum, arquivos e espaço, sem colocar o site em manutenção.
- **Health check pós-atualização:** conferir rota de saúde, banco e versão antes de finalizar; manter instruções explícitas quando uma migração exigir restaurar o banco.
- **Backups visíveis:** mostrar identificador, data, destino e validade do backup de arquivos; exigir confirmação separada do backup do banco.
- **Observabilidade:** logs filtráveis por período, ação, produto, resultado e identificador de execução; ocultar tokens, senhas, chaves e dados pessoais desnecessários.

**Aceite:** uma falha simulada em staging deixa o histórico compreensível, impede atualização concorrente e permite restaurar arquivos e banco seguindo o procedimento documentado.

## Detalhe das fases 4, 7 e 9 — catálogo e distribuição multiproduto

**Prioridade:** após a operação básica estável.

- Melhorar cadastro de temas, plugins e scripts, com edição, arquivamento e identificador imutável.
- Manter releases independentes por produto e por canal (`stable`, `rc`, `beta`, `alpha`), com histórico que não apaga versões anteriores.
- Exibir changelog, compatibilidade WordPress/PHP, tamanho, checksum, assinatura, data e origem do pacote.
- Permitir selecionar uma versão específica para publicação, impedir duplicatas e validar que a nova versão é maior que a anterior no mesmo canal.
- Adicionar rascunho, pré-visualização e publicação; não promover automaticamente uma RC para stable.
- Adicionar busca, filtros e paginação para produtos e versões.

**Aceite:** tema/plugin consome somente a versão do seu produto e canal; histórico preserva todas as releases; pacote entregue corresponde à versão selecionada e tem assinatura/checksum verificados.

## Detalhe das fases 5 e 6 — licenças, atendimento e API

**Prioridade:** primeira evolução funcional após a estabilização do núcleo; pode preceder a gestão avançada do catálogo.

- **Incluída na RC17 e homologada no DirectAdmin:** ficha de licença com busca, edição auditada, preservação das ativações ao suspender/revogar e liberação de domínio individual. A revogação é definitiva; uma nova licença deve ser emitida para restaurar acesso.

- Página de detalhes da licença com produto, titular, situação, validade, limite e sites ativados.
- Ações auditadas para suspender, reativar, revogar, renovar e transferir uma licença.
- Liberação controlada de ativação por domínio, com motivo e trilha de auditoria.
- Política de período de tolerância para falha temporária de conexão, sem transformar indisponibilidade em licença inválida permanente.
- Busca e filtros por cliente, licença, produto, domínio, expiração e estado.
- Exportação CSV com campos mínimos e registro de quem exportou.
- Portal do cliente para consultar licenças e sites, somente após autenticação e autorização por titular.

**Aceite:** toda mudança de licença é autorizada, auditada e testada para não afetar outra licença/produto; suporte consegue explicar por que uma validação foi aceita ou negada.

## Detalhe da fase 10 — loja e pedidos

**Prioridade:** fase comercial separada; depende de decisão do responsável pelo negócio.

1. Definir gateway, moeda, pagamento único/recorrente, impostos, reembolso e tratamento de chargeback.
2. Criar catálogo público, páginas de produto, preços, planos e termos.
3. Implementar carrinho/checkout com webhooks idempotentes e validação da assinatura do gateway.
4. Emitir pedido e conceder licença apenas após confirmação segura do pagamento.
5. Implementar cancelamento, reembolso, comprovantes/e-mails e trilha financeira.

**Aceite:** eventos repetidos ou fora de ordem do gateway não criam cobranças/licenças duplicadas; pagamentos, cancelamentos e reembolsos ficam reconciliáveis.

## Backlog adicional — integrações e escala

**Prioridade:** conforme produtos e demanda confirmados.

- Documentar API com exemplos de validação, ativação, consulta de versão e download autenticado.
- Criar ambiente de testes e chaves/licenças de sandbox para integradores.
- Homologar Companion quando o pacote estiver disponível; manter explícito o suporte por produto/versão.
- Adicionar notificações administrativas para falhas de atualização, licenças próximas do vencimento e erros de entrega de e-mail.
- Criar métricas agregadas de versões instaladas, downloads e ativações, com retenção e privacidade configuráveis.
- Planejar importação do Key Server legado com relatório de diferenças, execução de ensaio, reconciliação e opção de interromper antes da gravação definitiva.

**Aceite:** cada integração tem contrato e versão documentados, sandbox funcional, limites de uso e procedimento para revogação de credenciais.

## Ordem sugerida do backlog complementar

Esta lista é posterior ou paralela ao plano oficial acima e não redefine os gates para a versão estável.

| Ordem | Entrega | Bloqueia a versão estável? |
| --- | --- | --- |
| 1 | Concluir checklist RC9 e recuperação/rollback em staging | Sim |
| 2 | Publicar versão estável do núcleo de licenças/atualizações | Sim |
| 3 | Melhorar pré-verificação, estados e recuperação do atualizador | Recomendado antes de escalar |
| 4 | Evoluir catálogo multiproduto e gestão de releases | Não |
| 5 | Portal e administração ampliada de licenças | Não |
| 6 | Loja, checkout e pagamentos | Escopo comercial separado |
| 7 | Companion, novas integrações e importação do legado | Por integração |

## Regras para manter o plano confiável

- Fazer cada entrega em branch/PR, manter CI verde e atualizar `CHANGELOG`/documentação junto com o código.
- Releases assinadas e imutáveis; qualquer correção após uma RC gera uma nova tag RC.
- Não alterar licença, banco ou instalação de produção para “testar” um fluxo destrutivo.
- Não marcar uma validação como concluída sem evidência do ambiente, versão, resultado e data.
- Não promover automaticamente pré-lançamentos, não pular a versão selecionada e preservar a sequência independente de cada produto.
