<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Form\Type\Content\Draft;

use Ibexa\AdminUi\Form\Type\Event\ContentCreateContentTypeChoiceLoaderEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Offers the "Content" content type group only in one location, once a test asks it to.
 */
final class ContentGroupOfferingSubscriber implements EventSubscriberInterface
{
    private ?int $offeringLocationId = null;

    public static function getSubscribedEvents(): array
    {
        return [
            ContentCreateContentTypeChoiceLoaderEvent::RESOLVE_CONTENT_TYPES => 'removeContentGroupOutsideOfferingLocation',
        ];
    }

    public function offerContentGroupOnlyIn(int $locationId): void
    {
        $this->offeringLocationId = $locationId;
    }

    public function removeContentGroupOutsideOfferingLocation(ContentCreateContentTypeChoiceLoaderEvent $event): void
    {
        if ($this->offeringLocationId === null) {
            return;
        }

        if ($event->getTargetLocation()?->id !== $this->offeringLocationId) {
            $event->removeContentTypeGroup('Content');
        }
    }
}
