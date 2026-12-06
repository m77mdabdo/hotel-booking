<?php

declare(strict_types=1);

namespace App\Modules\System\Database;

/**
 * Demo content: destinations of the kingdom and fictional hotels in them.
 * Photos come from Unsplash (free licence, served by the Unsplash image CDN).
 * Hotel names are invented; they are not real properties.
 */
final class DemoCatalog
{
    private const U = 'https://images.unsplash.com/photo-';

    /** @return list<array<string, mixed>> */
    public static function destinations(): array
    {
        return [
            ['riyadh', 'Riyadh', 'Riyadh Region', 24.7136, 46.6753, '1506795213373-430e921fe2ed',
                'The capital: business towers, Diriyah and desert weekends', 'العاصمة: أبراج الأعمال والدرعية ونزهات البر',
                'Riyadh mixes glass towers on King Fahd Road with the mud-brick lanes of Diriyah, where the first Saudi state began. Stay near Olaya for meetings, in Diriyah for history, or on the edge of the city for desert evenings.',
                'تجمع الرياض بين أبراج طريق الملك فهد الزجاجية وأزقة الدرعية الطينية حيث قامت الدولة السعودية الأولى. أقم قرب العليا لاجتماعات العمل، أو في الدرعية للتاريخ، أو على أطراف المدينة لأمسيات البر.',
                ['Diriyah — At-Turaif', 'Kingdom Centre Sky Bridge', 'Boulevard City', 'Edge of the World']],
            ['jeddah', 'Jeddah', 'Makkah Region', 21.5433, 39.1728, '1658844239513-6c358c94b9c2',
                'Red Sea corniche, Al Balad and seafood at sunset', 'كورنيش البحر الأحمر والبلد والمأكولات البحرية عند الغروب',
                'Jeddah is the gateway to the Red Sea: a 30-kilometre corniche, the coral-stone houses of Al Balad (UNESCO) and one of the tallest fountains in the world. Most visitors stay along the corniche or in the north for the beach clubs.',
                'جدة بوابة البحر الأحمر: كورنيش بطول 30 كيلومترًا، وبيوت البلد المبنية من الحجر المرجاني (تراث عالمي)، ونافورة من الأعلى في العالم. يفضّل معظم الزوار الإقامة على الكورنيش أو في الشمال قرب الشواطئ.',
                ['Al Balad historic district', 'King Fahd Fountain', 'Jeddah Waterfront', 'Obhur beaches']],
            ['makkah', 'Makkah', 'Makkah Region', 21.3891, 39.8579, '1780265861345-a787b955b505',
                'Hotels steps from Al-Masjid Al-Haram', 'فنادق على خطوات من المسجد الحرام',
                'Hotels in Makkah are chosen by their walk to Al-Masjid Al-Haram. Towers on the central area are closest; Aziziyah and Al Awali offer more space and family rooms at lower prices with shuttle buses.',
                'يُختار الفندق في مكة بحسب المسافة إلى المسجد الحرام. الأبراج في المنطقة المركزية هي الأقرب، بينما تقدّم العزيزية والعوالي مساحات أكبر وغرفًا عائلية بأسعار أقل مع حافلات ترددية.',
                ['Al-Masjid Al-Haram', 'Jabal Al-Nour', 'Makkah Museum']],
            ['madinah', 'Madinah', 'Madinah Region', 24.5247, 39.5692, '1591604129939-f1efa4d9f7fa',
                'Calm stays around the Prophet\'s Mosque', 'إقامات هادئة حول المسجد النبوي',
                'Madinah is quieter than Makkah. The central area around the Prophet\'s Mosque is walkable day and night; Quba and the outer districts suit longer family visits.',
                'المدينة المنورة أهدأ من مكة. المنطقة المركزية حول المسجد النبوي سهلة المشي ليلًا ونهارًا، وقباء والأحياء الخارجية تناسب الزيارات العائلية الطويلة.',
                ['Al-Masjid an-Nabawi', 'Quba Mosque', 'Mount Uhud']],
            ['alula', 'AlUla', 'Madinah Region', 26.6085, 37.9232, '1681419671941-aa9bc9df0bfb',
                'Sandstone canyons, Hegra and desert resorts', 'أودية الحجر الرملي والحِجر ومنتجعات الصحراء',
                'AlUla is an open-air museum: Hegra\'s Nabataean tombs, Elephant Rock and the mirrored Maraya concert hall. Resorts sit in the canyons of Ashar Valley; book early for the winter season.',
                'العلا متحف مفتوح: مقابر الحِجر النبطية، وجبل الفيل، وقاعة مرايا المكسوّة بالمرايا. تقع المنتجعات في أودية وادي عشار، واحجز مبكرًا لموسم الشتاء.',
                ['Hegra (Mada\'in Salih)', 'Elephant Rock', 'Maraya', 'AlUla Old Town']],
            ['abha', 'Abha', 'Asir Region', 18.2164, 42.5053, '1655911153461-d511211b6772',
                'Cool mountain air, fog and green valleys', 'هواء الجبال البارد والضباب والأودية الخضراء',
                'At 2,200 metres, Abha stays mild when the rest of the kingdom is hot. Lodges line the road to Al Souda; Rijal Almaa village and the cable cars are a short drive away.',
                'على ارتفاع 2,200 متر تبقى أبها معتدلة حين تشتد الحرارة في بقية المملكة. تنتشر النُّزل على طريق السودة، وقرية رجال ألمع والتلفريك على مسافة قصيرة بالسيارة.',
                ['Al Souda', 'Rijal Almaa village', 'Abha cable car']],
            ['al-khobar', 'Al Khobar', 'Eastern Province', 26.2172, 50.1971, '1640651660791-74d4f39116c8',
                'Gulf corniche, malls and the bridge to Bahrain', 'كورنيش الخليج والمجمعات وجسر البحرين',
                'Al Khobar is the leisure side of the Eastern Province: a long corniche, cafés on Prince Turki Street and the King Fahd Causeway to Bahrain. Business travellers stay near Dhahran.',
                'الخبر واجهة الترفيه في المنطقة الشرقية: كورنيش طويل، ومقاهٍ في شارع الأمير تركي، وجسر الملك فهد إلى البحرين. يفضّل رجال الأعمال الإقامة قرب الظهران.',
                ['Khobar Corniche', 'Ithra (King Abdulaziz Center)', 'King Fahd Causeway']],
            ['red-sea', 'Red Sea Coast', 'Tabuk Region', 25.0215, 37.2685, '1755545760275-abd2f1b8ed2c',
                'Island resorts, reefs and private beaches', 'منتجعات الجزر والشعاب المرجانية والشواطئ الخاصة',
                'The Red Sea coast north of Umluj is the kingdom\'s newest resort area: overwater villas, untouched reefs and seaplane transfers. Most resorts are all-villa and adults-friendly.',
                'ساحل البحر الأحمر شمال أملج أحدث وجهة منتجعات في المملكة: فلل فوق الماء، وشعاب مرجانية بكر، وتنقّل بالطائرات المائية. معظم المنتجعات فلل خاصة.',
                ['Umluj islands', 'Coral reef diving', 'Seaplane arrivals']],
            ['tabuk', 'Tabuk', 'Tabuk Region', 28.3835, 36.5662, '1710379739424-b3b6994ed159',
                'Mountains, NEOM and winter snow on Jabal Al-Lawz', 'الجبال ونيوم وثلوج جبل اللوز في الشتاء',
                'Tabuk is the base for the far north-west: the coast of Gulf of Aqaba, the granite canyons of Wadi Disah and, in winter, snow on Jabal Al-Lawz.',
                'تبوك قاعدة لاستكشاف الشمال الغربي: ساحل خليج العقبة، وأخاديد وادي الديسة، وثلوج جبل اللوز في الشتاء.',
                ['Wadi Disah', 'Jabal Al-Lawz', 'Gulf of Aqaba coast']],
        ];
    }

    /**
     * [city, name, name_ar, district, stars, lat, lng, cover photo, description, description_ar, rooms, extras, live]
     * rooms: [name, name_ar, guests, beds, size, view, price SAR, photo, amenities, count, description]
     *
     * @return list<array<string, mixed>>
     */
    public static function hotels(): array
    {
        $r = static fn (string $name, string $nameAr, int $guests, string $beds, int $size, string $view, int $price, string $photo, array $amenities, int $count, string $description) => compact('name', 'nameAr', 'guests', 'beds', 'size', 'view', 'price', 'photo', 'amenities', 'count', 'description');

        return [
            // Riyadh
            self::h('Riyadh', 'Najd Courtyard Hotel', 'فندق فناء نجد', 'Al Olaya', 5, 24.6995, 46.6851, '1757840357512-eaeb60d4d353',
                'A calm courtyard hotel in the heart of Al Olaya, minutes from Kingdom Centre. Mud-brick inspired architecture, a shaded pool garden and a business floor designed for long working stays.',
                'فندق هادئ بفناء داخلي في قلب العليا على بعد دقائق من برج المملكة. عمارة مستوحاة من البيوت الطينية، وحديقة مسبح مظللة، وطابق أعمال مصمم للإقامات الطويلة.',
                [$r('Classic King', 'كلاسيك بسرير كبير', 2, '1 king bed', 32, 'Courtyard', 650, '1618773928121-c32242e63f39', ['wifi', 'ac', 'tv', 'workspace'], 8, 'Quiet room overlooking the courtyard with a king bed, rain shower and a proper work desk.'),
                 $r('Deluxe Twin', 'ديلوكس بسريرين', 3, '2 queen beds', 40, 'City', 820, '1631049552057-403cdb8f0658', ['wifi', 'ac', 'tv', 'minibar', 'breakfast'], 6, 'Spacious twin room with city views, breakfast for two included and space for an extra guest.'),
                 $r('Najdi Family Suite', 'جناح نجدي عائلي', 5, '1 king + 2 single beds', 75, 'Pool', 1600, '1564078516393-cf04bd966897', ['wifi', 'ac', 'tv', 'kitchen', 'pool', 'breakfast'], 3, 'Two-bedroom suite with a majlis-style living room and kitchenette, ideal for families.')],
                [['Airport transfer (RUH)', 'per_stay', 180], ['Breakfast buffet', 'per_guest_night', 85], ['Late check-out until 16:00', 'per_stay', 150]]),
            self::h('Riyadh', 'Turaif Palace Residences', 'قصور الطريف للإقامة', 'Diriyah', 7, 24.7353, 46.5725, '1590959914819-b767b9fe4cfb',
                'Seven-star palace residences facing At-Turaif in Diriyah. Each residence has a private majlis, butler service and a chauffeur for the length of the stay.',
                'قصور إقامة فاخرة جدًا تطل على حي الطريف في الدرعية. لكل قصر مجلس خاص وخدمة كبير خدم وسائق طوال الإقامة.',
                [$r('Palace Residence', 'قصر إقامة', 4, '2 king beds', 220, 'At-Turaif', 9800, '1611892440504-42a792e24d32', ['wifi', 'ac', 'tv', 'pool', 'spa', 'breakfast', 'minibar'], 4, 'Two-bedroom residence with private pool, majlis and 24-hour butler.'),
                 $r('Royal Majlis Suite', 'جناح المجلس الملكي', 2, '1 king bed', 140, 'Wadi Hanifa', 6200, '1590381105924-c72589b9ef3f', ['wifi', 'ac', 'tv', 'spa', 'breakfast', 'minibar'], 4, 'Suite with a carved-wood majlis, private terrace and in-suite dining.')],
                [['Private chauffeur (per day)', 'per_night', 1200], ['At-Turaif guided evening tour', 'per_guest', 450], ['Spa ritual for two', 'per_stay', 1500]]),
            self::h('Riyadh', 'Olaya Skyline Suites', 'أجنحة أفق العليا', 'Al Olaya', 4, 24.6908, 46.6855, '1565552645632-d725f8bfc19a',
                'Modern apartment-style suites on Tahlia Street with skyline views, a rooftop gym and 24/7 concierge. Built for business travellers and longer stays.',
                'أجنحة فندقية عصرية في شارع التحلية بإطلالة على الأفق، ونادٍ رياضي على السطح، وخدمة كونسيرج على مدار الساعة. مصممة لرجال الأعمال والإقامات الطويلة.',
                [$r('Studio Suite', 'جناح استوديو', 2, '1 queen bed', 38, 'Skyline', 540, '1578683010236-d716f9a3f461', ['wifi', 'ac', 'kitchen', 'workspace', 'gym'], 10, 'Open-plan studio with kitchenette and floor-to-ceiling windows.'),
                 $r('One-Bedroom Suite', 'جناح بغرفة نوم', 3, '1 king bed + sofa bed', 58, 'Skyline', 790, '1781572725438-ac8c41476752', ['wifi', 'ac', 'kitchen', 'tv', 'gym'], 6, 'Separate bedroom and lounge, full kitchen and washer — a home in the city.')],
                [['Airport transfer (RUH)', 'per_stay', 160], ['Weekly housekeeping upgrade', 'per_stay', 120]]),
            self::h('Riyadh', 'Malaz Garden Hotel', 'فندق حديقة الملز', 'Al Malaz', 3, 24.6658, 46.7290, '1468824357306-a439d58ccb1c',
                'Comfortable mid-range hotel beside King Abdullah Park, popular with families and visitors to the stadium area.',
                'فندق متوسط مريح بجوار حديقة الملك عبدالله، تفضّله العائلات وزوار منطقة الملعب.',
                [$r('Standard Double', 'غرفة مزدوجة', 2, '1 double bed', 26, 'Park', 320, '1629140727571-9b5c6f6267b4', ['wifi', 'ac', 'tv', 'parking'], 14, 'Simple, quiet room with a desk and blackout curtains.'),
                 $r('Family Room', 'غرفة عائلية', 4, '1 queen + 2 single beds', 38, 'Park', 460, '1562438668-bcf0ca6578f0', ['wifi', 'ac', 'tv', 'parking', 'breakfast'], 6, 'Room for four with breakfast and free parking.')],
                [['Breakfast buffet', 'per_guest_night', 45]]),
            self::h('Riyadh', 'Batha Traveller Inn', 'نُزل المسافر بالبطحاء', 'Al Batha', 2, 24.6346, 46.7148, '1630587148265-761cbd139043',
                'Clean, no-frills rooms near Al Batha souq and the metro, for travellers who mostly need a good night\'s sleep.',
                'غرف نظيفة وبسيطة قرب سوق البطحاء والمترو، لمن يحتاج نومًا مريحًا بسعر مناسب.',
                [$r('Economy Single', 'غرفة اقتصادية مفردة', 1, '1 single bed', 14, 'Street', 160, '1629140727571-9b5c6f6267b4', ['wifi', 'ac'], 12, 'Compact single room with air conditioning and fast Wi-Fi.'),
                 $r('Economy Double', 'غرفة اقتصادية مزدوجة', 2, '1 double bed', 18, 'Street', 210, '1562438668-bcf0ca6578f0', ['wifi', 'ac', 'tv'], 10, 'Small double room, walking distance to the metro.')],
                []),
            self::h('Riyadh', 'Wadi Hanifa Hostel', 'نُزل وادي حنيفة', 'Irqah', 1, 24.6880, 46.5850, '1594208330397-79e5074319dc',
                'Simple guesthouse by Wadi Hanifa\'s walking trails, with shared kitchen and a courtyard fire on winter evenings.',
                'دار ضيافة بسيطة بجوار مسارات المشي في وادي حنيفة، فيها مطبخ مشترك وموقد في الفناء في أمسيات الشتاء.',
                [$r('Shared Room Bed', 'سرير في غرفة مشتركة', 1, '1 single bed', 10, 'Courtyard', 90, '1630587148265-761cbd139043', ['wifi', 'ac'], 8, 'A bed in a four-bed room with lockers.')],
                []),

            // Jeddah
            self::h('Jeddah', 'Corniche Pearl Resort', 'منتجع لؤلؤة الكورنيش', 'North Corniche', 5, 21.6220, 39.1080, '1785910723802-99967d4fa265',
                'Beachfront resort on the Red Sea Corniche with a private beach, three pools and sunset dining. Ten minutes from the waterfront promenade.',
                'منتجع على شاطئ كورنيش البحر الأحمر بشاطئ خاص وثلاثة مسابح ومطعم للغروب، على بعد عشر دقائق من الواجهة البحرية.',
                [$r('Garden Room', 'غرفة الحديقة', 2, '1 king bed', 34, 'Garden', 720, '1611892440504-42a792e24d32', ['wifi', 'ac', 'pool', 'breakfast'], 12, 'Ground-floor room opening onto the tropical garden.'),
                 $r('Sea View Deluxe', 'ديلوكس بإطلالة بحرية', 3, '1 king bed + daybed', 44, 'Red Sea', 1150, '1618773928121-c32242e63f39', ['wifi', 'ac', 'pool', 'breakfast', 'minibar', 'spa'], 8, 'Balcony room facing the Red Sea, with spa access included.'),
                 $r('Beach Villa', 'فيلا الشاطئ', 6, '2 king beds + 2 singles', 120, 'Beach', 2400, '1564078516393-cf04bd966897', ['wifi', 'ac', 'pool', 'breakfast', 'kitchen', 'spa'], 2, 'Private villa steps from the sand with its own plunge pool.')],
                [['Airport transfer (JED)', 'per_stay', 200], ['Snorkelling trip', 'per_guest', 250], ['Sunset dinner on the beach', 'per_stay', 600]]),
            self::h('Jeddah', 'Obhur Sky Pavilions', 'أجنحة أبحر السماوية', 'Obhur', 6, 21.7400, 39.0960, '1641966153139-98999b3eb6bb',
                'Six-star pavilions on the Obhur creek with an infinity pool over the water, a marina and a Michelin-trained kitchen.',
                'أجنحة فاخرة على شرم أبحر بمسبح لا متناهٍ فوق الماء ومرسى للقوارب ومطبخ بإشراف طهاة عالميين.',
                [$r('Creek Pavilion', 'جناح الشرم', 2, '1 king bed', 90, 'Obhur creek', 3200, '1590381105924-c72589b9ef3f', ['wifi', 'ac', 'pool', 'spa', 'breakfast', 'minibar'], 6, 'Glass pavilion over the creek with a private deck.'),
                 $r('Marina Residence', 'إقامة المرسى', 5, '2 king beds + sofa bed', 180, 'Marina', 5400, '1611892440504-42a792e24d32', ['wifi', 'ac', 'pool', 'spa', 'breakfast', 'kitchen'], 3, 'Two-bedroom residence with a yacht berth on request.')],
                [['Yacht cruise (2 hours)', 'per_stay', 2200], ['Airport transfer (JED)', 'per_stay', 250]]),
            self::h('Jeddah', 'Al Balad Heritage Inn', 'نُزل البلد التراثي', 'Al Balad', 3, 21.4858, 39.1874, '1707449908429-e0189297d671',
                'Boutique inn in a restored coral-stone house in UNESCO-listed Al Balad. Wooden rawasheen balconies, rooftop breakfast and walking distance to the souqs.',
                'نُزل صغير في بيت مرجاني مرمّم في منطقة البلد التاريخية. رواشين خشبية، وإفطار على السطح، والأسواق على مسافة قريبة سيرًا.',
                [$r('Heritage Double', 'غرفة تراثية مزدوجة', 2, '1 double bed', 24, 'Old town', 390, '1629140727571-9b5c6f6267b4', ['wifi', 'ac', 'breakfast'], 7, 'Cosy room with original coral-stone walls and a carved wooden window.'),
                 $r('Rawashin Suite', 'جناح الرواشين', 4, '1 king + sofa bed', 48, 'Old town', 680, '1590381105924-c72589b9ef3f', ['wifi', 'ac', 'breakfast', 'view'], 3, 'Suite with a traditional rawashin balcony over the lanes of Al Balad.')],
                [['Al Balad walking tour', 'per_guest', 120]]),
            self::h('Jeddah', 'Tahlia Business Hotel', 'فندق التحلية للأعمال', 'Al Andalus', 4, 21.5480, 39.1600, '1551016043-06ec2173531b',
                'Practical four-star hotel on Tahlia Street with meeting rooms, a rooftop pool and quick access to the airport road.',
                'فندق أربع نجوم عملي في شارع التحلية بقاعات اجتماعات ومسبح على السطح ووصول سريع لطريق المطار.',
                [$r('Business King', 'غرفة أعمال', 2, '1 king bed', 30, 'City', 480, '1578683010236-d716f9a3f461', ['wifi', 'ac', 'tv', 'workspace', 'pool'], 16, 'Efficient room with a large desk and coffee machine.')],
                [['Meeting room (half day)', 'per_stay', 900], ['Breakfast buffet', 'per_guest_night', 70]]),
            self::h('Jeddah', 'Sharafiya Budget Rooms', 'غرف الشرفية الاقتصادية', 'Al Sharafiya', 2, 21.5160, 39.1880, '1630587148265-761cbd139043',
                'Budget rooms in Al Sharafiya close to the markets and Kilo 7 restaurants.',
                'غرف اقتصادية في الشرفية قريبة من الأسواق ومطاعم الكيلو 7.',
                [$r('Budget Double', 'غرفة اقتصادية', 2, '1 double bed', 17, 'Street', 190, '1562438668-bcf0ca6578f0', ['wifi', 'ac'], 12, 'Clean double room with air conditioning.')],
                []),

            // Makkah
            self::h('Makkah', 'Ajyad Haram View Tower', 'برج أجياد بإطلالة الحرم', 'Ajyad', 5, 21.4180, 39.8250, '1782890790046-2aefb0b503cb',
                'Tower hotel a three-minute walk from Al-Masjid Al-Haram, with Haram-view rooms and a prayer hall on every floor.',
                'فندق برج على بعد ثلاث دقائق سيرًا من المسجد الحرام، بغرف مطلة على الحرم ومصلى في كل طابق.',
                [$r('Haram View Room', 'غرفة بإطلالة الحرم', 3, '1 king + 1 single bed', 34, 'Haram', 1450, '1631049552057-403cdb8f0658', ['wifi', 'ac', 'tv', 'breakfast'], 20, 'Full view of Al-Masjid Al-Haram from the window.'),
                 $r('City View Quad', 'غرفة رباعية', 4, '4 single beds', 38, 'City', 900, '1562438668-bcf0ca6578f0', ['wifi', 'ac', 'tv'], 20, 'Room for four pilgrims travelling together.')],
                [['Suhoor in Ramadan', 'per_guest_night', 95], ['Transfer from Jeddah airport', 'per_stay', 350]]),
            self::h('Makkah', 'Aziziyah Family Suites', 'أجنحة العزيزية العائلية', 'Al Aziziyah', 3, 21.4100, 39.8920, '1757840357512-eaeb60d4d353',
                'Spacious family suites in Al Aziziyah with a 24-hour shuttle to the Haram.',
                'أجنحة عائلية واسعة في العزيزية مع حافلة ترددية إلى الحرم على مدار الساعة.',
                [$r('Family Suite', 'جناح عائلي', 6, '2 queen beds + 2 singles', 64, 'City', 520, '1564078516393-cf04bd966897', ['wifi', 'ac', 'kitchen', 'tv'], 12, 'Two-room suite with kitchenette for families.')],
                [['Haram shuttle pass', 'per_guest', 40]]),
            self::h('Makkah', 'Misfalah Pilgrim Rooms', 'غرف المسفلة للمعتمرين', 'Al Misfalah', 1, 21.4110, 39.8270, '1630587148265-761cbd139043',
                'Basic rooms fifteen minutes on foot from the Haram, for pilgrims on a budget.',
                'غرف بسيطة على بعد ربع ساعة سيرًا من الحرم للمعتمرين بميزانية محدودة.',
                [$r('Basic Twin', 'غرفة بسيطة بسريرين', 2, '2 single beds', 15, 'Street', 150, '1629140727571-9b5c6f6267b4', ['ac'], 10, 'Clean twin room with air conditioning.')],
                []),

            // Madinah
            self::h('Madinah', 'Nabawi Gate Hotel', 'فندق بوابة النبوي', 'Central Area', 5, 24.4700, 39.6100, '1621293954908-907159247fc8',
                'Five-star hotel facing gate 21 of the Prophet\'s Mosque, with a calm lobby lounge and family floors.',
                'فندق خمس نجوم مقابل البوابة 21 للمسجد النبوي، بردهة هادئة وطوابق للعائلات.',
                [$r('Deluxe Mosque View', 'ديلوكس بإطلالة المسجد', 3, '1 king + 1 single bed', 36, 'Mosque', 1100, '1631049552057-403cdb8f0658', ['wifi', 'ac', 'tv', 'breakfast'], 16, 'View over the courtyard umbrellas of the mosque.'),
                 $r('Family Suite', 'جناح عائلي', 5, '1 king + 3 single beds', 62, 'City', 1500, '1564078516393-cf04bd966897', ['wifi', 'ac', 'tv', 'breakfast', 'kitchen'], 6, 'Suite with a separate living room for families.')],
                [['Ziyarah tour of historic sites', 'per_guest', 150], ['Airport transfer (MED)', 'per_stay', 140]]),
            self::h('Madinah', 'Quba Garden Residence', 'إقامة حدائق قباء', 'Quba', 3, 24.4400, 39.6170, '1623718649591-311775a30c43',
                'Garden residence near Quba Mosque with apartments for longer family visits.',
                'إقامة بحدائق قرب مسجد قباء بشقق للزيارات العائلية الطويلة.',
                [$r('Two-Bedroom Apartment', 'شقة بغرفتي نوم', 6, '2 queen beds + sofa bed', 85, 'Garden', 480, '1781572725438-ac8c41476752', ['wifi', 'ac', 'kitchen', 'parking'], 8, 'Full apartment with kitchen and laundry.')],
                []),

            // AlUla
            self::h('AlUla', 'AlUla Sandstone Retreat', 'منتجع العلا الرملي', 'Ashar Valley', 6, 26.5200, 37.8700, '1609151712779-4f86b3de7308',
                'Desert retreat among the sandstone cliffs of Ashar Valley. Stargazing deck, guided Hegra tours and a spa carved into the rock.',
                'منتجع صحراوي بين منحدرات الحجر الرملي في وادي عشار. منصة لمراقبة النجوم، وجولات مرشدة في الحِجر، وسبا منحوت في الصخر.',
                [$r('Canyon Tent', 'خيمة الوادي', 2, '1 king bed', 45, 'Canyon', 1350, '1611892440504-42a792e24d32', ['wifi', 'ac', 'breakfast', 'spa'], 8, 'Luxury tented suite with a private terrace facing the cliffs.'),
                 $r('Oasis Pool Villa', 'فيلا الواحة بمسبح', 4, '2 king beds', 95, 'Oasis', 2200, '1590381105924-c72589b9ef3f', ['wifi', 'ac', 'breakfast', 'pool', 'spa'], 4, 'Villa with private pool in the palm oasis.')],
                [['Hegra guided tour', 'per_guest', 395], ['Hot-air balloon at sunrise', 'per_guest', 1450], ['Stargazing with an astronomer', 'per_guest', 220]]),
            self::h('AlUla', 'Hegra Dunes Camp', 'مخيم كثبان الحِجر', 'Hegra Road', 4, 26.7800, 37.9400, '1730917889738-cbaea7f9e4dc',
                'Comfortable desert camp on the road to Hegra, with Bedouin dinners around the fire.',
                'مخيم صحراوي مريح على طريق الحِجر مع عشاء بدوي حول النار.',
                [$r('Desert Tent', 'خيمة صحراوية', 2, '1 queen bed', 30, 'Dunes', 780, '1578683010236-d716f9a3f461', ['ac', 'breakfast'], 10, 'Canvas tent with private bathroom and air conditioning.')],
                [['Bedouin dinner', 'per_guest_night', 160]]),
            self::h('AlUla', 'Old Town Mud House', 'بيت الطين في البلدة القديمة', 'AlUla Old Town', 2, 26.6230, 37.9200, '1590959914819-b767b9fe4cfb',
                'Simple rooms in a restored mud house beside AlUla Old Town and its night market.',
                'غرف بسيطة في بيت طيني مرمّم بجوار البلدة القديمة وسوقها الليلي.',
                [$r('Mud House Room', 'غرفة بيت الطين', 2, '1 double bed', 20, 'Old town', 340, '1629140727571-9b5c6f6267b4', ['wifi', 'ac', 'breakfast'], 6, 'Thick mud walls keep the room cool all day.')],
                []),

            // Abha
            self::h('Abha', 'Asir Highlands Lodge', 'نُزل مرتفعات عسير', 'Al Souda', 4, 18.2700, 42.3700, '1660841699513-bd3d3322c17f',
                'Mountain lodge 2,800 m above sea level with cool summer air, terrace fireplaces and views over the Asir highlands.',
                'نُزل جبلي على ارتفاع 2,800 متر بهواء صيفي بارد ومدافئ على الشرفات وإطلالات على مرتفعات عسير.',
                [$r('Mountain View Room', 'غرفة بإطلالة جبلية', 2, '1 queen bed', 30, 'Mountains', 480, '1618773928121-c32242e63f39', ['wifi', 'tv', 'breakfast', 'parking'], 9, 'Warm wood interiors and a balcony over the valley.'),
                 $r('Family Chalet', 'شاليه عائلي', 5, '1 king + 3 single beds', 70, 'Mountains', 950, '1564078516393-cf04bd966897', ['wifi', 'tv', 'breakfast', 'parking', 'kitchen'], 4, 'Two-level chalet with fireplace — perfect for summer family trips.')],
                [['Rijal Almaa day trip', 'per_guest', 180], ['Fireplace dinner', 'per_stay', 320]]),
            self::h('Abha', 'Fog Valley Inn', 'نُزل وادي الضباب', 'Al Habala', 3, 18.0400, 42.8200, '1594208330397-79e5074319dc',
                'Small inn above the Al Habala valley, famous for morning fog and cable-car rides.',
                'نُزل صغير فوق وادي الحبلة المشهور بضباب الصباح والتلفريك.',
                [$r('Valley Double', 'غرفة الوادي', 2, '1 double bed', 24, 'Valley', 330, '1629140727571-9b5c6f6267b4', ['wifi', 'tv', 'breakfast'], 8, 'Room with a window over the fog valley.')],
                []),

            // Al Khobar
            self::h('Al Khobar', 'Khobar Bay Hotel', 'فندق خليج الخبر', 'Corniche', 4, 26.2900, 50.2200, '1731323772813-cc9c8918b487',
                'Waterfront hotel on the Khobar Corniche with views across the Arabian Gulf and a short drive to the causeway.',
                'فندق على كورنيش الخبر بإطلالة على الخليج العربي وقريب من الجسر.',
                [$r('Bay King', 'غرفة الخليج', 2, '1 king bed', 33, 'Gulf', 560, '1578683010236-d716f9a3f461', ['wifi', 'ac', 'tv', 'pool'], 10, 'Contemporary room with views across the Arabian Gulf.')],
                [['Bahrain day-trip driver', 'per_stay', 650]]),
            self::h('Al Khobar', 'Dhahran Executive Residences', 'إقامات الظهران التنفيذية', 'Dhahran', 5, 26.3000, 50.1400, '1520250497591-112f2f40a3f4',
                'Serviced residences for long business stays near Dhahran Techno Valley, with a lap pool and private offices.',
                'إقامات مخدومة للأعمال الطويلة قرب وادي الظهران للتقنية، بمسبح ومكاتب خاصة.',
                [$r('Executive Studio', 'استوديو تنفيذي', 2, '1 king bed', 45, 'Garden', 690, '1781572725438-ac8c41476752', ['wifi', 'ac', 'kitchen', 'workspace', 'gym', 'pool'], 12, 'Studio with a separate work corner and full kitchen.')],
                [['Weekly laundry', 'per_stay', 150]]),

            // Red Sea
            self::h('Red Sea Coast', 'Coral Atoll Villas', 'فلل جزيرة المرجان', 'Umluj islands', 7, 25.1500, 37.0500, '1755545760275-abd2f1b8ed2c',
                'All-villa island resort reached by seaplane. Overwater villas, a house reef and a private chef on call.',
                'منتجع فلل على جزيرة يُصل إليه بالطائرة المائية. فلل فوق الماء وشعاب مرجانية وطاهٍ خاص عند الطلب.',
                [$r('Overwater Villa', 'فيلا فوق الماء', 2, '1 king bed', 160, 'Reef', 8400, '1611892440504-42a792e24d32', ['wifi', 'ac', 'pool', 'spa', 'breakfast', 'minibar'], 10, 'Villa on stilts with a glass floor and steps into the lagoon.'),
                 $r('Beach Residence', 'إقامة الشاطئ', 6, '3 king beds', 320, 'Beach', 16500, '1590381105924-c72589b9ef3f', ['wifi', 'ac', 'pool', 'spa', 'breakfast', 'kitchen'], 3, 'Three-bedroom beach residence with its own pool and butler.')],
                [['Seaplane transfer', 'per_guest', 2400], ['Private reef dive', 'per_guest', 950], ['Private chef dinner', 'per_stay', 3500]]),
            self::h('Red Sea Coast', 'Umluj Lagoon Resort', 'منتجع بحيرة أملج', 'Umluj', 5, 25.0300, 37.2600, '1689424557822-5421c24089b3',
                'Lagoon resort on the mainland with a long jetty, dive centre and sunset bar.',
                'منتجع على البحيرة في البر الرئيسي برصيف طويل ومركز غوص.',
                [$r('Lagoon Room', 'غرفة البحيرة', 2, '1 king bed', 42, 'Lagoon', 1700, '1618773928121-c32242e63f39', ['wifi', 'ac', 'pool', 'breakfast'], 14, 'Room with terrace on the calm lagoon.')],
                [['Discover scuba dive', 'per_guest', 650]]),

            // Tabuk
            self::h('Tabuk', 'Disah Canyon Camp', 'مخيم أخدود الديسة', 'Wadi Disah', 4, 27.6400, 36.4700, '1712277851184-fe23844036ab',
                'Eco-camp in the granite canyons of Wadi Disah with palm springs and guided hikes.',
                'مخيم بيئي في أخاديد الديسة الجرانيتية مع ينابيع النخيل وجولات مشي مرشدة.',
                [$r('Canyon Tent', 'خيمة الأخدود', 2, '1 queen bed', 28, 'Canyon', 690, '1578683010236-d716f9a3f461', ['breakfast', 'parking'], 8, 'Tent with private bathroom facing the canyon walls.')],
                [['4x4 canyon tour', 'per_guest', 300]]),
            self::h('Tabuk', 'Tabuk City Hotel', 'فندق مدينة تبوك', 'City Centre', 3, 28.3800, 36.5700, '1468824357306-a439d58ccb1c',
                'Practical city hotel for road trips to the Gulf of Aqaba coast and Jabal Al-Lawz.',
                'فندق عملي في المدينة لرحلات الطريق إلى ساحل خليج العقبة وجبل اللوز.',
                [$r('Standard Twin', 'غرفة بسريرين', 2, '2 single beds', 26, 'City', 290, '1562438668-bcf0ca6578f0', ['wifi', 'ac', 'tv', 'parking'], 12, 'Clean twin room with parking.')],
                []),
        ];
    }

    /** @param list<array<string, mixed>> $rooms @param list<array{0: string, 1: string, 2: int}> $extras */
    private static function h(string $city, string $name, string $nameAr, string $district, int $stars, float $lat, float $lng, string $photo,
        string $description, string $descriptionAr, array $rooms, array $extras, bool $live = true): array
    {
        return [
            'live' => $live,
            'hotel' => [
                'name' => $name,
                'name_ar' => $nameAr,
                'city' => $city,
                'district' => $district,
                'country' => 'Saudi Arabia',
                'address' => $district . ', ' . $city,
                'description' => $description,
                'description_ar' => $descriptionAr,
                'star_rating' => $stars,
                'cover_image' => self::photo($photo),
                'latitude' => $lat,
                'longitude' => $lng,
                'phone' => '+9661' . str_pad((string) (crc32($name) % 100000000), 8, '0', STR_PAD_LEFT),
                'email' => 'reservations@' . strtolower((string) preg_replace('/[^a-z]/i', '', $name)) . '.test',
                'legal_name' => $name . ' Company',
                'vat_number' => '3' . str_pad((string) (crc32($name . 'vat') % 10000000000000), 13, '0', STR_PAD_LEFT) . '3',
                'check_in_time' => $stars >= 5 ? '15:00' : '14:00',
                'check_out_time' => '12:00',
                'free_cancellation_hours' => $stars >= 6 ? 72 : ($stars >= 4 ? 48 : 24),
            ],
            'rooms' => $rooms,
            'extras' => $extras,
        ];
    }

    public static function photo(string $id): string
    {
        return self::U . $id;
    }
}
