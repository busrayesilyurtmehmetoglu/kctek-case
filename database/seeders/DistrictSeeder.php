<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\District;
use App\Models\City;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // İstanbul ilçeleri
        $istanbul = City::where('name', 'İstanbul')->first();
        if ($istanbul) {
            $istanbulDistricts = [
                'Adalar', 'Arnavutköy', 'Ataşehir', 'Avcılar', 'Bağcılar', 'Bahçelievler', 'Bakırköy', 'Başakşehir', 'Bayrampaşa', 'Beşiktaş',
                'Beykoz', 'Beylikdüzü', 'Beyoğlu', 'Büyükçekmece', 'Çatalca', 'Çekmeköy', 'Esenler', 'Esenyurt', 'Eyüpsultan', 'Fatih',
                'Gaziosmanpaşa', 'Güngören', 'Kadıköy', 'Kağıthane', 'Kartal', 'Küçükçekmece', 'Maltepe', 'Pendik', 'Sancaktepe', 'Sarıyer',
                'Silivri', 'Sultanbeyli', 'Sultangazi', 'Şile', 'Şişli', 'Tuzla', 'Ümraniye', 'Üsküdar', 'Zeytinburnu'
            ];

            foreach ($istanbulDistricts as $districtName) {
                District::create([
                    'name' => $districtName,
                    'city_id' => $istanbul->id,
                ]);
            }
        }

        // Ankara ilçeleri
        $ankara = City::where('name', 'Ankara')->first();
        if ($ankara) {
            $ankaraDistricts = [
                'Akyurt', 'Altındağ', 'Ayaş', 'Bala', 'Beypazarı', 'Çamlıdere', 'Çankaya', 'Çubuk', 'Elmadağ', 'Etimesgut',
                'Evren', 'Gölbaşı', 'Güdül', 'Haymana', 'Kalecik', 'Kazan', 'Keçiören', 'Kızılcahamam', 'Mamak', 'Nallıhan',
                'Polatlı', 'Pursaklar', 'Sincan', 'Şereflikoçhisar', 'Yenimahalle'
            ];

            foreach ($ankaraDistricts as $districtName) {
                District::create([
                    'name' => $districtName,
                    'city_id' => $ankara->id,
                ]);
            }
        }

        // İzmir ilçeleri
        $izmir = City::where('name', 'İzmir')->first();
        if ($izmir) {
            $izmirDistricts = [
                'Aliağa', 'Balçova', 'Bayındır', 'Bayraklı', 'Bergama', 'Beydağ', 'Bornova', 'Buca', 'Çeşme', 'Çiğli',
                'Dikili', 'Foça', 'Gaziemir', 'Güzelbahçe', 'Karabağlar', 'Karaburun', 'Karşıyaka', 'Kemalpaşa', 'Kınık', 'Kiraz',
                'Konak', 'Menderes', 'Menemen', 'Narlıdere', 'Ödemiş', 'Seferihisar', 'Selçuk', 'Tire', 'Torbalı', 'Urla'
            ];

            foreach ($izmirDistricts as $districtName) {
                District::create([
                    'name' => $districtName,
                    'city_id' => $izmir->id,
                ]);
            }
        }

        // Bursa ilçeleri
        $bursa = City::where('name', 'Bursa')->first();
        if ($bursa) {
            $bursaDistricts = [
                'Büyükorhan', 'Gemlik', 'Gürsu', 'Harmancık', 'İnegöl', 'İznik', 'Karacabey', 'Keles', 'Kestel', 'Mudanya',
                'Mustafakemalpaşa', 'Nilüfer', 'Orhaneli', 'Orhangazi', 'Osmangazi', 'Yenişehir', 'Yıldırım'
            ];

            foreach ($bursaDistricts as $districtName) {
                District::create([
                    'name' => $districtName,
                    'city_id' => $bursa->id,
                ]);
            }
        }

        // Antalya ilçeleri
        $antalya = City::where('name', 'Antalya')->first();
        if ($antalya) {
            $antalyaDistricts = [
                'Akseki', 'Aksu', 'Alanya', 'Demre', 'Döşemealtı', 'Elmalı', 'Finike', 'Gazipaşa', 'Gündoğmuş', 'İbradı',
                'Kaş', 'Kemer', 'Kepez', 'Konyaaltı', 'Korkuteli', 'Kumluca', 'Manavgat', 'Muratpaşa', 'Serik'
            ];

            foreach ($antalyaDistricts as $districtName) {
                District::create([
                    'name' => $districtName,
                    'city_id' => $antalya->id,
                ]);
            }
        }
    }
}
