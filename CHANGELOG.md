# Changelog

## Em desenvolvimento

- Registrar rollback como concluído somente depois de sair do modo de manutenção; registrar `rollback_failed` e o diagnóstico quando a recuperação não terminar.
- Ordenar Releases RC do GitHub pela versão semântica, sem depender da ordem retornada pela API; adicionar regressão RC9/RC10.
- Reconciliar registros de atualização interrompida usando a trava compartilhada do worker, liberando histórico antigo apenas quando o marcador confirma que a instalação já avançou; manter bloqueio quando o destino solicitado ainda não foi instalado.
- Cobrir em CI a reconciliação de uma execução antiga e a proteção contra interferência em um worker ativo.
- Tirar download e instalação do atualizador da requisição web: o painel enfileira a atualização e o scheduler CLI processa uma execução por vez.
- Verificar a assinatura do manifesto e os dados básicos do pacote ao abrir a tela, deixando o download integral e a validação do ZIP para o worker.
- Preservar o modo de manutenção quando uma migração do banco falhar, para não expor arquivos revertidos com o banco possivelmente parcial.
- Tornar o rollback do servidor mais seguro: validar o backup antes da manutenção, manter o site em manutenção se a restauração ou a limpeza de cache falhar e só registrar a reversão depois da conclusão.
- Adicionar cobertura para rejeitar backup interno incompleto antes de alterar os arquivos atuais.

