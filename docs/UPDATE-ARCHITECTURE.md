# Arquitetura de atualização via GitHub

## Atualizador do servidor

- Consultar apenas `RZKCore/rzkstore` (repositório oficial a confirmar) e Releases marcadas como estáveis; permitir beta somente por opção explícita do administrador.
- Token fine-grained somente leitura armazenado em variável de ambiente/secret do servidor; nunca em banco, browser, log ou pacote.
- Exigir manifesto de release versionado com versão, canal, SHA-256, compatibilidade, migrações e lista/manifesto de arquivos.
- Baixar para diretório privado temporário, impor limite de tamanho, rejeitar traversal/symlink e validar hash antes de extrair.
- Fazer backup de arquivos substituídos e banco; preservar `.env`, uploads, storage privado e dados persistentes.
- Aplicar migrações com lock para impedir atualização concorrente; registrar usuário, versão de origem/destino e resultado.
- Executar health check. Se falhar, restaurar arquivos e snapshot de banco quando possível, mantendo o diagnóstico privado.
- Fornecer atualização manual por ZIP assinado/verificado como recuperação quando GitHub estiver indisponível.

### Manifesto de release proposto

```json
{
  "schema": 1,
  "version": "1.0.0-rc.1",
  "channel": "rc",
  "php": ">=8.3",
  "asset": "rzkstore-1.0.0-rc.1.zip",
  "sha256": "<64 hex chars>",
  "files_manifest": "files.json",
  "minimum_from_version": "0.1.0"
}
```

O manifesto deve ser publicado junto do asset e seu hash autenticado por assinatura destacada Ed25519 verificada com chave pública embutida na aplicação. SHA-256 sozinho detecta corrupção, mas não prova quem publicou o pacote. O ZIP deve conter apenas arquivos da aplicação autorizados no manifesto; `vendor/` somente pode ser atualizado via pacote completo da release.

Implementado: `php artisan release:sign <zip> <version> --channel=stable` verifica ZIP e caminhos, produz manifesto, assinatura destacada `.sig` e SHA-256. O workflow `Test RZKStore` executa testes e, em tags `v*`, cria o ZIP autossuficiente e a GitHub Release. A chave privada Ed25519 está no secret `RZKSTORE_RELEASE_SIGNING_SECRET`; a chave pública é distribuída no código para verificação. `GitHubReleaseClient` consulta releases estáveis ou o canal RC/beta/alpha configurado e baixa/verifica os metadados e o pacote.

### Aplicação controlada no RZKStore

O painel mantém a aplicação desativada por padrão (`RZKSTORE_UPDATER_ENABLED=false`). Quando ativada, a ação web exige confirmação explícita de backup e apenas cria uma execução `queued`; ela não baixa pacotes nem substitui arquivos dentro da requisição HTTP. No DirectAdmin, configure uma tarefa cron a cada minuto para executar `cd /caminho/privado/do/rzkstore && php artisan rzkstore:update:worker`. O worker direto processa primeiro uma atualização de script e, se não houver, uma simulação. Ele chama os processadores dentro do mesmo processo PHP, sem iniciar o scheduler e sem depender de `proc_open`, e usa a trava exclusiva compartilhada para evitar concorrência. Em hospedagens que permitem `proc_open`, o scheduler Laravel continua disponível como alternativa. O processador baixa novamente o asset, verifica tamanho, SHA-256, assinatura Ed25519, lista assinada de arquivos e caminhos do ZIP, e preserva `.env`, `storage/`, `bootstrap/cache/` e `public/storage`. Durante a troca, o site entra em manutenção. Os arquivos substituídos são copiados para `storage/app/update-backups/run-{id}`; migrações executam após a cópia e caches são limpos. Erros tratados revertem os arquivos automaticamente.

O painel mostra a execução na fila e seu status no histórico; atualize a página para consultar o resultado. Se o worker falhar, o ID fica no histórico e o backup privado pode restaurar os arquivos com `php artisan rzkstore:update:rollback {id}`. Restaure também o banco no DirectAdmin se as migrações já tiverem começado. Em hospedagem sem cron, o operador pode executar `php artisan rzkstore:update:worker` manualmente pelo terminal após solicitar a atualização. O acionamento em produção permanece condicionado à homologação ponta a ponta do pacote atual nesse host.

### Limite da primeira implementação

Uma hospedagem compartilhada pode não permitir snapshot/restauração atômica do banco nem troca atômica de toda a aplicação. O operador ainda precisa demonstrar o fluxo instalado e recuperação no DirectAdmin antes de usar o botão em produção; o RZKStore não gera uma cópia automática do banco.

## Atualizador de temas e plugins

- Produtos, releases e canais são independentes do release do servidor.
- Cada release relaciona artefato privado, SHA-256, versão, requisitos e notas.
- API autentica licença/entitlement e política de domínio antes de responder metadados ou entregar ZIP.
- Compatibilidade WordPress segue o mecanismo nativo de updates; Companion recebe endpoint de versão e download compatível sem token GitHub no cliente.
- Registrar auditoria de consulta/download sem armazenar chave em claro.

### Companion Dooplay — fluxo integrado

O Companion atual (`inc/core/doothemes/companion-updater.php`) já registra os filtros WordPress `pre_set_site_transient_update_plugins`, `update_plugins_{hostname}`, `upgrader_pre_download` e `plugins_api`. Ele consulta `get_companion_version`, injeta a atualização nativa, usa sentinel de pacote para que o WordPress não baixe diretamente do GitHub e chama `download_companion_package`. O RZKStore implementa essas ações para Companion. Para releases EDD de temas/plugins, o endpoint de metadados agora retorna uma URL assinada com validade de 30 dias, sem colocar a chave de licença nela; o endpoint revalida licença, ativação, release e SHA-256 antes de servir o ZIP. A compatibilidade de ponta a ponta ainda precisa ser homologada em instalações WordPress de staging, incluindo atualização atrasada e revogação de ativação.

## Implementação inicial existente

O painel aceita publicar ZIP enviado pelo administrador em storage privado. O servidor guarda SHA-256 e metadados de versão/canal. A API v1 consulta releases publicadas e entrega o arquivo somente após licença válida, host ativado e hash conferido. A importação automática de GitHub Releases e o cliente WordPress nativo ainda não foram implementados.

O upload do painel valida a estrutura do ZIP sem extrair seus arquivos: rejeita arquivos inválidos/vazios, caminhos absolutos ou com traversal, links simbólicos, caminhos duplicados, mais de 25 mil entradas e tamanho descompactado agregado acima de 512 MiB. A validação específica de estrutura por tipo de produto e testes com pacotes reais da hospedagem ainda fazem parte da homologação.

A tela de atualizações do servidor mantém o pacote verificado em cache por 10 minutos e baixa o asset em fluxo para arquivo temporário privado, em vez de manter até 100 MiB na memória por acesso à página. O botão “Verificar agora” força nova consulta. A aplicação fica desativada por padrão e requer ativação explícita no `.env` após a homologação do backup externo.

O middleware `AuditAdminMutation` registra tentativas e resultados das alterações feitas no painel, incluindo rota, administrador, alvo, status HTTP e hash HMAC do IP. O metadata é allowlist de campos não secretos; senhas, licenças, tokens, conteúdo do ZIP e valores arbitrários do formulário não são persistidos. A página `/admin/audit` permite revisão paginada. A política operacional de retenção ainda precisa ser definida antes da produção.

## Segurança e operação

- HTTPS obrigatório; rate limit; autenticação administrativa reforçada; CSRF nos formulários.
- Nunca executar scripts arbitrários encontrados no ZIP. Aceitar apenas arquivos do manifesto e migrações controladas pelo código.
- Releases devem ser produzidas por CI a partir de tag protegida, com dependências fixadas pelo lockfile, checksum e artefato reproduzível.
- Testar hash inválido, arquivo malformado, traversal, espaço insuficiente, timeout, falha de migração, falha do health check e rollback.

## Dependências externas antes de ativar

Confirmar nome/visibilidade do repositório oficial, política de Releases privadas, tamanho máximo da hospedagem e permissões disponíveis no DirectAdmin.
