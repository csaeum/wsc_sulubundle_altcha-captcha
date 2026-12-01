<?php

/*
 * This file is part of WSC Sulu Form Altcha Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

declare(strict_types=1);

namespace WSC\SuluFormAltchaBundle\Dynamic;

use Sulu\Bundle\FormBundle\Dynamic\FormFieldTypeConfiguration;
use Sulu\Bundle\FormBundle\Dynamic\FormFieldTypeInterface;
use Sulu\Bundle\FormBundle\Entity\FormField;
use Symfony\Component\Form\FormBuilderInterface;
use WSC\SuluFormAltchaBundle\Form\Type\AltchaType;
use WSC\SuluFormAltchaBundle\Validator\AltchaValid;

/**
 * Der Feldtyp "Altcha" im Sulu-Formular-Builder.
 */
final class AltchaFieldType implements FormFieldTypeInterface
{
    public function getConfiguration(): FormFieldTypeConfiguration
    {
        return new FormFieldTypeConfiguration(
            'wsc_altcha.type',
            \dirname(__DIR__, 2) . '/config/form-fields/field_altcha.xml',
            'special',
        );
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     * @param array<string, mixed> $options
     */
    public function build(FormBuilderInterface $builder, FormField $field, string $locale, array $options): void
    {
        // The captcha is never stored or mailed and is always checked, whatever the field settings say.
        $options['mapped'] = false;
        $options['required'] = false;
        // Replaces the NotBlank constraint of SuluFormBundle to avoid two messages for one problem.
        $translation = $field->getTranslation($locale);
        $options['constraints'] = [new AltchaValid(
            attempts: $this->integerOption($translation?->getOption('rate_limit_attempts')),
            minutes: $this->integerOption($translation?->getOption('rate_limit_minutes')),
            // Independent of the locale: all languages of a form share one counter.
            scope: (string) ($field->getId() ?? $field->getKey()),
        )];

        $builder->add($field->getKey(), AltchaType::class, $options);
    }

    /**
     * Leere oder ungültige Eingaben aus dem Admin bedeuten "Standard der Konfiguration".
     */
    private function integerOption(mixed $value): ?int
    {
        return \is_numeric($value) ? (int) $value : null;
    }

    public function getDefaultValue(FormField $field, string $locale): mixed
    {
        return null;
    }
}
