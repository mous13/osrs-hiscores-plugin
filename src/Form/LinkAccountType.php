<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Form;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class LinkAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'label' => 'osrs.accounts.form.username',
                'constraints' => [
                    new NotBlank(),
                    new Length(max: 12),
                    new Regex('/^[a-zA-Z0-9 _-]+$/'),
                ],
            ])
            ->add('gameMode', EnumType::class, [
                'class' => GameMode::class,
                'label' => 'osrs.accounts.form.game_mode',
                'choice_label' => static fn (GameMode $gameMode) => $gameMode->getTranslationKey(),
            ]);
    }
}
