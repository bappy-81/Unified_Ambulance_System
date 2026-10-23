<?php

namespace App\Enums;

enum AmbulanceType: string
{
    case BasicLifeSupport = 'Basic Life Support (BLS)';
    case AdvancedLifeSupport = 'Advanced Life Support (ALS)';
    case Icu = 'ICU Ambulance';
    case Ac = 'AC Ambulance';
    case Freezer = 'Freezer Ambulance';
    case Air = 'Air Ambulance';
    case Neonatal = 'Neonatal Ambulance';
    case Cardiac = 'Cardiac Ambulance';
    case Hearse = 'Hearse / Dead Body Ambulance';
    case Boat = 'Boat Ambulance';

    public function description(): string
    {
        return match ($this) {
            self::BasicLifeSupport => 'সাধারণ রোগী পরিবহন ও প্রাথমিক চিকিৎসার জন্য।',
            self::AdvancedLifeSupport => 'গুরুতর রোগীর জন্য; উন্নত চিকিৎসা সরঞ্জাম ও প্রশিক্ষিত কর্মী থাকতে পারে।',
            self::Icu => 'সংকটাপন্ন রোগীকে লাইফ সাপোর্ট ও নিবিড় পর্যবেক্ষণের মাধ্যমে স্থানান্তরের জন্য।',
            self::Ac => 'শীতাতপ নিয়ন্ত্রিত অ্যাম্বুলেন্স; রোগী পরিবহনে আরামদায়ক পরিবেশ দেয়।',
            self::Freezer => 'মৃতদেহ সংরক্ষণ ও পরিবহনের জন্য বিশেষ শীতলীকরণ ব্যবস্থা থাকে।',
            self::Air => 'হেলিকপ্টার বা বিমানে জরুরি রোগী পরিবহনের জন্য।',
            self::Neonatal => 'নবজাতক শিশুর জরুরি পরিবহনের জন্য; ইনকিউবেটর ও বিশেষ সরঞ্জাম থাকতে পারে।',
            self::Cardiac => 'হৃদ্‌রোগীর জরুরি পরিবহনের জন্য; ECG ও অন্যান্য হৃদ্‌যন্ত্র পর্যবেক্ষণ সরঞ্জাম থাকতে পারে।',
            self::Hearse => 'মৃতদেহ এক স্থান থেকে অন্য স্থানে নেওয়ার জন্য।',
            self::Boat => 'নদী বা দুর্গম জলপথে রোগী পরিবহনের জন্য।',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
