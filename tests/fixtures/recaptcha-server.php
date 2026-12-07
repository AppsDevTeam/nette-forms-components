<?php

declare(strict_types=1);

// Router of the PHP built-in server for the RecaptchaVerifier test: records the request, answers by the token
file_put_contents(getenv('RECAPTCHA_TEST_DIR') . '/request.json', json_encode([
	'method' => $_SERVER['REQUEST_METHOD'],
	'uri' => $_SERVER['REQUEST_URI'],
	'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
	'body' => file_get_contents('php://input'),
]));

header('Content-Type: application/json');
echo json_encode(match ($_POST['response'] ?? '') {
	'human' => ['success' => true, 'score' => 0.9, 'action' => 'contact', 'hostname' => 'example.com'],
	'bot' => ['success' => true, 'score' => 0.1, 'action' => 'contact', 'hostname' => 'example.com'],
	'no-score' => ['success' => true, 'hostname' => 'example.com'],
	'broken' => 'not json',
	default => ['success' => false, 'error-codes' => ['invalid-input-response', "fake\nline"]],
});
