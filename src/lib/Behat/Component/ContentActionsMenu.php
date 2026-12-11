<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Behat\Component;

use Facebook\WebDriver\Exception\ElementClickInterceptedException;
use Ibexa\Behat\Browser\Component\Component;
use Ibexa\Behat\Browser\Element\Action\MouseOverAndClick;
use Ibexa\Behat\Browser\Element\Condition\ElementHasTextCondition;
use Ibexa\Behat\Browser\Element\Criterion\ElementTextCriterion;
use Ibexa\Behat\Browser\Exception\ElementNotFoundException;
use Ibexa\Behat\Browser\Exception\TimeoutException;
use Ibexa\Behat\Browser\Locator\VisibleCSSLocator;

final class ContentActionsMenu extends Component
{
    public function clickButton(
        string $buttonName,
        ?string $groupName = null
    ): void {
        if ($groupName === null) {
            $this->clickStandaloneButton($buttonName);

            return;
        }

        $this->clickButtonInGroup($groupName, $buttonName);
    }

    private function clickStandaloneButton(string $buttonName): void
    {
        $buttons = $this->getHTMLPage()
            ->findAll($this->getLocator('menuButton'))
            ->filterBy(new ElementTextCriterion($buttonName));

        if ($buttons->any()) {
            $buttons->single()->execute(new MouseOverAndClick());

            return;
        }

        try {
            $this->getHTMLPage()->find($this->getLocator('moreButton'))->click();
            $this->getHTMLPage()
                ->findAll($this->getLocator('expandedMenuButton'))
                ->getByCriterion(new ElementTextCriterion($buttonName))->click();
        } catch (ElementClickInterceptedException | ElementNotFoundException | TimeoutException $exception) {
            try {
                $this->getHTMLPage()
                    ->setTimeout(5)
                    ->waitUntilCondition(
                        new ElementHasTextCondition($this->getHTMLPage(), $this->getLocator('menuButton'), $buttonName)
                    );
            } catch (TimeoutException $timeoutException) {
                throw $exception;
            }

            $this->getHTMLPage()
                ->findAll($this->getLocator('menuButton'))
                ->filterBy(new ElementTextCriterion($buttonName))
                ->single()
                ->execute(new MouseOverAndClick());
        }
    }

    private function clickButtonInGroup(
        string $groupName,
        string $buttonName
    ): void {
        $group = $this->getHTMLPage()
            ->findAll($this->getLocator('splitButton'))
            ->filterBy(new ElementTextCriterion($groupName));

        if ($group->any()) {
            $group->single()->find($this->getLocator('toggle'))->click();

            $this->getHTMLPage()->findAll($this->getLocator('button'))
                ->getByCriterion(new ElementTextCriterion($buttonName))
                ->click();

            return;
        }

        $this->getHTMLPage()->find($this->getLocator('moreButton'))->click();
        $this->getHTMLPage()
            ->findAll($this->getLocator('expandedMenuButton'))
            ->getByCriterion(new ElementTextCriterion($groupName))
            ->mouseOver();

        $this->getHTMLPage()
            ->findAll($this->getLocator('menuButton'))
            ->getByCriterion(new ElementTextCriterion($buttonName))
            ->click();
    }

    public function isButtonActive(string $buttonName): bool
    {
        $moreButton = $this->getHTMLPage()->findAll($this->getLocator('moreButton'));
        if ($moreButton->any()) {
            $moreButton->single()->click();
        }

        return !$this
            ->getHTMLPage()
            ->findAll($this->getLocator('menuButton'))
            ->getByCriterion(new ElementTextCriterion($buttonName))
            ->hasAttribute('disabled');
    }

    public function isButtonVisible(string $buttonName): bool
    {
        $this->showMoreButtonsIfNeeded();

        return $this->getHTMLPage()
            ->findAll($this->getLocator('menuButton'))
            ->filterBy(new ElementTextCriterion($buttonName))
            ->any();
    }

    private function showMoreButtonsIfNeeded(): void
    {
        $moreButton = $this->getHTMLPage()->findAll($this->getLocator('moreButton'));
        if ($moreButton->any()) {
            $moreButton->single()->click();
        }
    }

    public function verifyIsLoaded(): void
    {
        $this->getHTMLPage()
            ->setTimeout(5)
            ->find($this->getLocator('menuButton'))
            ->assert()->isVisible();
    }

    protected function specifyLocators(): array
    {
        return [
            new VisibleCSSLocator('label', '.ibexa-btn__label'),
            new VisibleCSSLocator('menuButton', '.ibexa-context-menu .ibexa-btn'),
            new VisibleCSSLocator('button', '.ibexa-popup-menu__item-content'),
            new VisibleCSSLocator('toggle', '.ibexa-split-btn__toggle-btn '),
            new VisibleCSSLocator('splitButton', '.ibexa-split-btn'),
            new VisibleCSSLocator('moreButton', '.ibexa-context-menu__item--more'),
            new VisibleCSSLocator('expandedMenuButton', '.ibexa-popup-menu .ibexa-multilevel-popup-menu__item-content'),
        ];
    }
}
