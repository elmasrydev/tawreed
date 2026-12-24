<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\IndustrialZone;
use Illuminate\Database\Seeder;

/**
 * Egypt's best-known industrial zones as a starting list. Admins add the rest
 * from the panel, so a zone that already exists is left as they set it.
 */
class IndustrialZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['10th-of-ramadan', 'sharqia', 'العاشر من رمضان', '10th of Ramadan'],
            ['6th-of-october', 'giza', 'السادس من أكتوبر', '6th of October'],
            ['abu-rawash', 'giza', 'أبو رواش', 'Abu Rawash'],
            ['obour', 'qalyubia', 'العبور', 'Obour'],
            ['badr', 'cairo', 'بدر', 'Badr'],
            ['helwan', 'cairo', 'حلوان', 'Helwan'],
            ['borg-el-arab', 'alexandria', 'برج العرب', 'Borg El Arab'],
            ['sadat-city', 'monufia', 'مدينة السادات', 'Sadat City'],
            ['quesna', 'monufia', 'قويسنا', 'Quesna'],
            ['mahalla', 'gharbia', 'المحلة الكبرى', 'El Mahalla El Kubra'],
            ['new-damietta', 'damietta', 'دمياط الجديدة', 'New Damietta'],
            ['south-port-said', 'port-said', 'جنوب بورسعيد', 'South Port Said'],
            ['ain-sokhna', 'suez', 'العين السخنة', 'Ain Sokhna'],
            ['kom-oshim', 'faiyum', 'كوم أوشيم', 'Kom Oshim'],
            ['bayad-el-arab', 'beni-suef', 'بياض العرب', 'Bayad El Arab'],
            ['new-minya', 'minya', 'المنيا الجديدة', 'New Minya'],
        ];

        $governorateIds = Governorate::query()->pluck('id', 'slug');

        foreach ($zones as $sort => [$slug, $governorate, $ar, $en]) {
            IndustrialZone::firstOrCreate(
                ['slug' => $slug],
                ['governorate_id' => $governorateIds[$governorate], 'name_ar' => $ar, 'name_en' => $en, 'sort' => $sort],
            );
        }
    }
}
