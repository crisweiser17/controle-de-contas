-- Migração para adicionar campo de número de repetições
-- Data: 2025-09-29

USE controle_contas;

-- Adicionar coluna recurrence_repetitions à tabela accounts
ALTER TABLE accounts 
ADD COLUMN recurrence_repetitions INT NULL 
AFTER recurrence_end_date;

-- Comentário da coluna
ALTER TABLE accounts 
MODIFY COLUMN recurrence_repetitions INT NULL 
COMMENT 'Número máximo de repetições para recorrência (NULL = infinito)';