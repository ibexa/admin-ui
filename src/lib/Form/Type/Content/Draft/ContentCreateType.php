<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\AdminUi\Form\Type\Content\Draft;

use Ibexa\AdminUi\Exception\InvalidArgumentException;
use Ibexa\AdminUi\Form\Data\Content\Draft\ContentCreateData;
use Ibexa\AdminUi\Form\Type\ChoiceList\Loader\ContentCreateContentTypeChoiceLoader;
use Ibexa\AdminUi\Form\Type\ChoiceList\Loader\ContentCreateLanguageChoiceLoader;
use Ibexa\AdminUi\Form\Type\Content\LocationType;
use Ibexa\AdminUi\Form\Type\ContentType\ContentTypeChoiceType;
use Ibexa\AdminUi\Form\Type\Language\LanguageChoiceType;
use Ibexa\AdminUi\Permission\LookupLimitationsTransformer;
use Ibexa\Contracts\AdminUi\Permission\PermissionCheckerInterface;
use Ibexa\Contracts\Core\Repository\Exceptions\BadStateException;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\Repository\LanguageService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\User\Limitation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\ChoiceList\Loader\ChoiceLoaderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ContentCreateType extends AbstractType
{
    /** @var LanguageService */
    protected $languageService;

    private ContentCreateContentTypeChoiceLoader $contentCreateContentTypeChoiceLoader;

    /** @var ChoiceLoaderInterface */
    private $languageChoiceLoader;

    /** @var LookupLimitationsTransformer */
    private $lookupLimitationsTransformer;

    /** @var PermissionCheckerInterface */
    private $permissionChecker;

    private LocationService $locationService;

    /**
     * @param LanguageService $languageService
     * @param ChoiceLoaderInterface $languageChoiceLoader
     * @param PermissionCheckerInterface $permissionChecker
     * @param LookupLimitationsTransformer $lookupLimitationsTransformer
     */
    public function __construct(
        LanguageService $languageService,
        ContentCreateContentTypeChoiceLoader $contentCreateContentTypeChoiceLoader,
        ChoiceLoaderInterface $languageChoiceLoader,
        PermissionCheckerInterface $permissionChecker,
        LookupLimitationsTransformer $lookupLimitationsTransformer,
        LocationService $locationService
    ) {
        $this->languageService = $languageService;
        $this->contentCreateContentTypeChoiceLoader = $contentCreateContentTypeChoiceLoader;
        $this->languageChoiceLoader = $languageChoiceLoader;
        $this->permissionChecker = $permissionChecker;
        $this->lookupLimitationsTransformer = $lookupLimitationsTransformer;
        $this->locationService = $locationService;
    }

    /**
     * @param FormBuilderInterface $builder
     * @param array $options
     *
     * @throws InvalidArgumentException
     * @throws BadStateException
     * @throws \Ibexa\Contracts\Core\Repository\Exceptions\InvalidArgumentException
     * @throws NotFoundException
     */
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ) {
        $restrictedContentTypesIds = [];
        $restrictedLanguageCodes = [];

        /** @var ContentCreateData $contentCreateData */
        $contentCreateData = $options['data'];
        if ($location = $contentCreateData->getParentLocation()) {
            $limitationsValues = $this->getLimitationValuesForLocation($location);
            $restrictedContentTypesIds = $limitationsValues[Limitation::CONTENTTYPE];
            $restrictedLanguageCodes = $limitationsValues[Limitation::LANGUAGE];
        }

        $contentTypeOptions = $this->getContentTypeOptions($location, $restrictedContentTypesIds);
        $languageOptions = $this->getLanguageOptions($restrictedLanguageCodes);

        $builder
            ->add(
                'content_type',
                ContentTypeChoiceType::class,
                $contentTypeOptions
            )
            ->add(
                'parent_location',
                LocationType::class,
                ['label' => false]
            )
            ->add(
                'language',
                LanguageChoiceType::class,
                $languageOptions
            )
            ->add(
                'create',
                SubmitType::class,
                [
                    'label' => /** @Desc("Create") */
                        'content_draft_create_type.create',
                ]
            );

        if ($location === null) {
            $builder->addEventListener(
                FormEvents::PRE_SUBMIT,
                function (FormEvent $event) use ($contentTypeOptions, $languageOptions): void {
                    $this->rebuildChoicesForSubmittedLocation(
                        $event,
                        $contentTypeOptions['choice_loader'],
                        $languageOptions['choice_loader']
                    );
                }
            );
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver
            ->setDefaults([
                'data_class' => ContentCreateData::class,
                'translation_domain' => 'forms',
            ]);
    }

    /**
     * Rebuilds the content type and language choices for the submitted parent location.
     *
     * @throws InvalidArgumentException
     * @throws BadStateException
     * @throws \Ibexa\Contracts\Core\Repository\Exceptions\InvalidArgumentException
     * @throws NotFoundException
     */
    private function rebuildChoicesForSubmittedLocation(
        FormEvent $event,
        ContentCreateContentTypeChoiceLoader $contentTypeChoiceLoader,
        ContentCreateLanguageChoiceLoader $languageChoiceLoader
    ): void {
        $data = $event->getData();
        if (!is_array($data) || !is_numeric($data['parent_location'] ?? null)) {
            return;
        }

        try {
            $location = $this->locationService->loadLocation((int)$data['parent_location']);
        } catch (NotFoundException | UnauthorizedException $e) {
            return;
        }

        $form = $event->getForm();
        $limitationsValues = $this->getLimitationValuesForLocation($location);

        if ($this->isFieldBuiltWith($form, 'content_type', $contentTypeChoiceLoader)) {
            $form->add(
                'content_type',
                ContentTypeChoiceType::class,
                $this->getContentTypeOptions($location, $limitationsValues[Limitation::CONTENTTYPE])
            );
        }

        if ($this->isFieldBuiltWith($form, 'language', $languageChoiceLoader)) {
            $form->add(
                'language',
                LanguageChoiceType::class,
                $this->getLanguageOptions($limitationsValues[Limitation::LANGUAGE])
            );
        }
    }

    /**
     * Tells whether a field still uses the choice loader this type built it with, and not a field of a type extending this one.
     *
     * @param FormInterface<ContentCreateData> $form
     */
    private function isFieldBuiltWith(
        FormInterface $form,
        string $name,
        ChoiceLoaderInterface $choiceLoader
    ): bool {
        return $form->has($name) && $form->get($name)->getConfig()->getOption('choice_loader') === $choiceLoader;
    }

    /**
     * @param array<int> $restrictedContentTypeIds
     *
     * @return array{label: false, multiple: false, expanded: true, choice_loader: ContentCreateContentTypeChoiceLoader}
     */
    private function getContentTypeOptions(
        ?Location $location,
        array $restrictedContentTypeIds
    ): array {
        return [
            'label' => false,
            'multiple' => false,
            'expanded' => true,
            'choice_loader' => $this->contentCreateContentTypeChoiceLoader
                ->setTargetLocation($location)
                ->setRestrictedContentTypeIds($restrictedContentTypeIds),
        ];
    }

    /**
     * @param array<string> $restrictedLanguageCodes
     *
     * @return array{label: false, multiple: false, expanded: false, choice_loader: ContentCreateLanguageChoiceLoader}
     */
    private function getLanguageOptions(array $restrictedLanguageCodes): array
    {
        return [
            'label' => false,
            'multiple' => false,
            'expanded' => false,
            'choice_loader' => new ContentCreateLanguageChoiceLoader($this->languageChoiceLoader, $restrictedLanguageCodes),
        ];
    }

    /**
     * @param Location $location
     *
     * @return array
     *
     * @throws InvalidArgumentException
     * @throws BadStateException
     * @throws \Ibexa\Contracts\Core\Repository\Exceptions\InvalidArgumentException
     * @throws NotFoundException
     */
    private function getLimitationValuesForLocation(Location $location): array
    {
        $lookupLimitationsResult = $this->permissionChecker->getContentCreateLimitations($location);

        return $this->lookupLimitationsTransformer->getGroupedLimitationValues(
            $lookupLimitationsResult,
            [Limitation::CONTENTTYPE, Limitation::LANGUAGE]
        );
    }
}

class_alias(ContentCreateType::class, 'EzSystems\EzPlatformAdminUi\Form\Type\Content\Draft\ContentCreateType');
