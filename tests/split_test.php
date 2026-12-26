<?php
require_once __DIR__ . '/../inc/split.php';
$parties = [
    ['id' => 1, 'persentase' => 70.59],
    ['id' => 2, 'persentase' => 29.41],
];
foreach ([17000, 9999.99, 0.01, 1] as $amount) {
    $allocated = split_allocate($amount, $parties);
    assert(abs(array_sum($allocated) - $amount) <= 0.01);
}
$allocated = split_allocate(17000, $parties);
assert($allocated[1] === 12000.3);
assert($allocated[2] === 4999.7);
$allocated = split_allocate(17000, $parties, false);
assert($allocated === [1 => 17000.0, 2 => 0.0]);
echo "split allocation OK\n";
