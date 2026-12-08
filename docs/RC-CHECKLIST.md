# Checklist de Release Candidate (RC)

## Estado atual: NÃO APTO PARA RC

RC é uma versão de teste congelada para homologação, não uma garantia de estabilidade. Não criar tag `-rc.1` até todos os bloqueadores abaixo estarem resolvidos.

## Bloqueadores para RC

- [ ] Instalação completa exercitada em pacote limpo com MySQL/MariaDB, incluindo gravação de `.env`, geração `APP_KEY`, migrações e primeiro administrador.
- [ ] Reinstalação bloqueada com lock persistente e comportamento seguro em duas requisições concorrentes.
- [ ] Autenticação, autorização por função e recuperação de senha implementadas/testadas; atualmente há login, mas rotas não distinguem `admin` de outras funções.
- [ ] Contrato legado validado com fixtures reais anonimizadas do Dooplay, ZetaFlix e Companion.
- [ ] Política de normalização de hostname/URL, domínios de teste, subdomínios e licenças suspensas aprovada.
- [ ] Atualizador do próprio script implementado com manifesto autenticado, backup real, lock, health check e rollback testado.
- [ ] O manifesto da release é autenticado por assinatura de publicação (SHA-256 isolado não autentica a origem).
- [ ] Aplicação de atualização tem garantia de atomicidade/recuperação demonstrada para o adaptador de hospedagem alvo; caso contrário fica desativada na RC.
- [ ] Atualizador WordPress nativo para tema/plugin implementado; API atual nova ainda não fala EDD-like.
- [ ] Upload de ZIP confere estrutura esperada do produto, limites reais de hospedagem e pacote truncado/adulterado.
- [ ] Teste de download confirma bytes, cabeçalhos e arquivo ZIP válido em resposta HTTP real.
- [ ] CI com SQLite e MySQL, análise estática, testes de segurança essenciais e build de pacote.
- [ ] Verificação de configuração DirectAdmin: PHP 8.3+, extensões, document root `public/`, upload/timeouts, permissões e storage privado.
- [ ] Nenhuma vulnerabilidade crítica/alta aberta; backup restaurado em ensaio documentado.

## Gate para RC

Todos os bloqueadores acima precisam passar. Então criar tag imutável `v0.1.0-rc.1`, gerar pacote instalável incluindo `vendor/`, SHA-256 e notas, e instalar em staging isolado. A homologação deve registrar regressões, upgrades, rollback, API e WordPress. Qualquer correção exige nova tag RC.

## Gate para estável

Sem bloqueadores, regressões abertas ou migração de produção pendente; staging validado pelo operador; atualização a partir da RC e restauração de backup comprovadas. Publicar `v1.0.0` somente após aprovação de homologação.
