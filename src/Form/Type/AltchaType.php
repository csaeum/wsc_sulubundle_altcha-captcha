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

namespace WSC\SuluFormAltchaBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use WSC\SuluFormAltchaBundle\Validator\AltchaValid;

/**
 * Nimmt den Payload des Altcha-Widgets entgegen. Gerendert wird das Feld über
 * den Block "altcha_row" aus dem mitgelieferten Form-Theme.
 *
 * @extends AbstractType<mixed>
 */
final class AltchaType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'required' => false,
            // HiddenType would move errors to the form root, away from the widget.
            'error_bubbling' => false,
            'constraints' => [new AltchaValid()],
        ]);
    }

    public function getParent(): string
    {
        return HiddenType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'altcha';
    }
}
