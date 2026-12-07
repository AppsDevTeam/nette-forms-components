<?php

declare(strict_types=1);

namespace ADT\Forms;

use Tracy\Debugger;

/**
 * Verification of a reCAPTCHA v3 token at Google. The secret goes in the POST body, never in a URL: a URL ends up
 * in warnings, exception messages and logs when the request fails.
 */
final class RecaptchaVerifier
{
	public const VERIFICATION_URL = 'https://www.google.com/recaptcha/api/siteverify';

	private const LOG = 'recaptcha';

	private RecaptchaConfig $config;

	private string $url;

	public function __construct(RecaptchaConfig $config, string $url = self::VERIFICATION_URL)
	{
		$this->config = $config;
		$this->url = $url;
	}

	/**
	 * True when Google confirms the token and its score reaches RecaptchaConfig::$minimalScore. A failed
	 * request counts as a bot. Only the verdict of Google is logged (codes, score, action, hostname) - no token,
	 * no secret.
	 */
	public function verify(?string $token, ?string $remoteIp = null): bool
	{
		if ($token === null || $token === '') {
			Debugger::log('Recaptcha rejected: missing token', self::LOG);
			return false;
		}

		$response = $this->request($token, $remoteIp);
		if ($response === null) {
			Debugger::log('Recaptcha rejected: verification request failed', self::LOG);
			return false;
		}

		$score = isset($response['score']) && is_numeric($response['score']) ? (float) $response['score'] : null;
		if (($response['success'] ?? false) === true && $score !== null && $score >= $this->config->minimalScore) {
			return true;
		}

		Debugger::log(sprintf(
			'Recaptcha rejected: success=%s score=%s action=%s hostname=%s error-codes=%s',
			json_encode($response['success'] ?? null),
			$score ?? '-',
			self::text($response['action'] ?? null),
			self::text($response['hostname'] ?? null),
			implode(',', array_map([self::class, 'text'], (array) ($response['error-codes'] ?? [])))
		), self::LOG);
		return false;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function request(string $token, ?string $remoteIp): ?array
	{
		$fields = ['secret' => $this->config->secretKey, 'response' => $token];
		if ($remoteIp !== null && $remoteIp !== '') {
			$fields['remoteip'] = $remoteIp;
		}

		$ch = curl_init($this->url);
		if ($ch === false) {
			return null;
		}
		curl_setopt_array($ch, [
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => http_build_query($fields),
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => $this->config->timeout,
			CURLOPT_TIMEOUT => $this->config->timeout,
		]);
		$content = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

		if (!is_string($content) || $status !== 200) {
			return null;
		}
		$response = json_decode($content, true);
		return is_array($response) ? $response : null;
	}

	/**
	 * @param mixed $value
	 */
	private static function text($value): string
	{
		return is_scalar($value) ? substr((string) preg_replace('~[^\w.:/-]+~', '_', (string) $value), 0, 100) : '-';
	}
}
