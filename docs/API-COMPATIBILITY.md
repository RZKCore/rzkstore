# Contrato de compatibilidade — versão 1

Este documento define o alvo de compatibilidade a verificar contra o Key Server legado antes de implementar endpoints. Payloads e códigos são tratados como contrato; alterações incompatíveis exigem nova versão de API.

## Integrações em escopo

- Tema Dooplay e plugin RZK Dooplay Companion.
- Tema ZetaFlix e integrações licenciadas existentes.
- Outros produtos WordPress adicionados pelo catálogo.

## Ações EDD-like observadas no servidor legado

`activate_license`, `check_license`, `deactivate_license`, `get_version`, `download_package`, `get_companion_version`, `download_companion_package`.

Campos candidatos observados: `license`, `url`, `product`, `current_version`, `edd_action`. O dispatcher compatível está disponível em `/` e `/license-api` por GET/POST. Ambos são endpoints públicos sem sessão de navegador e limitados por taxa; por isso não exigem token CSRF. Os formulários administrativos continuam protegidos por CSRF.

## API versionada de releases

- `GET /api/v1/products/{productSlug}/latest?license=…&site=https://…&channel=stable`
- `GET /api/v1/products/{productSlug}/releases/{release}/download?license=…&site=https://…`

Estes endpoints exigem licença ativa, pertencente ao produto solicitado, dentro da validade e ativada no host informado. Respostas são `no-store, private`; o download valida SHA-256 antes de servir o arquivo. A API versionada atende integrações novas; o endpoint EDD-like permanece disponível para compatibilidade.

O endpoint de licenças inicial aceita `edd_action` além de `action`, mantém o default `dooplay`, aceita GET/POST e inclui os campos EDD-like `expires`, `site_count` e `license_limit`; `check_license` acrescenta `activations_left` e dados básicos do cliente/pagamento. `get_version` e `download_package` já usam releases privadas do catálogo, com licença ativa, host ativado e SHA-256. `get_companion_version` e `download_companion_package` consultam a Release GitHub do Companion e conferem licença/host e SHA-256 (`digest` do asset); o token privado é lido somente do ambiente do servidor.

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
