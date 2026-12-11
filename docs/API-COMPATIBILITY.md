# Contrato de compatibilidade — versão 1

Este documento define o alvo de compatibilidade a verificar contra o Key Server legado antes de implementar endpoints. Payloads e códigos são tratados como contrato; alterações incompatíveis exigem nova versão de API.

## Integrações em escopo

- Tema Dooplay e plugin RZK Dooplay Companion.
- Tema ZetaFlix e integrações licenciadas existentes.
- Outros produtos WordPress adicionados pelo catálogo.

## Ações EDD-like observadas no servidor legado

`activate_license`, `check_license`, `deactivate_license`, `get_version`, `download_package`, `get_companion_version`, `download_companion_package`.

Campos candidatos observados: `license`, `url`, `product`, `current_version`, `channel`, `edd_action`. O dispatcher compatível está disponível em `/` e `/license-api` por GET/POST. O campo opcional `channel` aceita `stable`, `rc`, `beta` ou `alpha`; a omissão mantém `stable` para clientes antigos. Ambos são endpoints públicos sem sessão de navegador e limitados por taxa; por isso não exigem token CSRF. Os formulários administrativos continuam protegidos por CSRF.

## API versionada de releases

- `GET /api/v1/products/{productSlug}/latest?license=…&site=https://…&channel=stable`
- `GET /api/v1/products/{productSlug}/releases/{release}/download?license=…&site=https://…`

Estes endpoints exigem licença ativa, pertencente ao produto solicitado, dentro da validade e ativada no host informado. Respostas são `no-store, private`; o download valida SHA-256 antes de servir o arquivo. A API versionada atende integrações novas; o endpoint EDD-like permanece disponível para compatibilidade.

O endpoint de licenças inicial aceita `edd_action` além de `action`, mantém o default `dooplay`, aceita GET/POST e inclui os campos EDD-like `expires`, `site_count` e `license_limit`; `check_license` acrescenta `activations_left` e dados básicos do cliente/pagamento. `get_version` e `download_package` já usam releases privadas do catálogo, com licença ativa, host ativado e SHA-256. `get_companion_version` e `download_companion_package` consultam a Release GitHub do Companion e conferem licença/host e SHA-256 (`digest` do asset); o token privado é lido somente do ambiente do servidor.

## Inventário observado no RZKStore

Esta tabela descreve o comportamento atual dos controladores e da suíte de regressão. Ela ainda precisa ser comparada com respostas reais sanitizadas do Key Server legado; não tratar comportamento observado no novo servidor como prova de equivalência legada.

| Ação/rota | Entrada e autorização | Resposta de sucesso | Falhas relevantes | Evidência atual |
|---|---|---|---|---|
| `activate_license` | GET/POST em `/` ou `/license-api`; `edd_action` ou `action`, chave, URL; produto opcional (default `dooplay`) | HTTP 200, `license=valid`, `site_count`, `license_limit`; repetição no mesmo domínio é idempotente | Chave inválida retorna HTTP 200 com `license=invalid`; URL inválida 400; limite atingido HTTP 200 com `error=no_activations_left` | `ExampleTest::test_license_api_activates_idempotently_enforces_limit_and_deactivates`; ilimitado coberto em `LicenseEntitlementContractTest` |
| `check_license` | Mesmo dispatcher; domínio deve estar ativado para retornar licença válida | HTTP 200, `license`, `expires` (`lifetime` se vitalícia), contagem/limite; inclui `activations_left`, nome/e-mail padrão e `payment_id` | Chave/estado inválido: HTTP 200 e `error`; domínio não ativado: `license=invalid`, `error=site_not_activated` | `ExampleTest` e `LicenseEntitlementContractTest` |
| `deactivate_license` | Mesmo dispatcher; chave e domínio | HTTP 200, `license=deactivated` e contagem após remoção; operação idempotente quando domínio já não existe | Chave inválida segue resposta legada HTTP 200; URL inválida 400 | `ExampleTest::test_license_api_activates_idempotently_enforces_limit_and_deactivates` |
| `get_version` | Mesmo dispatcher; licença válida, domínio ativado, `current_version` opcional; canal opcional, default `stable` | JSON EDD-like com próxima versão semântica do canal solicitado, URL temporária assinada, `sha256`, `changelog`, `sections`; URL não contém a chave | Domínio não ativado 403; sem versão posterior no canal 404 `release_not_found`; arquivo ausente 404 ou hash divergente 410 no download assinado | Regressão de API EDD-like pendente nesta alteração |
| `download_package` | Dispatcher EDD-like; versão selecionada no mesmo canal e regra de `current_version`, requer domínio ativado | ZIP privado, `Cache-Control: no-store, private`, SHA-256 conferido | Domínio/licença inválidos 403; release/canal inexistente 404; integridade inválida 410 | Regressão de API EDD-like pendente nesta alteração |
| `get_companion_version` / `download_companion_package` | Dispatcher EDD-like; Companion restrito ao produto `dooplay`, licença e domínio ativados; versão/ZIP consultados no GitHub | Metadados compatíveis com WordPress ou ZIP com digest SHA-256 verificado | Licença/domínio inválidos 403; GitHub/asset/digest indisponível 503; hash do ZIP incorreto 502 | `ExampleTest::test_companion_legacy_actions_return_metadata_and_verified_zip`; Companion ainda não homologado em instalação real |
| API v1 `latest` | `GET /api/v1/products/{slug}/latest`; chave, `site`, canal opcional (default `stable`) e versão atual opcional | HTTP 200 com produto, versão posterior, canal, URL de download, checksum, tamanho, notas e requisitos | Licença inválida 403; domínio sem ativação 403; sem release posterior 404 | `ExampleTest::test_release_api_requires_matching_active_domain_and_hash_valid_package`; `AdminProductCatalogTest` |
| API v1 `download` | `GET /api/v1/products/{slug}/releases/{id}/download`; release precisa pertencer ao produto e estar publicada | ZIP privado com SHA-256 conferido e `no-store, private` | Licença/domínio inválidos 403; arquivo ausente 404; checksum divergente 410 | `ExampleTest::test_release_api_requires_matching_active_domain_and_hash_valid_package` |

### Decisões e divergências encontradas

- **Ilimitado:** `check_license` já anunciava `activation_limit=0` como `activations_left="unlimited"`, mas a ativação inicialmente tratava zero como limite cheio e o painel recusava zero. Corrigido nesta etapa de inventário/entitlements: zero agora significa ilimitado no painel e na API; regressão em `LicenseEntitlementContractTest`.
- **Domínio:** atualmente o servidor reduz a URL ao host em minúsculas e remove ponto final. `www`, subdomínios e domínios raiz permanecem diferentes; primeiro rótulo `staging`, `stage`, `dev` ou `test` é classificado como staging. Não há evidência legada suficiente para aprovar essa política.
- **Esquema de URL:** a API v1 restringe a HTTP/HTTPS. O dispatcher legado normaliza o host a partir de uma URL geral e não restringe explicitamente o esquema; decidir se essa permissividade é compatibilidade necessária ou deve ser fechada após comparar clientes reais.
- **Referência antiga:** ainda faltam exemplos capturados do Key Server legado para sucesso, expiração, suspensão, limite esgotado, produto incompatível e domínios `www`/staging. Coletar sem chaves pessoais ou segredos antes de marcar a fase 0 como totalmente concluída.

## Regras de compatibilidade

1. Preservar nomes de ações, campos, respostas JSON e semântica conhecida para clientes já publicados.
2. Manter o slug `dooplay` como comportamento legado quando a integração antiga não enviar `product`.
3. Isolar licenças e versões por slug de produto.
4. Ativações devem ser idempotentes por par licença/domínio e respeitar limite sob concorrência.
5. Download deve verificar entitlement, produto, estado da licença e política de domínio documentada; nunca expor o caminho físico do ZIP.
6. Respostas de licença/download não podem ser armazenadas em cache público.
7. Requisições inválidas recebem resposta previsível e são auditadas sem registrar chaves em texto claro.

## Pendências para fechar contrato

- Guardar exemplos de requisição/resposta para sucesso, chave inválida, expirada, suspensa, limite excedido e produto incompatível.
- Confirmar normalização de URL/domínio e política de `www`, subdomínios e staging.
- Decidir se uma licença precisa estar ativada naquele domínio para consultar versão e baixar atualização.
- Validar assinaturas/checksum e versões mínimas suportadas de PHP/WordPress nas integrações.

## Plano de testes

Fixtures sanitizadas, testes de contrato HTTP, testes concorrentes MySQL para limite de ativações, teste de incompatibilidade produto/licença, e regressão em cópias de homologação de cada integração.
