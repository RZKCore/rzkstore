# Checklist de Release Candidate (RC)

## Estado atual: NÃO APTO PARA RC

RC é uma versão de teste congelada para homologação, não uma garantia de estabilidade. Não criar tag `-rc.1` até todos os bloqueadores abaixo estarem resolvidos.

## Bloqueadores para RC

- [ ] Instalação completa exercitada em hospedagem DirectAdmin com MySQL/MariaDB. O CI já cobre smoke test HTTP limpo; falta homologar escrita de `.env`, geração de `APP_KEY`, migrações e primeiro administrador no ambiente alvo.
- [ ] Reinstalação bloqueada com lock persistente e concorrência. O CI agora cobre bloqueio GET/POST pelo lock e submissão inválida sem gravar arquivos; falta o ensaio concorrente real no DirectAdmin.
- [ ] Recuperação de senha de administrador implementada com token, limite de tentativas, mensagem sem enumeração de e-mail e troca do remember token; testes automatizados locais passaram. Falta validar entrega e validade do link com SMTP real no DirectAdmin. Autorização limita o painel a `admin`; novas contas usam `customer` por padrão.
- [ ] Contrato legado validado com fixtures reais anonimizadas do Dooplay, ZetaFlix e Companion. O download EDD agora usa URL temporária assinada sem repetir a chave e revalida a ativação; falta homologar em WordPress staging.
- [ ] Política de normalização de hostname/URL, domínios de teste, subdomínios e licenças suspensas aprovada.
- [ ] Atualizador do próprio script implementado com manifesto autenticado, backup real, lock, health check e rollback testado.
- [x] O manifesto da release tem assinatura de publicação Ed25519, chave privada guardada como secret do GitHub e chave pública para verificação no servidor; ainda falta exercitar o fluxo ponta a ponta em Release de staging.
- [ ] Aplicação de atualização tem garantia de atomicidade/recuperação demonstrada para o adaptador de hospedagem alvo; caso contrário fica desativada na RC.
- [ ] Atualizador WordPress nativo para tema/plugin implementado; API atual nova ainda não fala EDD-like.
- [ ] Upload de ZIP confere estrutura esperada de cada produto e limites reais da hospedagem. A validação agora rejeita ZIP vazio/corrompido, traversal, caminhos absolutos, links simbólicos, duplicatas, mais de 25 mil entradas e conteúdo descompactado acima de 512 MiB; falta validar fixtures reais de tema, plugin e script no DirectAdmin.
- [ ] Teste de download confirma bytes, cabeçalhos e arquivo ZIP válido em resposta HTTP real.
- [ ] CI com SQLite e MySQL, análise estática, testes de segurança essenciais e build de pacote.
- [ ] Verificação de configuração DirectAdmin: PHP 8.3+, extensões, document root `public/`, upload/timeouts, permissões e storage privado.
- [ ] Nenhuma vulnerabilidade crítica/alta aberta; backup restaurado em ensaio documentado.
- [ ] Auditoria administrativa validada com política de retenção e acesso operacional. O painel agora registra mutações e seus resultados sem gravar senhas/chaves; revisar exportação e retenção de dados durante homologação.

## Gate para RC

Todos os bloqueadores acima precisam passar. Então criar tag imutável `v0.1.0-rc.1`, gerar pacote instalável incluindo `vendor/`, SHA-256 e notas, e instalar em staging isolado. A homologação deve registrar regressões, upgrades, rollback, API e WordPress. Qualquer correção exige nova tag RC.

## Gate para estável

Sem bloqueadores, regressões abertas ou migração de produção pendente; staging validado pelo operador; atualização a partir da RC e restauração de backup comprovadas. Publicar `v1.0.0` somente após aprovação de homologação.
