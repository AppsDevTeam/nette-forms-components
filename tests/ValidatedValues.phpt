<?php

/**
 * @testCase
 */

declare(strict_types=1);

namespace Tests;

use ADT\Forms\Form;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

final class ValidatedValuesTest extends TestCase
{
	public function testValuesAreNormalizedByValidators(): void
	{
		$form = new Form;
		$form->addFloat('quantity')->setValue('1,5');
		$form->addContainer('item')->addFloat('price')->setValue('2,5');

		Assert::same(['quantity' => 1.5, 'item' => ['price' => 2.5]], $form->getValidatedValues('array'));
	}

	public function testUrlRuleAndFilterAreApplied(): void
	{
		$form = new Form;
		$form->addText('web')->setValue('example.com')->addRule(Form::URL);
		$form->addText('code')->setValue('abc')->addFilter(strtoupper(...));

		Assert::same(['web' => 'https://example.com', 'code' => 'ABC'], $form->getValidatedValues('array'));
	}

	public function testInvalidValuesAreExcluded(): void
	{
		$form = new Form;
		$form->addFloat('quantity')->setValue('abc');
		$form->addText('name')->setRequired()->setValue('');
		$form->addText('note')->setValue('ok');

		Assert::same(['note' => 'ok'], $form->getValidatedValues('array'));
	}
}

(new ValidatedValuesTest)->run();
