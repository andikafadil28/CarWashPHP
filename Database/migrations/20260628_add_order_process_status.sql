-- Add a separate operational status. Keep tb_list_order.status for payment state.
ALTER TABLE tb_order
    ADD COLUMN status_proses VARCHAR(30) NOT NULL DEFAULT 'Menunggu' AFTER catatan;
