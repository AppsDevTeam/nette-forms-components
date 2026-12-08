<?php

/**
 * @testCase
 */

declare(strict_types=1);

namespace Tests;

use ADT\Forms\Form;
use ADT\Forms\Section;
use Nette\ComponentModel\IComponent;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

final class SectionsTest extends TestCase
{
	/**
	 * A nested section that is the first element of its section used to be anchored after
	 * the last section completed elsewhere in the form - its parent did not contain that
	 * anchor, so the nested section was dropped and never rendered.
	 */
	public function testNestedSectionAsFirstElementIsKept(): void
	{
		$form = new Form;
		$form->addText('email');
		$form->addSection(function () use ($form) {
			$form->addText('companyName');
			$form->addSection(fn () => $form->addText('city'), 'address');
			$form->addSection(function () use ($form) {
				$form->addSection(function () use ($form) {
					$form->addText('firstName');
					$form->addText('lastName');
				}, 'name');
				$form->addText('phone');
			}, 'owner');
		}, 'customer');

		Assert::same(['name', 'phone'], $this->names($form->getSections()['owner']->getElements()));
		Assert::same(['firstName', 'lastName'], $this->names($form->getSections()['name']->getElements()));
		Assert::same(['companyName', 'address', 'owner'], $this->names($form->getSections()['customer']->getElements()));
	}

	/** Controls and sections keep the order in which they were added. */
	public function testElementsKeepOrderOfAddition(): void
	{
		$form = new Form;
		$form->addSection(function () use ($form) {
			$form->addText('first');
			$form->addSection(fn () => $form->addText('inner1'), 'section1');
			$form->addText('second');
			$form->addSection(fn () => $form->addText('inner2'), 'section2');
			$form->addSection(fn () => $form->addText('inner3'), 'section3');
		}, 'outer');
		$form->addText('last');

		Assert::same(['first', 'section1', 'second', 'section2', 'section3'], $this->names($form->getSections()['outer']->getElements()));
		Assert::same(['outer', 'last'], $this->names($form->getElements()));
	}

	/**
	 * @param array<Section|IComponent> $elements
	 * @return list<string|null>
	 */
	private function names(array $elements): array
	{
		return array_values(array_map(static fn (Section|IComponent $element) => $element->getName(), $elements));
	}
}

(new SectionsTest)->run();
