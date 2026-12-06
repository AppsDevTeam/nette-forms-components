<?php

namespace ADT\Forms;

class RecaptchaConfig
{
	public string $secretKey;
	public string $errorMessage;
	public bool $enabled = true;
	/** reCAPTCHA v3 score (0 = bot, 1 = human) a token must reach */
	public float $minimalScore = 0.5;
	/** seconds for the connection and for the whole verification request */
	public int $timeout = 5;

	public function __construct(string $secretKey, string $errorMessage, bool $enabled = true, float $minimalScore = 0.5, int $timeout = 5)
	{
		$this->secretKey = $secretKey;
		$this->errorMessage = $errorMessage;
		$this->enabled = $enabled;
		$this->minimalScore = $minimalScore;
		$this->timeout = $timeout;
	}

	public function setEnabled(bool $enabled = true): void 
	{
		$this->enabled = $enabled;
	}
}
