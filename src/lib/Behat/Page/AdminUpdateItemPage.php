<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Behat\Page;

use Behat\Mink\Session;
use Ibexa\AdminUi\Behat\Component\ContentActionsMenu;
use Ibexa\Behat\Browser\Element\Action\MouseOverAndClick;
use Ibexa\Behat\Browser\Element\Criterion\ChildElementTextCriterion;
use Ibexa\Behat\Browser\Element\Criterion\ElementTextCriterion;
use Ibexa\Behat\Browser\Element\ElementInterface;
use Ibexa\Behat\Browser\Exception\TimeoutException;
use Ibexa\Behat\Browser\Locator\VisibleCSSLocator;
use Ibexa\Behat\Browser\Locator\XPathLocator;
use Ibexa\Behat\Browser\Page\Page;
use Ibexa\Behat\Browser\Routing\Router;
use PHPUnit\Framework\Assert;

class AdminUpdateItemPage extends Page
{
    /** @var ContentActionsMenu */
    protected $contentActionsMenu;

    public function __construct(
        Session $session,
        Router $router,
        ContentActionsMenu $contentActionsMenu
    ) {
        parent::__construct($session, $router);
        $this->contentActionsMenu = $contentActionsMenu;
    }

    public function getFieldValue($label)
    {
        return $this->getField($label)->getValue();
    }

    protected function getRoute(): string
    {
        throw new \Exception('Update Page cannot be opened on its own!');
    }

    public function switchToTab(string $tabName): void
    {
        $this->getHTMLPage()->findAll($this->getLocator('tab'))->getByCriterion(new ElementTextCriterion($tabName))->click();
    }

    public function getName(): string
    {
        return 'Admin item update';
    }

    public function fillFieldWithValue(
        string $fieldName,
        $value
    ): void {
        $field = $this->getField($fieldName);
        $fieldType = $field->getAttribute('type');

        $this->getHTMLPage()->setTimeout(3)->waitUntil(static function () use ($field, $fieldType, $value): bool {
            $field->setValue($value);

            if ($fieldType === 'radio') {
                return $field->getValue() === $field->getAttribute('value');
            }

            return $fieldType !== 'text' || $value === $field->getValue();
        }, sprintf('Failed to set correct value in input field. Expected: %s. Actual: %s', $value, $field->getValue()));
    }

    public function pressEnterInField(string $fieldName): void
    {
        $field = $this->getField($fieldName);

        // WebDriver sends "\n" as the Enter key
        $field->setValue($field->getValue() . "\n");
    }

    public function clickButton(string $label): void
    {
        $button = $this->getHTMLPage()
            ->findAll($this->getLocator('button'))
            ->getByCriterion(new ElementTextCriterion($label));

        // The click is retried, because the button can be temporarily obscured
        // by elements which are still being repositioned after the last interaction.
        try {
            $this->getHTMLPage()->setTimeout(3)->waitUntil(static function () use ($button): bool {
                $button->find(new VisibleCSSLocator('label', 'span'))->execute(new MouseOverAndClick());

                return true;
            }, sprintf('Button "%s" could not be clicked.', $label));
        } catch (TimeoutException $exception) {
            $messages = [$exception->getMessage()];
            for ($cause = $exception->getPrevious(); $cause !== null; $cause = $cause->getPrevious()) {
                $messages[] = sprintf('Caused by %s: %s', get_class($cause), $cause->getMessage());
            }

            throw new TimeoutException(implode(' ', $messages), 0, $exception);
        }
    }

    public function verifyIsLoaded(): void
    {
        $this->contentActionsMenu->verifyIsLoaded();
        Assert::assertTrue($this->getHTMLPage()->find($this->getLocator('formElement'))->isVisible());
    }

    protected function specifyLocators(): array
    {
        return [
            new VisibleCSSLocator('formElement', '.ibexa-main-container '),
            new VisibleCSSLocator('closeButton', '.ibexa-content-edit-container__close'),
            new VisibleCSSLocator('button', '.container button'),
            new VisibleCSSLocator('tab', '.ibexa-anchor-navigation-menu__sections-item'),
            new VisibleCSSLocator('fieldInput', 'input,textarea'),
        ];
    }

    private function getField(string $fieldName): ElementInterface
    {
        return $this->getHTMLPage()
            ->findAll(new XPathLocator('input', '//label/..'))
            ->getByCriterion(new ChildElementTextCriterion(new VisibleCSSLocator('input', 'label'), $fieldName))
            ->find($this->getLocator('fieldInput'));
    }
}
