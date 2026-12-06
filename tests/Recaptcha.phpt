<?php

declare(strict_types=1);

// RecaptchaVerifier: the secret goes in a POST body, a failed request is a bot, the log carries no secret or token

use ADT\Forms\RecaptchaConfig;
use ADT\Forms\RecaptchaVerifier;
use Tester\Assert;
use Tracy\Debugger;

require __DIR__ . '/bootstrap.php';

$dir = sys_get_temp_dir() . '/nette-forms-components-recaptcha-' . bin2hex(random_bytes(4));
mkdir($dir);
Debugger::$logDirectory = $dir;
$log = fn(): string => (string) @file_get_contents($dir . '/recaptcha.log');
$request = fn(): array => json_decode((string) file_get_contents($dir . '/request.json'), true);

$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr((string) stream_socket_get_name($socket, false), strrpos((string) stream_socket_get_name($socket, false), ':') + 1);
fclose($socket);
$server = proc_open(
	[PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/fixtures/recaptcha-server.php'],
	[1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
	$pipes,
	null,
	['RECAPTCHA_TEST_DIR' => $dir]
);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $port) === false; $i++) {
	usleep(100000);
}

$config = new RecaptchaConfig('secret-key', 'Robot?');
$verifier = new RecaptchaVerifier($config, 'http://127.0.0.1:' . $port . '/siteverify');

try {
	Assert::true($verifier->verify('human', '203.0.113.7'));
	Assert::same([
		'method' => 'POST',
		'uri' => '/siteverify',
		'contentType' => 'application/x-www-form-urlencoded',
		'body' => 'secret=secret-key&response=human&remoteip=203.0.113.7',
	], $request());
	Assert::same('', $log());

	Assert::true($verifier->verify('human'));
	Assert::same('secret=secret-key&response=human', $request()['body']);

	Assert::false($verifier->verify('bot'));
	Assert::contains('success=true score=0.1 action=contact hostname=example.com', $log());

	$config->minimalScore = 0.05;
	Assert::true($verifier->verify('bot'));
	$config->minimalScore = 0.5;

	Assert::false($verifier->verify('no-score'));
	Assert::false($verifier->verify('invalid'));
	Assert::contains('success=false score=- action=- hostname=-', $log());
	Assert::contains('error-codes=invalid-input-response,fake_line', $log());

	Assert::false($verifier->verify('broken'));
	Assert::contains('verification request failed', $log());

	Assert::false($verifier->verify(''));
	Assert::false($verifier->verify(null));
	Assert::contains('missing token', $log());
} finally {
	proc_terminate($server);
	proc_close($server);
}

// no server: a bot, no secret in the log, no PHP warning
$errors = [];
set_error_handler(function (int $severity, string $message) use (&$errors): bool {
	$errors[] = $message;
	return true;
});
$config->timeout = 1;
Assert::false($verifier->verify('human', '203.0.113.7'));
restore_error_handler();
Assert::same([], $errors);
Assert::contains('verification request failed', $log());

foreach (['secret-key', 'human', 'bot', '203.0.113.7'] as $secret) {
	Assert::notContains($secret, $log());
}

foreach (glob($dir . '/*') ?: [] as $file) {
	unlink($file);
}
rmdir($dir);
