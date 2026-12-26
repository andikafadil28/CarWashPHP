-- Roll back the optional process status; payment status remains in tb_list_order.
ALTER TABLE tb_order
    DROP COLUMN status_proses;
