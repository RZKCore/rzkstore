# Changelog

## Em desenvolvimento

- Tirar download e instalação do atualizador da requisição web: o painel enfileira a atualização e o scheduler CLI processa uma execução por vez.
- Verificar a assinatura do manifesto e os dados básicos do pacote ao abrir a tela, deixando o download integral e a validação do ZIP para o worker.
- Preservar o modo de manutenção quando uma migração do banco falhar, para não expor arquivos revertidos com o banco possivelmente parcial.
- Tornar o rollback do servidor mais seguro: validar o backup antes da manutenção, manter o site em manutenção se a restauração ou a limpeza de cache falhar e só registrar a reversão depois da conclusão.
- Adicionar cobertura para rejeitar backup interno incompleto antes de alterar os arquivos atuais.

