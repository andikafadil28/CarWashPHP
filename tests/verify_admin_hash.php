<?php
$hash = '$2y$10$MXuPM0yqLT5p7arSV4rJzOTEc7w0U6RhRFqB.vN..V.Ca1Tl.rwaO';
if (!password_verify('admin', $hash)) {
    fwrite(STDERR, "Default admin hash does not verify\n");
    exit(1);
}
echo "default admin hash OK\n";
