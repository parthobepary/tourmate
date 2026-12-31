<?php

namespace App\Support;

/**
 * The 64 districts of Bangladesh: the English name, which is what is
 * stored, and the Bangla one.
 */
final class Districts
{
    /**
     * @var array<string, string>
     */
    public const NAMES = [
        'Dhaka' => 'ঢাকা',
        'Faridpur' => 'ফরিদপুর',
        'Gazipur' => 'গাজীপুর',
        'Gopalganj' => 'গোপালগঞ্জ',
        'Kishoreganj' => 'কিশোরগঞ্জ',
        'Madaripur' => 'মাদারীপুর',
        'Manikganj' => 'মানিকগঞ্জ',
        'Munshiganj' => 'মুন্সিগঞ্জ',
        'Narayanganj' => 'নারায়ণগঞ্জ',
        'Narsingdi' => 'নরসিংদী',
        'Rajbari' => 'রাজবাড়ী',
        'Shariatpur' => 'শরীয়তপুর',
        'Tangail' => 'টাঙ্গাইল',
        'Bandarban' => 'বান্দরবান',
        'Brahmanbaria' => 'ব্রাহ্মণবাড়িয়া',
        'Chandpur' => 'চাঁদপুর',
        'Chattogram' => 'চট্টগ্রাম',
        'Cumilla' => 'কুমিল্লা',
        'Cox\'s Bazar' => 'কক্সবাজার',
        'Feni' => 'ফেনী',
        'Khagrachhari' => 'খাগড়াছড়ি',
        'Lakshmipur' => 'লক্ষ্মীপুর',
        'Noakhali' => 'নোয়াখালী',
        'Rangamati' => 'রাঙ্গামাটি',
        'Bogura' => 'বগুড়া',
        'Joypurhat' => 'জয়পুরহাট',
        'Naogaon' => 'নওগাঁ',
        'Natore' => 'নাটোর',
        'Chapainawabganj' => 'চাঁপাইনবাবগঞ্জ',
        'Pabna' => 'পাবনা',
        'Rajshahi' => 'রাজশাহী',
        'Sirajganj' => 'সিরাজগঞ্জ',
        'Bagerhat' => 'বাগেরহাট',
        'Chuadanga' => 'চুয়াডাঙ্গা',
        'Jashore' => 'যশোর',
        'Jhenaidah' => 'ঝিনাইদহ',
        'Khulna' => 'খুলনা',
        'Kushtia' => 'কুষ্টিয়া',
        'Magura' => 'মাগুরা',
        'Meherpur' => 'মেহেরপুর',
        'Narail' => 'নড়াইল',
        'Satkhira' => 'সাতক্ষীরা',
        'Barguna' => 'বরগুনা',
        'Barishal' => 'বরিশাল',
        'Bhola' => 'ভোলা',
        'Jhalokati' => 'ঝালকাঠি',
        'Patuakhali' => 'পটুয়াখালী',
        'Pirojpur' => 'পিরোজপুর',
        'Habiganj' => 'হবিগঞ্জ',
        'Moulvibazar' => 'মৌলভীবাজার',
        'Sunamganj' => 'সুনামগঞ্জ',
        'Sylhet' => 'সিলেট',
        'Dinajpur' => 'দিনাজপুর',
        'Gaibandha' => 'গাইবান্ধা',
        'Kurigram' => 'কুড়িগ্রাম',
        'Lalmonirhat' => 'লালমনিরহাট',
        'Nilphamari' => 'নীলফামারী',
        'Panchagarh' => 'পঞ্চগড়',
        'Rangpur' => 'রংপুর',
        'Thakurgaon' => 'ঠাকুরগাঁও',
        'Jamalpur' => 'জামালপুর',
        'Mymensingh' => 'ময়মনসিংহ',
        'Netrokona' => 'নেত্রকোণা',
        'Sherpur' => 'শেরপুর',
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::NAMES);
    }

    public static function bangla(string $district): string
    {
        return self::NAMES[$district] ?? $district;
    }

    /**
     * The list for a select box.
     *
     * @return list<array{name: string, name_bn: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (string $name, string $bangla): array => ['name' => $name, 'name_bn' => $bangla],
            array_keys(self::NAMES),
            array_values(self::NAMES),
        );
    }
}
