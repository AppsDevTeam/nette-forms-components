# Nette Forms Components

## Installation

`composer require adt/nette-forms-components`

## ADT\Forms\Form

`Nette\Application\UI\Form` subclass using `ADT\Forms\BoostrapFormRenderer` to render a form in Bootstrap 5 (default) or 4.

Overrides `addError` method (the parent method does not use the translator lazy).

Have `@method` annotations for all ADT Nette Forms components so PhpStorm auto completion should work out of the box.

`addInteger` and `addFloat` (on the form and on the containers of this package) render a text input (`ADT\Forms\Controls\NumericInput`) instead of `<input type="number">`: the browser changes a number input by the mouse wheel while it has focus, so scrolling the page silently rewrote the value. The numeric keyboard of touch devices (`inputmode` `numeric` / `decimal`) is used only when a Min / Range rule keeps the value non-negative - iOS has no numeric keyboard with a minus key, so a field that allows negative numbers keeps the standard keyboard. The validation of Nette stays the same (Integer / Float rule on the client and on the server, `addFloat` accepts the decimal comma); a Min / Max / Range rule is validated by Nette only, a text input has no `min` / `max` attributes. A real number input is still available by `setHtmlType('number')`. Plain `Nette\Forms\Container` (`$form->addContainer()`) keeps the default of Nette.

## ADT\Forms\BoostrapFormRenderer

Can be used on its own, without using `ADT\Forms\Form` (for example in `Ublaboo\DataGrid\DataGrid::createComponentFilter` method, which creates `Nette\Application\UI\Form` instance)

Can be switch to Bootstrap 4 calling `ADT\Forms\BoostrapFormRenderer::$version = ADT\Forms\BootstrapFormRender::VERSION_4;` (for example in your `BasePresenter::beforeRender` method).

If it's an AJAX request and the form is not valid, only snippets with error messages will be sent back to browser (without rendering the form).

Every error container carries `data-adt-errors-for` with the HTML id of its control (or form). Next to control errors an inline `<script>` is rendered that adds `is-invalid` to the control (and to its parent for radio/checkbox lists and input groups). When the `Content-Security-Policy` of the response would block it anyway (`script-src-elem`, `script-src` or `default-src` without `'unsafe-inline'`, or with a nonce, hash or `'strict-dynamic'`), the script is omitted. A nonce does not help here, because error snippets arrive over AJAX with a nonce of a different request. The classes are then set by the `SubmitForm` component of `adt-js-components` from `data-adt-errors-for`.

If you need, you can use static methods `ADT\Forms\BoostrapFormRenderer::makeBootstrap` and `ADT\Forms\BoostrapFormRenderer::sendErrorPayload` manually (for example in `\Ublaboo\DataGrid\DataGrid::setItemsDetailForm`, where the container is created dynamically).

You can use `->setOption('description', 'Description text')` to use field description.

You can use `->setOption('prepend', 'Text to prepend')` or `->setOption('append', 'Text to append')` to use proper inpur group styles.

## Containers

Can be used on their own, without using `ADT\Forms\Form`.

The `addStaticContainer` and `addDynamicContainer` methods are registered automatically when the package is installed (composer autoload `files`, `src/register.php`) - no `BaseContainer::register()` in the bootstrap is needed (calling it is harmless).

## ADT\Forms\Controls\PasswordRevealInput

Password input with an eye button to reveal the value. The `addPasswordReveal($name, $renderValue, $label)` method is registered automatically (see Containers).

The eye button is reachable by Tab and has an `aria-label` (`PasswordRevealInput::LABEL_SHOW` / `LABEL_HIDE`, „Show password“ / „Hide password“) translated by the translator of the form - Czech in the catalog of the package (see Czech validation messages); the script switches it when the value is revealed.

The behaviour is driven by an inline `<script>` rendered next to the input. Since it is built in PHP outside of Latte, `n:nonce` cannot reach it, so the control reads the nonce from the already sent `Content-Security-Policy` (or `Content-Security-Policy-Report-Only`) header itself and puts it on the element. Without a presenter or without CSP the attribute is simply omitted.

## reCAPTCHA v3 (RecaptchaTrait)

A form class using `ADT\Forms\RecaptchaTrait` gets a hidden `recaptchaToken` input, the `data-adt-recaptcha` attribute on the `<form>` (the JavaScript of the project fills the token from `grecaptcha.execute()`) and a validator that verifies the token at Google. Configuration is the `ADT\Forms\RecaptchaConfig` service:

```neon
services:
	- ADT\Forms\RecaptchaConfig(%env.RECAPTCHA_SECRET_KEY%, 'Are you a robot?', enabled: true, minimalScore: 0.5, timeout: 5)
```

The verification is a POST with the secret in the body (`ADT\Forms\RecaptchaVerifier`), so the secret never appears in a URL, in a PHP warning or in an exception message. A token is accepted when Google confirms it and its score reaches `minimalScore`; a missing token, a rejected one, a response without a score, a failed request or a timeout (`timeout` seconds, 5 by default) add `errorMessage` to the form. The verdict is logged to `recaptcha.log` of Tracy (success, score, action, hostname, error codes) - the token, the secret and the IP are not. A form can replace the verifier by overriding `createRecaptchaVerifier()`.

## Tests

`composer install && composer tester`

## Czech validation messages

The default validation messages of Nette Forms go through the translator of the form. The package
ships them in Czech (`src/lang/messages.cs.neon`, the English message is the key) for
contributte/translation:

```neon
extensions:
	netteFormsComponents: ADT\Forms\DI\NetteFormsComponentsExtension
```

Forms in other locales keep the messages of Nette (or of their own catalog). The catalog also holds the texts of the controls of this package (the labels of `PasswordRevealInput`).
