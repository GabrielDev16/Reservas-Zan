-- ==================================================================
-- NaMesa · atualização do banco que JÁ EXISTE (rode uma vez no DBeaver)
-- Faça um backup antes: botão direito no banco > Ferramentas > Dump.
--
-- Rode um comando por vez (Ctrl+Enter). Se algum der
-- "Duplicate column" ou "Duplicate key", é porque já estava feito: pule.
-- ==================================================================

-- 1) cancelamento de reserva (a reserva fica no histórico)
ALTER TABLE reservas ADD COLUMN status ENUM('ativa', 'cancelada') NOT NULL DEFAULT 'ativa';

-- 2) observação da reserva (aniversário, cadeirinha...)
ALTER TABLE reservas ADD COLUMN observacao VARCHAR(255) NULL AFTER quantidade_pessoas;

-- 3) índice para o painel do dia carregar rápido
ALTER TABLE reservas ADD INDEX idx_reservas_data (data_reserva, horario);

-- 4) check-in duplicado: veja se existe algum (deve voltar vazio)
SELECT reserva_id, COUNT(*) FROM checkin GROUP BY reserva_id HAVING COUNT(*) > 1;
-- se voltou algo, apague os repetidos mantendo o primeiro:
-- DELETE c1 FROM checkin c1 JOIN checkin c2 ON c1.reserva_id = c2.reserva_id AND c1.id > c2.id;

-- 5) impede check-in duplicado no próprio banco
ALTER TABLE checkin ADD UNIQUE KEY uk_checkin_reserva (reserva_id);

-- 6) garante as linhas de configuração (o UPDATE antigo não criava)
INSERT IGNORE INTO configuracoes (id, nome_empresa, telefone, logo_caminho) VALUES (1, 'Zan Sushi', '', NULL);
INSERT IGNORE INTO config_impressora (id, ip, porta) VALUES (1, '', 9100);
