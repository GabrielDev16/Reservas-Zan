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

-- 3) quantidade de pessoas era VARCHAR(2): texto e no máximo "99".
--    Vira número de verdade (somas e ordenação corretas, mesas de 100+).
ALTER TABLE reservas MODIFY quantidade_pessoas INT UNSIGNED NOT NULL;

-- 4) PERIGO no banco antigo: apagar um usuário APAGAVA TODAS as reservas
--    que ele criou (ON DELETE CASCADE). Agora a reserva fica, sem o autor.
ALTER TABLE reservas DROP FOREIGN KEY fk_reservas_usuario;
ALTER TABLE reservas MODIFY usuario_id INT NULL;
ALTER TABLE reservas ADD CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 5) índice para o painel do dia carregar rápido
ALTER TABLE reservas ADD INDEX idx_reservas_data (data_reserva, horario);

-- 6) um check-in por reserva. Confira se o banco já garante isso:
SHOW INDEX FROM checkin WHERE Column_name = 'reserva_id' AND Non_unique = 0;
-- voltou uma linha? já está garantido (é o caso do banco atual do Zan): pule.
-- voltou vazio? rode as duas linhas abaixo (tirando o "-- " do começo):
-- DELETE c1 FROM checkin c1 JOIN checkin c2 ON c1.reserva_id = c2.reserva_id AND c1.id > c2.id;
-- ALTER TABLE checkin ADD UNIQUE KEY uk_checkin_reserva (reserva_id);

-- 7) garante as linhas de configuração (o UPDATE antigo não criava)
INSERT IGNORE INTO configuracoes (id, nome_empresa, telefone, logo_caminho) VALUES (1, 'Zan Sushi', '', NULL);
INSERT IGNORE INTO config_impressora (id, ip, porta) VALUES (1, '', 9100);
