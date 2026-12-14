<?php
declare(strict_types=1);

session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function finish(string $status): never {
    header('Location: /dawid/?status=' . rawurlencode($status) . '#contact', true, 303);
    exit;
}
function smtp_read($socket): string {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $response;
}
function smtp_command($socket, string $command, array $expected): string {
    fwrite($socket, $command . "\r\n");
    $response = smtp_read($socket);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expected, true)) {
        throw new RuntimeException('SMTP command failed: ' . $code);
    }
    return $response;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
if (!in_array($host, ['pluta.in', 'www.pluta.in'], true)) {
    http_response_code(400);
    exit('Bad request');
}
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && !in_array($origin, ['https://pluta.in', 'https://www.pluta.in'], true)) {
    finish('error');
}
if (!empty($_POST['website'])) finish('sent');

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$privacyAck = (string) ($_POST['privacy_ack'] ?? '');

if ($privacyAck !== 'yes' || $name === '' || strlen($name) > 160 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 ||
    $subject === '' || strlen($subject) > 240 ||
    $message === '' || strlen($message) > 10000) {
    finish('invalid');
}
foreach ([$name, $subject, $message] as $value) {
    if (preg_match('/\r|\n/', $value) && $value !== $message) finish('invalid');
}

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$rateFile = sys_get_temp_dir() . '/plutain-contact-' . hash('sha256', $ip);
$now = time();
$attempts = [];
if (is_file($rateFile)) {
    $stored = json_decode((string) @file_get_contents($rateFile), true);
    if (is_array($stored)) $attempts = array_filter($stored, fn($t) => is_int($t) && $t > $now - 600);
}
if (count($attempts) >= 3) finish('limit');
$attempts[] = $now;
@file_put_contents($rateFile, json_encode(array_values($attempts)), LOCK_EX);

$configPath = __DIR__ . '/private/contact-config.php';
if (!is_file($configPath)) {
    error_log('Contact form configuration file is missing.');
    finish('error');
}
$config = require $configPath;
if (!is_array($config) || empty($config['smtp_password'])) {
    error_log('Contact form SMTP configuration is incomplete.');
    finish('error');
}

$smtpHost = 'host844588.hostido.net.pl';
$smtpUser = 'dawid@pluta.in';
$smtpPass = (string) $config['smtp_password'];
$to = 'dawid@pluta.in';
$from = 'dawid@pluta.in';

try {
    $socket = stream_socket_client('ssl://' . $smtpHost . ':465', $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('SMTP connection failed: ' . $errno);
    stream_set_timeout($socket, 20);
    $greeting = smtp_read($socket);
    if ((int) substr($greeting, 0, 3) !== 220) throw new RuntimeException('SMTP greeting failed');
    smtp_command($socket, 'EHLO pluta.in', [250]);
    smtp_command($socket, 'AUTH LOGIN', [334]);
    smtp_command($socket, base64_encode($smtpUser), [334]);
    smtp_command($socket, base64_encode($smtpPass), [235]);
    smtp_command($socket, 'MAIL FROM:<' . $from . '>', [250]);
    smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtp_command($socket, 'DATA', [354]);

    $safeName = str_replace(["\r", "\n"], '', $name);
    $safeSubject = str_replace(["\r", "\n"], '', $subject);
    $encodedSubject = '=?UTF-8?B?' . base64_encode('Formularz Pluta.in: ' . $safeSubject) . '?=';
    $body = "Nowa wiadomość z formularza Pluta.in\r\n\r\n"
        . "Imię: {$safeName}\r\n"
        . "E-mail: {$email}\r\n"
        . "Temat: {$safeSubject}\r\n\r\n"
        . "Wiadomość:\r\n{$message}\r\n";
    $body = preg_replace("/\r?\n/", "\r\n", $body);
    $body = preg_replace('/\n\./', "\n..", $body);
    $headers = [
        'From: Dawid Pluta <' . $from . '>',
        'To: <' . $to . '>',
        'Reply-To: ' . $email,
        'Subject: ' . $encodedSubject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
    $dataResponse = smtp_read($socket);
    if ((int) substr($dataResponse, 0, 3) !== 250) throw new RuntimeException('SMTP message rejected');
    smtp_command($socket, 'QUIT', [221]);
    fclose($socket);
    finish('sent');
} catch (Throwable $e) {
    if (isset($socket) && is_resource($socket)) fclose($socket);
    error_log('Contact form delivery failed: ' . $e->getMessage());
    finish('error');
}
