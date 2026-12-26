-- Enable or disable split allocation for newly created/edited tariffs and order items.
-- Existing allocations remain unchanged; legacy installations default to enabled.
ALTER TABLE tb_split_setting
    ADD COLUMN enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER id;
