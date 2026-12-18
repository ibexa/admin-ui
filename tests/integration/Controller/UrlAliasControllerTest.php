<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\AdminUi\Controller;

use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\URLAliasService;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\URLAlias;
use Ibexa\Contracts\Test\Rest\WebTestCase;

/**
 * @covers \Ibexa\Bundle\AdminUi\Controller\UrlAliasController::removeAction
 */
final class UrlAliasControllerTest extends WebTestCase
{
    /**
     * Language outside the prioritized languages configured for the test SiteAccess
     * (see tests/integration/Resources/ibexa.yaml).
     */
    private const NON_PRIORITIZED_LANGUAGE_CODE = 'nor-NO';

    private const LOCATION_ID = 2;

    /**
     * Regression test for IBX-11423: a custom URL alias created in a language which is not
     * in the prioritized languages list must be removable.
     */
    public function testRemoveCustomUrlAliasInNonPrioritizedLanguage(): void
    {
        $ibexaTestCore = $this->getIbexaTestCore();
        $ibexaTestCore->setAdministratorUser();

        $this->ensureLanguageExists(self::NON_PRIORITIZED_LANGUAGE_CODE, 'Norwegian');

        $location = $ibexaTestCore->getLocationService()->loadLocation(self::LOCATION_ID);
        $urlAlias = $this->getURLAliasService()->createUrlAlias(
            $location,
            '/ibx-11423/norwegian-custom-alias',
            self::NON_PRIORITIZED_LANGUAGE_CODE,
            false,
            false
        );

        self::assertContains(
            $urlAlias->id,
            $this->getCustomAliasIds($location),
            'Sanity check: the custom URL alias should exist before removal.'
        );

        $this->client->request('POST', '/url-alias/remove', [
            'custom_url_remove' => [
                'location' => (string)$location->id,
                'url_aliases' => [$urlAlias->id => '1'],
                'remove' => '',
            ],
        ]);

        self::assertResponseRedirects();
        self::assertNotContains(
            $urlAlias->id,
            $this->getCustomAliasIds($location),
            'The custom URL alias in a non-prioritized language should have been removed.'
        );
    }

    /**
     * Lists custom aliases in all languages, regardless of the prioritized languages.
     *
     * @return list<string>
     */
    private function getCustomAliasIds(Location $location): array
    {
        $aliases = $this->getURLAliasService()->listLocationAliases($location, true, null, true);

        return array_values(array_map(
            static fn (URLAlias $alias): string => $alias->id,
            is_array($aliases) ? $aliases : iterator_to_array($aliases)
        ));
    }

    private function ensureLanguageExists(
        string $languageCode,
        string $name
    ): void {
        $languageService = $this->getIbexaTestCore()->getLanguageService();

        try {
            $languageService->loadLanguage($languageCode);
        } catch (NotFoundException $e) {
            $languageCreateStruct = $languageService->newLanguageCreateStruct();
            $languageCreateStruct->languageCode = $languageCode;
            $languageCreateStruct->name = $name;

            $languageService->createLanguage($languageCreateStruct);
        }
    }

    private function getURLAliasService(): URLAliasService
    {
        return $this->getIbexaTestCore()->getServiceByClassName(URLAliasService::class);
    }
}
