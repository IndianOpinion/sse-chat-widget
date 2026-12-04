<?php

// Router for the PHP built-in server in CurlTransportTest: sends a 200
// event stream one line every 100 ms for up to ten seconds.

declare(strict_types=1);

header('Content-Type: text/event-stream');
while (ob_get_level() > 0) {
    ob_end_flush();
}
for ($i = 0; $i < 100; $i++) {
    echo 'data: {"n":' . $i . "}\n\n";
    flush();
    usleep(100000);
}
