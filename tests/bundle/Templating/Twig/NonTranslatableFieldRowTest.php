<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\AdminUi\Templating\Twig;

use Ibexa\Contracts\ContentForms\Data\Content\FieldData;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bridge\Twig\Form\TwigRendererEngine;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Renders a field row of the content edit form and checks the markup the JavaScript validators
 * (fieldType/base/base-field.js) rely on to explain errors of non-translatable fields.
 *
 * @coversNothing
 */
final class NonTranslatableFieldRowTest extends TestCase
{
    private const FORM_THEME = '@ibexadesign/content/form_fields.html.twig';
    private const MAIN_LANGUAGE_CODE = 'eng-GB';
    private const TRANSLATION_LANGUAGE_CODE = 'fre-FR';
    private const FIELD_LABEL = 'Product code';

    private FormRenderer $formRenderer;

    protected function setUp(): void
    {
        $projectDir = dirname(__DIR__, 4);
        $loader = new FilesystemLoader($projectDir . '/vendor/symfony/twig-bridge/Resources/views/Form');
        $loader->addPath($projectDir . '/src/bundle/Resources/views/themes/admin', 'ibexadesign');

        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new FormExtension());
        $twig->addFilter(new TwigFilter('desc', static fn (string $message): string => $message));
        // The theme also defines rows of other field types; their helpers only have to compile here.
        $twig->registerUndefinedFunctionCallback(
            static fn (string $name): TwigFunction => new TwigFunction($name, static fn (): string => '')
        );
        $twig->registerUndefinedFilterCallback(
            static fn (string $name): TwigFilter => new TwigFilter($name, static fn (): string => '')
        );

        $this->formRenderer = new FormRenderer(new TwigRendererEngine([self::FORM_THEME], $twig));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            FormRenderer::class => fn (): FormRenderer => $this->formRenderer,
        ]));
    }

    public function testNonTranslatableFieldInTranslationExposesMainLanguage(): void
    {
        $row = $this->renderFieldRow(false, self::TRANSLATION_LANGUAGE_CODE);

        self::assertCount(1, $row->filter('.ibexa-field-edit--nontranslatable'));
        self::assertSame(self::MAIN_LANGUAGE_CODE, $row->attr('data-main-language-code'));
        self::assertSame(self::FIELD_LABEL, trim($row->filter('.ibexa-field-edit__label')->text()));
        self::assertSame('readonly', $row->filter('input')->attr('readonly'));
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function provideEditableFields(): iterable
    {
        yield 'translatable field in a translation' => [true, self::TRANSLATION_LANGUAGE_CODE];
        yield 'translatable field in the main language' => [true, self::MAIN_LANGUAGE_CODE];
        yield 'non-translatable field in the main language' => [false, self::MAIN_LANGUAGE_CODE];
    }

    /**
     * @dataProvider provideEditableFields
     */
    public function testEditableFieldIsNotMarkedAsNonTranslatable(
        bool $isTranslatable,
        string $languageCode
    ): void {
        $row = $this->renderFieldRow($isTranslatable, $languageCode);

        self::assertCount(1, $row->filter('.ibexa-field-edit'));
        self::assertCount(0, $row->filter('.ibexa-field-edit--nontranslatable'));
        self::assertNull($row->attr('data-main-language-code'));
        self::assertNull($row->filter('input')->attr('readonly'));
    }

    public function testCustomWrapperAttributesAreKept(): void
    {
        $row = $this->renderFieldRow(false, self::TRANSLATION_LANGUAGE_CODE, [
            'wrapper_attr' => ['class' => 'custom-class', 'data-template' => 'custom-template'],
        ]);

        self::assertCount(1, $row->filter('.custom-class.ibexa-field-edit--nontranslatable'));
        self::assertSame('custom-template', $row->attr('data-template'));
        self::assertSame(self::MAIN_LANGUAGE_CODE, $row->attr('data-main-language-code'));
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function renderFieldRow(
        bool $isTranslatable,
        string $languageCode,
        array $variables = []
    ): Crawler {
        $html = $this->formRenderer->searchAndRenderBlock(
            $this->createValueView($isTranslatable, $languageCode),
            'row',
            $variables
        );

        return (new Crawler($html))->filter('body > div');
    }

    /**
     * Mirrors the structure of the content edit form: content > fieldsData > field > value.
     */
    private function createValueView(
        bool $isTranslatable,
        string $languageCode
    ): FormView {
        $builder = Forms::createFormFactory()->createNamedBuilder('content');
        $field = $builder->create('field', FormType::class);
        $field->add('value', TextType::class, ['label' => self::FIELD_LABEL]);
        $builder->add($builder->create('fieldsData', FormType::class)->add($field));

        $fieldView = $builder->getForm()->createView()->children['fieldsData']->children['field'];
        // Set by \Ibexa\ContentForms\Form\Type\Content\ContentFieldType
        $fieldView->vars['languageCode'] = $languageCode;
        $fieldView->vars['mainLanguageCode'] = self::MAIN_LANGUAGE_CODE;
        $fieldView->vars['value'] = new FieldData([
            'fieldDefinition' => new FieldDefinition([
                'fieldTypeIdentifier' => 'ezstring',
                'isTranslatable' => $isTranslatable,
                'descriptions' => [],
            ]),
        ]);

        return $fieldView->children['value'];
    }
}
