<?php

declare(strict_types=1);

namespace Extensions\Ship\Seeders;

final class ShipMaleNamesCatalog
{
    private const array LINES = [
        'Ahmet,Mehmet,Mustafa,Ali,Hüseyin,Hasan,İbrahim,İsmail,Osman,Yusuf',
        'Murat,Ömer,Ramazan,Halil,Süleyman,Abdullah,Mahmut,Salih,Kemal,Recep',
        'Sinan,Metin,Adem,Fatih,Hakan,Kadir,Emre,Burak,Serkan,Gökhan',
        'Yasin,bekir,Orhan,Uğur,Turgut,Cengiz,Cemal,Erkan,İrfan,Yaşar',
        'Soner,Tolga,Volkan,Onur,Barış,Oğuz,Kerem,Mert,Can,Eren',
        'Arda,Kaan,Furkan,Enes,Yunus,Berat,Emir,Yiğit,Efe,Alperen',
        'Ayaz,Çınar,Poyraz,Miraç,ÖmerAsaf,Eymen,Göktuğ,Kuzey,Doruk,Atlas',
        'Deniz,Tuna,Sarp,Rüzgar,Çağatay,Berkay,Batuhan,Atakan,Okan,Serhat',
        'Selim,Semih,Samet,ethem,Talha,Bilal,Taha,Hamza,Musa,Harun',
        'Davut,Yakup,Eyyüp,Şükrü,Şaban,Zeki,Cتاه,Zafer,Levent,Bülent',
        'Kaya,Koray,Kutay,Giray,İlkay,Eray,Tuncay,Olcay,Güray,Berk',
        'Berke,Bora,Buğra,Tuğra,Kayra,Toprak,Ateş,Güneş,Bulut,Yamaç',
        'Aras,Uras, Pars,Aslan,Kaplan,Doğan,Şahin,Kartal,Bozkurt,Tuğrul',
        'Alparslan,Kürşat,Oğuzhan,Metehan,Batıkan,Hülagü,Timur,Cem,Cenk,Caner',
        'Taner,Tamer,Zafer,Sezer,Özer,Eser,Birol,Şenol,Erol,Varol',
        'Gürol,Ümit,Umut,Korkut,Aykut,Erkut,Turgay,Tugay,Nogay,Alpay',
        'Atilla,Atakan,Altan,aktan,oktan,ertan,altuğ,ertuğ,baştuğ,cantuğ',
        'Cihan,cihangir,Alper,Alphan,Alp,Alpdoğan,Alptekin,Aytekin,Gültekin,Ertekin',
        'Tekin,Çetin,Metin,Seçkin,Yetkin,Erkin,Akın,Yalçın,laçin,Tahsin',
        'Muhsin,Ersin,Yasin,Engin,Ergün,Aygün,Özgün,Sezgin,Bilgin,Saygın',
        'Aydın,Taşkın,Coşkun,Orkun,Ongun,Olgun,odkan,Serdar,Sercan,Ercan',
        'Özcan,Bircan,Nurcan,Gürcan,Emircan,Mertcan,Berkcan,Uğurcan,Alican,Efecan',
        'Doğukan,Batıkan,Hakan,okan,Serkan,Erkan,Volkan,Furkan,Özkan,Gürkan',
        'Türkan,Birkan,Berkan,Tarkan,Efekan,Atakan,Soykan,Alkan,Balkan,Çalkan',
        'Taylan,Ceylan,Aslan,Kaplan,Ruslan,Arslan,Dilan,Baran,Turan,Kıran',
        'boran,kuran,duran,orhan,burhan,ayhan,beyhan,ceyhan,reyhan,seyhan',
        'gökhan,erhan,ferhan,serhan,ilhan,bilhan,gülhan,cihan,nihan,alihan',
        'emirhan,batuhan,oğuzhan,metehan,kutluhan,tunahan,atalay,kubilay,turgay,tugay',
        'koray,kutay,giray,eray,berkay,okay,akay,atay,olkay,gökay',
        'tuncay,olcay,güray,şenay,özay,uzay,yıldıray,çağatay,altay,oktay',
        'sertan,ertan,altan,birkan,serdar,serhat,ferhat,nihat,cihat,suat',
        'fuat,vedat,sedat,mithat,necdet,hikmet,fırat,murat,polat,azat',
        'berat,esat,reşat,kürşat,neşet,izzet,servet,affan,adnan,kenan',
        'sinan,inan,ercan,özcan,sercan,teoman,selman,osman,lokman,numan',
        'asuman,şaduman,ferman,derman,arman,karaman,yalman,ataman,kocaman,toraman',
        'atakan,batuhan,çağrı,çağlar,çağdaş,çağan,çağatay,coşkun,cüneyt,cevdet',
        'celal,cemil,cevat,cabbar,cafer,cahit,cavit,celil,cenap,cevher',
        'ceylan,cezmi,cihad,civan,cumali,cumhur,çakır,çelik,çevik,çınar',
        'dalyan,damar,danış,davut,demir,okan,derviş,devrim,dündar,dursun',
        'duha,duman,duran,durmuş,edip,ediz,efdal,efgan,efraim,egemen',
        'ekrem,elvan,emin,emir,emrah,emrullah,ender,ener,engin,enis',
        'ensar,enver,erbil,ercüment,erdal,erdem,erden,erdi,erdinç,erdoğan',
        'erem,eren,ergin,ergül,ergün,erhan,erkan,erman,eray,erol',
        'ersan,ersin,erşen,ertaç,ertan,ertekin,ertuğrul,eryaman,esat,eser',
        'eşref,ethem,evren,evrim,eyüp,ezel,fadıl,fahrettin,fahri,faik',
        'faruk,fatih,fazıl,fehmi,ferda,ferdi,ferhat,feridun,ferit,ferman',
        'ferruh,fethi,fevzi,feyyaz,feyzullah,fırat,fikret,fikri,fuat,furkan',
        'galip,gani,gazanfer,gediz,gencer,gencay,giray,gökalp,gökay,gökberk',
        'gökcan,gökçe,gökçen,gökhan,gökmen,göksel,göksu,göktuğ,göktürk,gönenç',
        'görkem,gülخان,gültekin,günay,gündüz,güner,güneş,güney,güngör,günhan',
        'güntekin,gürbüz,gürcan,gürdal,gürhan,gürkan,gürol,gürsel,gürsoy,güven',
        'güvenç,habip,hacı,hadi,hafız,hakan,hakim,hakkı,haldun,halil',
        'halim,halis,halit,haluk,hamdi,hamdullah,hamit,hamza,hanefi,harun',
        'hasan,hasbi,haşim,haşmet,hatay,hayati,haydar,hayrettin,hayri,hayrullah',
        'hazar,hazım,hıfzı,hızır,hidayet,hikmet,hilmi,himmet,hişam,hud',
        'hulusi,hurşit,hüdavendigar,hüdayi,hürkan,hüsamettin,hüseyin,hüsnü,ılgaz,ılgın',
        'ışık,ışın,ibrahim,idris,ihsan,ikbal,ilbey,ilgar,ilgaz,ilhami',
        'ilhan,ilkan,ilkay,ilker,ilते,imdat,inal,inan,inanç,inayet',
        'ince,irfan,isa,ishak,iskender,ismail,ismet,israfil,iyad,izzet',
        'izzettin,kaan,kadem,kadir,kadri,kağan,kahraman,kalender,kamuran,kanat',
        'kandemir,kanuni,kaplan,kara,karabey,karahan,karani,kartal,kasım,kaya',
        'kayahan,kayhan,kayra,kazım,kemal,kemalettin,kenan,kerem,kerim,kılıç',
        'kıraç,kıvanç,kubilay,kudret,kuntay,unter,kurthan,kutay,kutlu,kutسی',
        'kuzey,kürşad,kürşat,laçin,latif,levent,lokman,lütfi,lütfullah,macit',
        'mahir,mahmut,mahzun,makbul,maksut,malik,mansur,mazhar,mazlum,mecit',
        'mecnun,medeni,medet,mehdi,mehmet,melih,melik,memduh,memet,menderes',
        'mengü,mensur,meriç,merih,mert,mertcan,mesut,mete,metehan,metin',
        'mevlüt,mıstık,midhat,mihraç,mikail,mirac,miraç,miran,mirza,mithat',
        'muammer,muaz,rafet,muhammed,muhammet,muharrem,muhlis,muhsin,muhterem,muammer',
        'muhyiddin,mucahit,mücahit,müfit,müjdat,mükerrem,mülayim,mümin,münir,müren',
        'mürsel,mürteza,müslüm,müşfik,mümtaz,nabi,naci,nadi,nadir,nafiz',
        'nahit,nail,naim,namık,nasır,nasuh,nasuhi,naşit,nazif,nazım',
        'nazmi,nebi,necat,necati,necdet,necip,necmettin,necmi,nedim,nefer',
        'nejat,nejdet,nesim,nesimi,neşat,neşet,nevzat,neyzen,nezih,nezihi',
        'nihat,nihad,niyazi,nizam,nizami,nizamettin,nohut,noyan,nuh,numan',
        'nurettin,nuri,nurkan,nurullah,nusret,oğulcan,oğuz,oğuzhan,okan,oktay',
        'olcay,olgun,omaç,omay,onur,onuralp,onurcan,onurhan,orak,orbay',
        'orçun,orhan,orkun,orkut,ortac,ortaç,osman,oytun,ozan,öcal',
        'ödül,öğünç,öke,ökmen,özer,özgür,özkan,özmen,öztürk,pamir',
        'pars,paşa,peker,pertev,peyam,peyami,polat,poyraz,raci,rafet',
        'ragıp,rahim,rahmi,raif,ramazan,ramiz,rasim,raşit,rauf,recai',
        'recep,refet,refik,reha,remzi,resul,reşat,reşit,rıdvan,rıfat',
        'rıfkı,rıza,rüzgar,sabahattin,sabri,sacit,sadettin,sadık,sadi,sadri',
        'sadullah,safa,safvet,sait,saim,sakıp,salih,salim,samet,sami',
        'samim,sancar,saner,sarp,sarper,savaş,saygın,sebahattin,seçkin,sedat',
        'sefa,sefer,seha,selahattin,selami,selçuk,selim,selman,semih,seralp',
        'serbay,sercan,serdar,sergen,serhan,serhat,serkan,serkut,sermet,serol',
        'sertaç,sertan,servet,seyfettin,seyfi,seyfullah,seyhan,seyit,seymen,sezai',
        'sezer,sezgin,sıddık,sıtkı,sinan,omer,soner,songur,soysal,suat',
        'subhi,suha,süleyman,sümer,süreyya,şaban,şadan,şadi,şafak,şahin',
        'şahap,şahinalp,şakir,şamil,şanal,şansal,şarık,şecaattin,şefaat,şefik',
        'şehzade,şemsi,şemsettin,şener,şenol,şerafettin,şeref,şerif,şevket,şevki',
        'şıh,şinasi,şükrü,taceddin,tacettin,tahir,tahsin,taki,talat,talha',
        'talip,tamer,tan,tanalp,taner,tanju,tankut,tansel,tansu,tarhan',
        'tarık,tarkan,taşkın,tayfun,tayfur,taylan,tayyar,tayyip,tekinalp,tekin',
        'temel,teoman,tevfik,oman,timuçin,timur,tolga,tolgahan,tolunay,toprak',
        'toygar,tufan,tugay,tuğberk,tuğkan,tuğra,tuğrul,tuna,tunahan,tuncay',
        'tuncer,tunç,turan,turgay,turgut,turhan,türker,türkay,ufuk,uğur',
        'uğurcan,ulaş,ulvi,umut,umur,ural,uras,utku,uygar,uygur',
        'uzay,übeydullah,ümit,ünal,ünsal,üsame,üzeyir,vahap,vahdet,vahit',
        'vakıf,varol,vasfi,vatan,vecihi,vedat,vefa,vefik,vehbi,veli',
        'velid,veysel,veysi,volkan,vural,yahya,yakup,yalçın,yalın,yamaç',
        'yaman,yaşar,yasin,yavuz,yekta,yener,yetkin,yıldıray,yıldırım,yılmaz',
        'yiğit,yiğitcan,yiğithan,yunus,yurdakul,yurdaer,yusuf,yücel,yüksel,zafer',
        'zahid,zahit,zahir,zakir,zati,zekeriya,zeki,zeynel,zeynullah,zihni',
        'ziya,ziyaeddin,zübeyir,zülfikar,zülfü,zümrüt,kıvanç,çağlar,doruk,atlas',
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
