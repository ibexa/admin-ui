<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Behat\Component;

use Ibexa\Behat\Browser\Component\Component;
use Ibexa\Behat\Browser\Locator\VisibleCSSLocator;

final class Pagination extends Component
{
    public function isNextButtonActive(): bool
    {
        return $this->getHTMLPage()->setTimeout(0)->findAll($this->getLocator('nextButton'))->any();
    }

    public function clickNextButton(): void
    {
        $currentPage = (int) $this->getHTMLPage()->find($this->getLocator('currentPage'))->getText();
        // scroll to the bottom to avoid "Go to top" button
        $this->getHTMLPage()->executeJavaScript(
            <<<'JS'
                document.querySelector('.ibexa-back-to-top-scroll-container') && document.querySelector('.ibexa-back-to-top-scroll-container').scrollTo(0, document.querySelector('.ibexa-back-to-top-scroll-container').scrollHeight);
            JS
        );

        $this->getHTMLPage()
            ->setTimeout(3)
            ->findAll(new VisibleCSSLocator('backToTopBtn', '.ibexa-back-to-top__btn--visible'));
        $nextButton = $this->getLocator('nextButton');
        $this->getHTMLPage()->setTimeout(3)->find($nextButton);
        // "Ask AI" can cover the button at the bottom of the page, so a native click gets intercepted
        $this->getHTMLPage()->executeJavaScript(sprintf("document.querySelector('%s').click();", $nextButton->getSelector()));
        $this->getHTMLPage()->setTimeout(10)->waitUntil(function () use ($currentPage): bool {
            $activePge = (int) $this->getHTMLPage()->find($this->getLocator('currentPage'))->getText();

            return $activePge === $currentPage + 1;
        }, 'Next page in pagination was not reloaded in time.');
    }

    public function verifyIsLoaded(): void
    {
        $this->getHTMLPage()->find($this->getLocator('currentPage'))->assert()->isVisible();
    }

    protected function specifyLocators(): array
    {
        return [
            new VisibleCSSLocator('nextButton', '.pagination .page-item.next:not(.disabled) .page-link'),
            new VisibleCSSLocator('currentPage', '.pagination .page-item.active'),
        ];
    }
}
