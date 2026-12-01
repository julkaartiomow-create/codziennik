<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Habit;
use App\Entity\HabitSchedule;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class HabitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nazwa nawyku'])
            ->add('description', TextareaType::class, ['label' => 'Opis', 'required' => false])
            ->add('category', EntityType::class, [
                'class' => Category::class, 'choices' => $options['categories'],
                'choice_label' => 'name', 'placeholder' => 'Bez kategorii',
                'required' => false, 'label' => 'Kategoria',
            ])
            ->add('startDate', DateType::class, ['label' => 'Data rozpoczęcia', 'widget' => 'single_text'])
            ->add('endDate', DateType::class, ['label' => 'Data zakończenia (opcjonalnie)', 'widget' => 'single_text', 'required' => false])
            ->add('frequency', ChoiceType::class, [
                'mapped' => false, 'label' => 'Częstotliwość',
                'choices' => ['Codziennie' => HabitSchedule::DAILY, 'Wybrane dni tygodnia' => HabitSchedule::SELECTED_DAYS, 'Kilka razy w tygodniu' => HabitSchedule::WEEKLY_COUNT],
                'data' => $options['frequency'],
            ])
            ->add('days', ChoiceType::class, [
                'mapped' => false, 'label' => 'Dni tygodnia', 'multiple' => true, 'expanded' => true,
                'required' => false, 'choices' => ['Poniedziałek' => 'monday', 'Wtorek' => 'tuesday', 'Środa' => 'wednesday', 'Czwartek' => 'thursday', 'Piątek' => 'friday', 'Sobota' => 'saturday', 'Niedziela' => 'sunday'],
                'data' => $options['days'],
            ])
            ->add('weeklyTarget', IntegerType::class, [
                'mapped' => false, 'label' => 'Liczba razy w tygodniu', 'required' => false,
                'data' => $options['weekly_target'],
                'constraints' => [new Assert\Range(min: 1, max: 7)],
            ])
            ->add('color', TextType::class, ['label' => 'Kolor', 'required' => false, 'attr' => ['type' => 'color']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Habit::class,
            'categories' => [],
            'frequency' => HabitSchedule::DAILY,
            'days' => [],
            'weekly_target' => null,
        ]);
    }
}
