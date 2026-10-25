<?php

declare(strict_types=1);

namespace Extensions\Ship\Seeders;

final class ShipFemaleNamesCatalog
{
    private const array LINES = [
        'Zeynep,Elif,Defne,Asel,Zümra,Azra,Nehir,Ecrin,Eylül,Yağmur',
        'Meryem,Fatma,Ayşe,Emine,Hatice,Hacer,Havva,Esra,Büşra,Kübra',
        'Sümeyye,Rabia,Betül,Merve,Gamze,Özge,Simge,Buse,Tuğba,Tuğçe',
        'Gizem,İrem,Didem,Sinem,Çiğdem,Şebnem,Meltem,Görkem,Ecem,Sanem',
        'Ceren,beren,Derin,Pelin,Selin,Helin,Ekin,Şirin,Narin,Zerrin',
        'Aylin,Ceylin,Tülin,Gülin,Nesrin,Berrin,Sezin,Güzin,Esin,Yeşim',
        'Begüm,Gülüm,Öykü,Türkü,Ülkü,Duygu,Burcu,Arzu,Cansu,Bengisu',
        'Göksu,Aksu,Gülsu,Aysu,Bensu,Melisa,Alisa,Nisa,Elisa,Rümeysa',
        'Ravza,Beyza,Feyza,Leyla,Şeyma,Sema,Selma,Belma,Esma,Hüma',
        'Necla,Damla,Çağla,Sıla,Dila,Lila,Mila,Ela,Bela,Süeda',
        'Şüheda,Nida,Seda,Eda,Ceyda,Şeyda,İlayda,Almila,Açelya,Fulya',
        'Hülya,Derya,Zeliha,Saliha,Sabiha,Meliha,Semiha,Neziha,Fariha,Mediha',
        'Rüya,Asya,Arya,Derya,Maya,Kaya,Zoya,Loya,piraye,feraye',
        'Hande,Sude,Asude,Jülide,Feride,Zahide,Nahide,Vahide,Sacide,Macide',
        'Nadide,Hamide,Güzide,Halide,Valide,Kamile,Cemile,Emine,vesile,Adile',
        'Fadime,Nazime,Rahime,kerime,Halime,Selime,Naime,Sera,Vera,Leman',
        'Dilara,Alara,Zehra,Sahra,Büşra,Kübra,Afra,Berra,Serra,Sare',
        'Çare,banu,Hare,Lale,Jale,Şule,Hale,Nevale,Amine,Mine',
        'Emine,Sakine,Medine,Hasine,Zarife,Şerife,Latife,Hanife,Arife,Atıfe',
        'Ulviye,Saniye,Nuriye,Huriye,Hayriye,Fikriye,Şükriye,Kadriye,Remziye,Fevziye',
        'Rukiye,Zekiye,Safiye,Lütfiye,Nazmiye,Necmiye,Resmiye,Hamdiye,Ferdiye,Behiye',
        'Süheyla,Mualla,Müberra,Münevver,Mukadder,Müyesser,Muazzez,Müşerref,Müjgan,Müge',
        'Bilge,Özge,Simge,İmge,Gölge,Bige,Ege,Handan,Candan,Fidan',
        'Vildan,Nurdan,Gerdan,Yurdan,Sevda,Seval,Neval,Şevval,Heval,Hazal',
        'Maral,Meral,Zühal,Nihal,Hilal,Bilal,Celal,İclal,Sezen,Özen',
        'Sözen,Gezen,Çimen,Bircan,Nurcan,Gürcan,Sevcan,Aycan,Özcan,Sercan',
        'Mercan,Nazlıcan,Selcan,Gülcan,Cavidan,Aydan,Soydan,Meydan,Zeynep,Melek',
        'Dilek,Çilek,İpek,Petek,Emek,Demet,Buket,Nimet,Hikmet,İsmet',
        'İffet,Mürüvvet,Saadet,Fazilet,Adalet,Nezaket,Hidayet,Atfet,Ülfet,Hasret',
        'Gurbet,Kısmet,Nusret,Şöhret,Kudret,Servet,Sevim,Eylül,Gül,Gönül',
        'Songül,Ayşegül,Birgül,Nurgül,Akgül,Ergül,Özgül,Şengül,Bingül,Tangül',
        'Gülistan,Gülizar,Gülbahar,Gülçin,Gülden,Gülay,Gülşen,Gülten,Gülseren,Gülperi',
        'Gülnur,Gülناز,Gülsüm,Gülfem,Gülce,Gülçehre,Güldane,Güler,Gülfidan,Gülhan',
        'Güliz,Gülriz,Gülru,Gülruh,Gülseli,Gülsemin,Gülsen,Gülsevin,Gülşah,Gülümser',
        'Gülendam,Gül건,Bahar,Nehir,Pınar,Çınar,İzel,Ezel,Gazel,Güzel',
        'Sibel,Emel,emel,Aysel,Gürsel,Yüksel,Tansel,Cansel,Nursel,Birsel',
        'Göksel,Serpil,Sevil,Beril,İdil,Adil,Çisil,Işıl,Itır,Çakır',
        'Yağmur,Onur,Ömür,Huzur,Binnur,zennur,Aynur,Öznur,İlknur,Şennur',
        'Hiranur,Elifnur,Ayşenur,Fatmanur,Esmanur,Semanur,Zeynepnur,Busenur,Merve,Sude',
        'Ada,Doğa,Su,Deniz,Güneş,Yıldız,Ay,Ayla,Aylin,Aysun',
        'Ayda,Aydan,Ayfer,Aygen,Aygül,Aygün,Ayhan,Aykan,Ayça,Ayçin',
        'Ayben,Aybike,Aybüke,Aycan,Ayten,Aytül,Ay신,Ayşen,Ayşin,Azize',
        'Azra,Bade,Bahriye,Balca,Banu,Başak,Bedia,Bedriye,Begüm,Behice',
        'Belgin,Beliz,Belkıs,Benan,Buse,Bengi,Bengü,Bennu,Beren,Bergüzar',
        'Beria,Berfin,Berfu,Berna,Berrak,Berrin,Beste,Betigül,Betül,Beyhan',
        'Beyza,Bihter,Bilge,Bilgen,Bilkay,Binnaz,Birce,Birsen,Birsu,Boncuk',
        'Burçak,Burçin,Buse,Büşra,Cahide,Canan,Cansel,Cansu,Cavidan,Cemre',
        'Cennet,Ceren,Ceyda,Ceylan,Ceylin,Cihan,Çağla,Çiçek,Çiğdem,Ç보',
        'Çiler,Çise,Çisil,Damla,Defne,Demet,Deniz,Derin,Derya,Destan',
        'Deste,Devrim,Dicle,Didar,Didem,Dila,Dilan,Dilara,Dilay,Dilber',
        'Dora,Dilhan,Dilruba,Dilşad,Dilşah,Doga,Doğa,Dolunay,Döndü,Dudu',
        'Duru,Duygu,Ebru,Ece,Ecem,Ecrin,Eda,Edibe,Ediz,Efsun',
        'Ekin,Ela,Elçin,Elif,Elmas,Elvan,Emel,Emine,emsal,Enise',
        'Eرب,Eren,Erva,Esel,Esen,Eser,Esin,Esma,Esmeray,Esra',
        'Eylül,Evrim,Evşen,Eylemsu,Ezgi,Fadime,Fahriye,Faize,Fatma,Fatoş',
        'Fazilet,Fehime,Feray,Feraye,Ferda,Ferhan,Feride,Feriha,Funda,Füruzan',
        'Füsun,Gamze,Gaye,Gazel,Gece,Gizem,Gonca,Gökben,Gökçe,Gökçen',
        'Göksu,Gönül,Gözde,Güher,Gül,Gülay,Gülbahar,Gülben,Gülbin,Gülcan',
        'Gülce,Gülçin,Gülden,Gülderen,Gülen,Güler,Gülfem,Gülfidan,Gülhan,Gülin',
        'Gülizar,Gülnaz,Gülnur,Gülperi,Gülriz,Gülseli,Gülsen,Gülseren,Gülşah,Gülşen',
        'Gülten,Gülüm,Gülümser,Günay,Güneş,Güney,Güngör,Güniz,Günsel,Günseli',
        'Gürcan,Güven,Güzide,Güzin,Habibe,Hacer,Hafize,Hale,Halide,Halime',
        'Hamiyet,Handan,Hande,Hanife,Hanım,Harika,Hasibe,Hasret,Hatice,Havva',
        'Hayal,Hayat,Hayriye,Hazal,Hazan,Hediye,Helin,Heves,Hicran,Hilal',
        'Huri,Huriye,Hülya,Hüma,Hümeyra,Hürrem,Hüsniye,Ilgın,Irmak,Işجد',
        'Işık,Işıl,Işılay,Işın,Itır,İclal,İdil,İffet,İkbal,İklim',
        'İkra,İlay,İlayda,emine,İlke,İlkin,İlknur,İlkay,İlksen,İlkyaz',
        'İmge,İmran,İmren,İnci,İncila,İpar,İpek,İrem,İris,İsmet',
        'İzel,Jale,Jülide,Kader,Kadriye,Kamelya,Kamile,Kardelen,Karmen,Kevser',
        'Kezban,Kıymet,Kıvılcım,Kiraz,Kumru,Kübra,Lale,Lamia,Lara,Latife',
        'Leman,eman,Leyla,Leman,Lina,Lütfiye,Macide,Mahinur,Mahmure,Makbule',
        'Manolya,Maral,Mavi,Maya,Mebrure,Mediha,Medine,Mehtap,Melahat,Melda',
        'Melek,Meliha,Melike,Melis,Melisa,Melodi,Meltem,Menekşe,Meral,Mercan',
        'Meriç,Merih,Merve,Meryem,ziynet,Mina,Mine,Miray,Mualla,Muazzez',
        'Müberra,Mücella,Müesser,Müge,Müjde,Müjgan,Mukaddes,Münevver,Müşerref,Naciye',
        'Nadide,Nadiye,Nafiye,Nagehan,Nagihan,Nahide,Naile,Naime,Nalan,Name',
        'Narin,Naz,Nazan,Nazende,Nazife,Nazire,Nazlı,Nazlıcan,Nazmiye,Nebahat',
        'Necla,Necmiye,Neda,Nedime,Nefise,Nergis,Neriman,Nermin,Neslihan,Neslişah',
        'Nesrin,Neşe,Neşve,zişan,Nevbahar,Neval,Nevim,Nevin,Nevra,Nezahat',
        'Nezaket,Nezihe,Nida,Nigar,Nihal,Nihan,Nil,Nilay,Nilgün,Nilüfer',
        'Nimet,Nisa,Nisan,Nükhet,Nur,Nuran,Nuray,Nurcan,Nurdan,Nurgül',
        'Nurhan,Nuriye,Nursel,Nurseli,Nursen,Nurşen,Nurten,Oya,Озlem,Ömür',
        'Övgü,Öykü,Özden,Özge,Özgü,Özgül,Özgün,Özlem,Öznur,Pakize',
        'Papatya,Parla,Pelin,Pelinsu,Pembe,Perihan,Perizat,Pervin,Petek,Pınar',
        'Piraye,Rabiye,Rabia,Rahime,Rahşan,Rana,Ravza,Razıye,Rebia,Refika',
        'Reha,Remziye,Renan,Rengin,Resmiye,Rezzan,Rojda,Rüçhan,Rüveyda,Rüya',
        'Rümeysa,Saadet,Sabahat,Sabiha,Sabriye,Sacide,Sadberk,Sadiye,Safiye,Sahra',
        'Sakine,Saliha,Samime,Sana,Sanem,Saniye,Sare,Seda,Sedef,Seden',
        'Seher,Selcan,Selçuk,Selda,Selen,Selin,Selime,Selma,Selvi,Sema',
        'Semahat,Semiha,Semiramis,Semra,Sena,Senay,Senem,Seniha,Serap,Seray',
        'Seren,Serena,Serin,Serpil,Serra,Sertap,Seval,Sevcan,Sevda,Sevde',
        'Sevgi,Sevgül,Sevil,Sevilay,Sevim,Sevin,Sevinç,Sevtap,Sevdiye,Seyhan',
        'Seylan,Seza,Sezen,Sezer,Sezin,Sıdıka,Sıla,Sibel,Sima,Simay',
        'Simge,Sinem,Sırma,Solmaz,Sonay,Songül,Su,Suat,Sude,Suna',
        'Sunay,Suzan,Süeda,Süheyla,Sümeyra,Sümeyye,Süreyya,Süsen,Şadiye,Şafak',
        'Şahika,Şahinde,Şaziye,Şebnem,Şefika,Şehناز,Şehrazat,Şelale,Şemsi,Şenay',
        'Şengül,Şeniz,Şennur,Şerife,Şermin,Şevval,Şeyda,Şeyma,Şiir,Şilan',
        'Şimal,Şirin,Şöhret,Şule,Şükran,Şükriye,Şüheda,Tijen,Tuba,Tuğba',
        'Tuğçe,Tülay,Tülin,Türkan,Ülker,Ülkü,Ümran,Ümmühan,Ünzile,Vahide',
        'Vildan,Yeliz,Yeşim,Yıldız,Yonca,Yosun,Yurdagül,Zehra,Zekiye,Zeliha',
    ];

    public static function all(): array
    {
        $items = [];
        foreach (self::LINES as $line) {
            foreach (explode(',', $line) as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $items[] = mb_convert_case($trimmed, MB_CASE_TITLE, 'UTF-8');
                }
            }
        }

        return array_slice($items, 0, 1000);
    }
}
