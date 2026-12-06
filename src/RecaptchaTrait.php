<?php

namespace ADT\Forms;

use Nette\Forms\Form;

trait RecaptchaTrait
{
	/** @var RecaptchaConfig @inject */
	public RecaptchaConfig $recaptchaConfig;

	/**
	 * Automatically adds recaptcha input and validator to form on attached
	 */
	public function injectRecaptcha(): void
	{
		$this->setOnAfterInitForm(function (Form $form): void {
			if (!$this->recaptchaConfig->enabled) {
				return;
			}

			$form->addHidden('recaptchaToken');
			$form->getElementPrototype()->setAttribute('data-adt-recaptcha', true);

			$form->onValidate[] = function (Form $form): void {
				// if there are any previous errors, validation is unnecessary
				if ($form->getErrors()) {
					return;
				}

				$token = $form->getComponent('recaptchaToken')->getValue();
				$remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
				$verified = $this->createRecaptchaVerifier()->verify(
					is_string($token) ? $token : null,
					is_string($remoteIp) ? $remoteIp : null
				);
				if (!$verified) {
					$form->addError($this->recaptchaConfig->errorMessage);
				}
			};
		});
	}

	protected function createRecaptchaVerifier(): RecaptchaVerifier
	{
		return new RecaptchaVerifier($this->recaptchaConfig);
	}
}
