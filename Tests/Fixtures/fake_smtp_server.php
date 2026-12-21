<?php

// Minimal one-connection SMTP stub for tests. It offers AUTH but never STARTTLS.
// Usage: php fake_smtp_server.php <log file>
// Prints the listening port on the first line of stdout, then logs every command it receives.

declare(strict_types=1);

$log    = $argv[1];
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (false === $server) {
    fwrite(STDERR, "listen failed: $errstr\n");
    exit(1);
}
$name = stream_socket_get_name($server, false);
echo substr($name, strrpos($name, ':') + 1), "\n";
fflush(STDOUT);

$conn = stream_socket_accept($server, 10);
if (false === $conn) {
    exit(1);
}
fwrite($conn, "220 stub ESMTP\r\n");
while (false !== ($line = fgets($conn))) {
    file_put_contents($log, $line, FILE_APPEND);
    $cmd = strtoupper(substr($line, 0, 4));
    if ('EHLO' === $cmd) {
        fwrite($conn, "250-stub\r\n250 AUTH PLAIN LOGIN\r\n");
    } elseif ('QUIT' === $cmd) {
        fwrite($conn, "221 bye\r\n");
        break;
    } else {
        fwrite($conn, "235 ok\r\n");
    }
}
fclose($conn);
