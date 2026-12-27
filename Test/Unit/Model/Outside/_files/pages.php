<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/**
 * The pages of a small web server: one that is there, one that moved, one that comes late, and one without an end
 *
 * A page that outlasts its reader ends soon after the reader has gone, since the server does one thing at a time.
 */

$path = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '';
if ($path === '/moved') {
    header('Location: /there', true, 302);
}
if ($path === '/slow') {
    sleep(1);
}
$until = $path === '/endless' ? microtime(true) + 5 : 0;
while (microtime(true) < $until && connection_aborted() === 0) {
    file_put_contents('php://output', str_repeat('x', 8192));
    flush();
    usleep(100000);
}

return true;
