<?php

declare(strict_types=1);

/*
 * Every kind of animal the platform knows: key => [Arabic, English, icon, breeds].
 * Breeds are written "Arabic = English", separated by commas or new lines.
 */
return [
    'cat' => ['قط', 'Cat', 'cat', <<<'LIST'
        بلدي = Local Shorthair, مختلط = Mixed Breed, شيرازي = Persian, هملايا = Himalayan, سيامي = Siamese, أنغورا تركي = Turkish Angora, وان تركي = Turkish Van
        سكوتش فولد = Scottish Fold, سكوتش ستريت = Scottish Straight, بريطاني قصير الشعر = British Shorthair, بريطاني طويل الشعر = British Longhair
        أمريكي قصير الشعر = American Shorthair, أمريكي خشن الشعر = American Wirehair, أمريكان كيرل = American Curl, أمريكان بوبتيل = American Bobtail
        إكزوتيك قصير الشعر = Exotic Shorthair, ماين كون = Maine Coon, راغدول = Ragdoll, راغامافين = Ragamuffin, بيرمان = Birman, بورمي = Burmese, بورميلا = Burmilla
        بومباي = Bombay, بنغال = Bengal, سافانا = Savannah, سيرينغيتي = Serengeti, أوسيكات = Ocicat, تويغر = Toyger, حبشي = Abyssinian, صومالي = Somali
        سفينكس = Sphynx, دونسكوي = Donskoy, بيتربالد = Peterbald, ديفون ريكس = Devon Rex, كورنيش ريكس = Cornish Rex, سيلكيرك ريكس = Selkirk Rex, لابيرم = LaPerm
        أزرق روسي = Russian Blue, سيبيري = Siberian, نيفا ماسكاراد = Neva Masquerade, غابات النرويج = Norwegian Forest Cat, شارترو = Chartreux, كورات = Korat
        شرقي قصير الشعر = Oriental Shorthair, شرقي طويل الشعر = Oriental Longhair, بالينيز = Balinese, تونكينيز = Tonkinese, هافانا براون = Havana Brown, سنغافورة = Singapura
        مانكس = Manx, سيمريك = Cymric, بوبتيل ياباني = Japanese Bobtail, بوبتيل كوريلي = Kurilian Bobtail, مانشكين = Munchkin, سنوشو = Snowshoe
        ماو مصري = Egyptian Mau, ماو عربي = Arabian Mau, شانتيلي = Chantilly-Tiffany, شاوسي = Chausie, بيكسي بوب = Pixiebob, ليكوي = Lykoi, أوروبي قصير الشعر = European Shorthair, نبيلونغ = Nebelung
        LIST],
    'dog' => ['كلب', 'Dog', 'dog', <<<'LIST'
        بلدي = Local Breed, مختلط = Mixed Breed, سلوقي = Saluki, سلوقي مغربي = Sloughi, كنعاني = Canaan Dog, كانغال = Kangal, أكباش = Akbash, راعي الأناضول = Anatolian Shepherd
        راعي ألماني = German Shepherd, مالينو = Belgian Malinois, تيرفورين = Belgian Tervuren, راعي بلجيكي = Belgian Sheepdog, راعي قوقازي = Caucasian Shepherd, راعي آسيا الوسطى = Central Asian Shepherd
        راعي أبيض سويسري = White Swiss Shepherd, راعي أسترالي = Australian Shepherd, راعي شيتلاند = Shetland Sheepdog, راعي إنكليزي قديم = Old English Sheepdog, بوردر كولي = Border Collie, كولي = Rough Collie
        ماشية أسترالي = Australian Cattle Dog, بويرون = Beauceron, برياد = Briard, بولي = Puli, كوفاز = Kuvasz, كوموندور = Komondor, ماريما = Maremma Sheepdog
        غولدن ريتريفر = Golden Retriever, لابرادور = Labrador Retriever, ريتريفر مسطح الشعر = Flat-Coated Retriever, ريتريفر مجعد = Curly-Coated Retriever, تشيسابيك باي = Chesapeake Bay Retriever, تولر = Nova Scotia Duck Tolling Retriever
        كوكر سبانيل = English Cocker Spaniel, كوكر أمريكي = American Cocker Spaniel, سبرينغر سبانيل = English Springer Spaniel, بريتاني = Brittany, كافالير كينغ تشارلز = Cavalier King Charles Spaniel
        بوينتر إنكليزي = English Pointer, بوينتر ألماني قصير الشعر = German Shorthaired Pointer, بوينتر ألماني خشن الشعر = German Wirehaired Pointer, سيتر إنكليزي = English Setter, سيتر إيرلندي = Irish Setter, سيتر غوردن = Gordon Setter
        فيزلا = Vizsla, وايمارانر = Weimaraner, كلب ماء برتغالي = Portuguese Water Dog, كلب ماء إسباني = Spanish Water Dog, لاغوتو رومانيولو = Lagotto Romagnolo
        هاسكي = Siberian Husky, مالاموت = Alaskan Malamute, ساموييد = Samoyed, أكيتا ياباني = Akita Inu, أكيتا أمريكي = American Akita, شيبا = Shiba Inu, تشاو تشاو = Chow Chow, سبيتز ألماني = German Spitz, سبيتز ياباني = Japanese Spitz
        بوميرانيان = Pomeranian, كيسهوند = Keeshond, باسنجي = Basenji, لايكا = Laika, إسكيمو أمريكي = American Eskimo Dog, كلب الذئب التشيكي = Czechoslovakian Wolfdog
        روت وايلر = Rottweiler, دوبرمان = Doberman, بوكسر = Boxer, غريت دان = Great Dane, ماستيف إنكليزي = English Mastiff, بول ماستيف = Bullmastiff, ماستيف تيبتي = Tibetan Mastiff, ماستيف نابولي = Neapolitan Mastiff
        كاني كورسو = Cane Corso, دوغ دو بوردو = Dogue de Bordeaux, دوغو أرجنتينو = Dogo Argentino, بريسا كناريو = Presa Canario, فيلا برازيلي = Fila Brasileiro, بويربول = Boerboel, سان برنار = Saint Bernard
        جبل برن = Bernese Mountain Dog, نيوفاوندلاند = Newfoundland, جبال البرانس = Great Pyrenees, ليونبرغر = Leonberger, شنوزر عملاق = Giant Schnauzer, شنوزر متوسط = Standard Schnauzer, شنوزر صغير = Miniature Schnauzer
        بيتبول = American Pit Bull Terrier, ستافوردشير أمريكي = American Staffordshire Terrier, ستافوردشير بول تيرير = Staffordshire Bull Terrier, بول تيرير = Bull Terrier, أمريكان بولي = American Bully
        بولدوغ إنكليزي = English Bulldog, بولدوغ فرنسي = French Bulldog, بولدوغ أمريكي = American Bulldog, بوسطن تيرير = Boston Terrier, بج = Pug, شاربي = Shar Pei
        جاك راسل = Jack Russell Terrier, فوكس تيرير = Fox Terrier, إيرديل تيرير = Airedale Terrier, يوركشير = Yorkshire Terrier, وست هايلاند = West Highland White Terrier, تيرير اسكتلندي = Scottish Terrier
        كيرن تيرير = Cairn Terrier, بيدلينغتون = Bedlington Terrier, تيرير روسي أسود = Black Russian Terrier, سيلكي تيرير = Silky Terrier, بينشر صغير = Miniature Pinscher
        بيغل = Beagle, باسيت هاوند = Basset Hound, بلودهاوند = Bloodhound, داشهند = Dachshund, غريهاوند = Greyhound, ويبيت = Whippet, غريهاوند إيطالي = Italian Greyhound, أفغاني = Afghan Hound, بورزوي = Borzoi
        ذئبي إيرلندي = Irish Wolfhound, روديسيان = Rhodesian Ridgeback, فوكس هاوند = Foxhound, كونهاوند = Coonhound, أزواخ = Azawakh, دلماسي = Dalmatian
        بودل كبير = Standard Poodle, بودل صغير = Miniature Poodle, بودل توي = Toy Poodle, مالتيز = Maltese, مالتيبو = Maltipoo, شيتزو = Shih Tzu, لاسا أبسو = Lhasa Apso, بيشون = Bichon Frise, هافانيز = Havanese
        كوتون دو توليار = Coton de Tulear, شيواوا = Chihuahua, بابيون = Papillon, بكيني = Pekingese, ذقن ياباني = Japanese Chin, تيرير تيبتي = Tibetan Terrier, متوّج صيني = Chinese Crested
        كورجي بمبروك = Pembroke Welsh Corgi, كورجي كارديغان = Cardigan Welsh Corgi, غولدن دودل = Goldendoodle, لابرادودل = Labradoodle, كوكابو = Cockapoo
        LIST],
    'bird' => ['عصفور', 'Songbird', 'bird', <<<'LIST'
        كناري = Canary, كناري بلدي = Local Canary, كناري غلوستر = Gloster Canary, كناري موزاييك = Mosaic Canary, كناري بوردر = Border Canary, كناري يوركشير = Yorkshire Canary, كناري هولندي = Frill Canary
        حسون = European Goldfinch, هجين حسون وكناري = Goldfinch Mule, خضير = European Greenfinch, تفاحي = Common Linnet, نعار = European Serin, شرشور = Chaffinch, بلبل = White-eared Bulbul, بلبل أحمر = Red-whiskered Bulbul
        زيبرا = Zebra Finch, جولديان = Gouldian Finch, سوسايتي = Society Finch, جافا = Java Sparrow, ستار فينش = Star Finch, كوردون بلو = Cordon-bleu Finch, ماينا = Hill Myna, سمان = Quail, حجل = Chukar Partridge, عندليب = Nightingale, شحرور = Blackbird
        LIST],
    'parrot' => ['ببغاء', 'Parrot', 'feather', <<<'LIST'
        بادجي = Budgerigar, بادجي إنكليزي = English Budgie, كوكتيل = Cockatiel, روز فيشر = Fischer's Lovebird, روز وجه وردي = Rosy-faced Lovebird, روز مقنّع = Masked Lovebird
        كاسكو رمادي = African Grey, كاسكو تيمنيه = Timneh Grey, درة هندية = Indian Ringneck, درة إسكندرية = Alexandrine Parakeet, درة كويكر = Quaker Parrot
        كوكاتو أبيض = Umbrella Cockatoo, كوكاتو كبريتي = Sulphur-crested Cockatoo, كوكاتو غالا = Galah, كوكاتو غوفين = Goffin's Cockatoo, كوكاتو مولوكاني = Moluccan Cockatoo
        ماكاو أزرق وذهبي = Blue-and-gold Macaw, ماكاو قرمزي = Scarlet Macaw, ماكاو أخضر الجناح = Green-winged Macaw, ماكاو هياسنث = Hyacinth Macaw, ماكاو هان = Hahn's Macaw
        أمازون أزرق الجبهة = Blue-fronted Amazon, أمازون أصفر الرأس = Yellow-headed Amazon, أمازون برتقالي الجناح = Orange-winged Amazon, كونيور الشمس = Sun Conure, كونيور أخضر الخد = Green-cheeked Conure, كونيور جنداي = Jenday Conure, كونيور ناندي = Nanday Conure
        إكليكتوس = Eclectus, سنغالي = Senegal Parrot, لوري قوس قزح = Rainbow Lorikeet, روزيلا = Rosella, كايك = Caique, بايونوس = Pionus, باروتليت = Parrotlet, كاكاريكي = Kakariki
        LIST],
    'pigeon' => ['حمام', 'Pigeon', 'feather', <<<'LIST'
        بلدي = Local Pigeon, زاجل = Racing Homer, شامي = Damascene, كشاش = Tippler, قلّاب = Tumbler, رولر = Roller, هزاز = Fantail, يعقوبي = Jacobin, كينغ = King, نفاخ = Pouter, بوخاري = Bokhara Trumpeter
        قطيفي = Archangel, مودينا = Modena, فريلباك = Frillback, كابوتشين = Old Dutch Capuchine, أورينتال فريل = Oriental Frill, لاحوري = Lahore, عباسي = Abbasi, مصري سويفت = Egyptian Swift, كاريير إنكليزي = English Carrier
        سترايسر = Strasser, روماني = Runt, كارنو = Carneau, يمام مطوق = Collared Dove, يمام ضاحك = Laughing Dove, يمام ماسي = Diamond Dove
        LIST],
    'falcon' => ['طير جارح', 'Bird of prey', 'owl', <<<'LIST'
        شاهين = Peregrine Falcon, حر = Saker Falcon, جير = Gyrfalcon, وكري = Lanner Falcon, عوسق = Common Kestrel, هجين جير وشاهين = Gyr-Peregrine Hybrid, هجين جير وحر = Gyr-Saker Hybrid
        باز = Goshawk, باشق = Sparrowhawk, صقر هاريس = Harris's Hawk, حوام = Buzzard, عقاب ذهبي = Golden Eagle, بومة مخازن = Barn Owl, بوم نسارية = Eurasian Eagle-Owl
        LIST],
    'chicken' => ['دجاج', 'Chicken', 'egg', <<<'LIST'
        بلدي = Local Chicken, براهما = Brahma, كوشين = Cochin, سيلكي = Silkie, لوغهورن = Leghorn, رود آيلاند أحمر = Rhode Island Red, بلايموث روك = Plymouth Rock, ساسكس = Sussex, أوربينغتون = Orpington, أسترالورب = Australorp
        واياندوت = Wyandotte, ماران = Marans, أميراوكانا = Ameraucana, فيومي = Fayoumi, بانتام = Bantam, سيبرايت = Sebright, بولندي = Polish, فينيكس = Phoenix, هندي مقاتل = Asil, شامو = Shamo, هامبورغ = Hamburg, منوركا = Minorca, فروج = Broiler
        LIST],
    'waterfowl' => ['بط وإوز وحبش', 'Ducks, geese and turkeys', 'egg', <<<'LIST'
        بط بلدي = Local Duck, بط بكيني = Pekin Duck, بط مسكوفي = Muscovy Duck, بط برّي = Mallard, بط عدّاء هندي = Indian Runner Duck, بط خاكي = Khaki Campbell, بط ماندرين = Mandarin Duck, بط روان = Rouen Duck
        إوز بلدي = Local Goose, إوز صيني = Chinese Goose, إوز تولوز = Toulouse Goose, إوز إمدن = Embden Goose, حبش بلدي = Local Turkey, حبش برونزي = Bronze Turkey, حبش أبيض = White Turkey
        دجاج فرعون = Guineafowl, طاووس هندي = Indian Peafowl, طاووس أبيض = White Peafowl, تدرج ذهبي = Golden Pheasant, تدرج شائع = Common Pheasant, بجع = Mute Swan
        LIST],
    'rabbit' => ['أرنب', 'Rabbit', 'rabbit', <<<'LIST'
        بلدي = Local Rabbit, مختلط = Mixed Breed, هولندي = Dutch, هولاند لوب = Holland Lop, ميني لوب = Mini Lop, لوب فرنسي = French Lop, لوب إنكليزي = English Lop, قزم هولندي = Netherland Dwarf, ليون هيد = Lionhead
        أنغورا إنكليزي = English Angora, أنغورا فرنسي = French Angora, جيرزي وولي = Jersey Wooly, ريكس = Rex, ميني ريكس = Mini Rex, عملاق فلمنكي = Flemish Giant, نيوزيلندي أبيض = New Zealand White, كاليفورني = Californian
        شينشيلا = Chinchilla Rabbit, هوتوت = Dwarf Hotot, أرلكان = Harlequin, هملايا = Himalayan Rabbit, فضي = Silver, بابيون = Checkered Giant, بلجيكي = Belgian Hare, ساتان = Satin, تان = Tan
        LIST],
    'fish' => ['سمك', 'Fish', 'fish', <<<'LIST'
        ذهبية شائعة = Common Goldfish, ذهبية أوراندا = Oranda, ذهبية رانشو = Ranchu, ذهبية فانتيل = Fantail Goldfish, ذهبية تلسكوب = Telescope Goldfish, ذهبية شوبنكن = Shubunkin, كوي = Koi
        بيتا = Betta, غوبي = Guppy, مولي = Molly, بلاتي = Platy, سيف الذيل = Swordtail, نيون تترا = Neon Tetra, كاردينال تترا = Cardinal Tetra, تترا أسود = Black Skirt Tetra, زيبرا دانيو = Zebra Danio, راسبورا = Harlequin Rasbora
        إنجل = Freshwater Angelfish, ديسكس = Discus, أوسكار = Oscar, فلاور هورن = Flowerhorn, ببغاء الدم = Blood Parrot Cichlid, راميريزي = Ram Cichlid, سيكليد مالاوي = Malawi Cichlid, سيكليد تنجانيقا = Tanganyika Cichlid, كونفيكت = Convict Cichlid
        غورامي = Gourami, غورامي قزم = Dwarf Gourami, باربوس نمر = Tiger Barb, باربوس كرزي = Cherry Barb, قرش أحمر الذيل = Red Tail Shark, قرش بالا = Bala Shark, أروانا = Arowana, بيرانا = Piranha
        كوريدوراس = Corydoras, بليكو = Pleco, أنسيستروس = Bristlenose Pleco, لوتش كلاون = Clown Loach, أكل الطحالب = Siamese Algae Eater, قوس قزح = Rainbowfish, كيلي = Killifish
        سمكة المهرج = Clownfish, تانغ أزرق = Blue Tang, تانغ أصفر = Yellow Tang, داميزل = Damselfish, فراشة = Butterflyfish, أسد = Lionfish, فرس البحر = Seahorse
        LIST],
    'hamster' => ['هامستر', 'Hamster', 'rat', 'سوري ذهبي = Syrian Hamster, سوري طويل الشعر = Teddy Bear Hamster, قزم روسي = Campbell\'s Dwarf Hamster, أبيض شتوي = Winter White Hamster, روبوروفسكي = Roborovski Hamster, صيني = Chinese Hamster'],
    'guinea_pig' => ['خنزير غينيا', 'Guinea pig', 'rat', <<<'LIST'
        أمريكي = American Guinea Pig, حبشي = Abyssinian Guinea Pig, بيروفي = Peruvian Guinea Pig, تيدي = Teddy Guinea Pig, تيكسل = Texel Guinea Pig, شيلتي = Silkie Guinea Pig, متوّج = White Crested Guinea Pig
        ريكس = Rex Guinea Pig, سكيني = Skinny Pig, كورونيه = Coronet Guinea Pig, هملايا = Himalayan Guinea Pig
        LIST],
    'rodent' => ['قوارض صغيرة', 'Small rodents', 'rat', <<<'LIST'
        فأر زينة = Fancy Mouse, جرذ زينة = Fancy Rat, جرذ دامبو = Dumbo Rat, جربوع منغولي = Mongolian Gerbil, جربوع سوري = Syrian Jerboa, شينشيلا = Chinchilla, شينشيلا أنغورا = Angora Chinchilla, ديغو = Degu
        LIST],
    'squirrel' => ['سنجاب', 'Squirrel', 'squirrel', 'سنجاب فارسي = Persian Squirrel, سنجاب أحمر = Red Squirrel, سنجاب سيبيري = Siberian Chipmunk, سنجاب كوري = Korean Chipmunk, سنجاب طائر = Flying Squirrel, شوغر غلايدر = Sugar Glider'],
    'hedgehog' => ['قنفذ وابن مقرض', 'Hedgehog and ferret', 'hedgehog', 'قنفذ أفريقي قزم = African Pygmy Hedgehog, قنفذ طويل الأذن = Long-eared Hedgehog, قنفذ أبيض البطن = Southern White-breasted Hedgehog, ابن مقرض = Ferret, ابن مقرض أبيض = Albino Ferret, ابن مقرض أنغورا = Angora Ferret'],
    'turtle' => ['سلحفاة', 'Turtle', 'turtle', <<<'LIST'
        برية يونانية = Greek Tortoise, هيرمان = Hermann's Tortoise, روسية = Russian Tortoise, سولكاتا = Sulcata Tortoise, نجمة هندية = Indian Star Tortoise, مصرية = Egyptian Tortoise, ليوبارد = Leopard Tortoise
        حمراء الأذن = Red-eared Slider, صفراء البطن = Yellow-bellied Slider, مائية بلقانية = Balkan Pond Turtle, مائية قزوينية = Caspian Turtle, خريطة = Map Turtle, مسك = Musk Turtle, ناعمة الصدفة = Softshell Turtle
        LIST],
    'reptile' => ['زواحف', 'Reptile', 'chameleon', <<<'LIST'
        وزغ نمري = Leopard Gecko, وزغ متوّج = Crested Gecko, تنين ملتح = Bearded Dragon, إغوانا خضراء = Green Iguana, حرباء محجبة = Veiled Chameleon, حرباء متوسطية = Mediterranean Chameleon, ضب = Spiny-tailed Lizard, ورل = Savannah Monitor, تيغو = Tegu, سقنقور أزرق اللسان = Blue-tongued Skink
        بايثون كروي = Ball Python, بايثون بورمي = Burmese Python, بايثون شبكي = Reticulated Python, بوا = Boa Constrictor, أفعى الذرة = Corn Snake, أفعى ملكية = Kingsnake, أفعى الحليب = Milk Snake
        LIST],
    'amphibian' => ['برمائيات', 'Amphibian', 'frog-face', 'ضفدع أخضر = Green Tree Frog, ضفدع باكمان = Pacman Frog, ضفدع أفريقي قزم = African Dwarf Frog, ضفدع أحمر العين = Red-eyed Tree Frog, أكسولوتل = Axolotl, سلمندر ناري = Fire Salamander, سمندل = Newt, علجوم أخضر = Green Toad'],
    'invertebrate' => ['لافقاريات', 'Invertebrate', 'crab', 'حلزون تفاحي = Apple Snail, حلزون أفريقي عملاق = Giant African Snail, جمبري كرزي = Cherry Shrimp, جمبري كريستال = Crystal Shrimp, سلطعون ناسك = Hermit Crab, جراد الماء = Crayfish, رتيلاء = Tarantula, عقرب إمبراطوري = Emperor Scorpion, فرس النبي = Praying Mantis, حشرة عصوية = Stick Insect'],
    'horse' => ['خيل', 'Horse', 'horse-head', <<<'LIST'
        عربي أصيل = Purebred Arabian, عربي كحيلان = Kuhaylan Arabian, عربي صقلاوي = Saqlawi Arabian, عربي عبيان = Abayyan Arabian, عربي حمداني = Hamdani Arabian, عربي هدبان = Hadban Arabian, بلدي = Local Horse, إنكليزي أصيل = Thoroughbred, أنغلو عربي = Anglo-Arabian
        بربري = Barb, أندلسي = Andalusian, لوزيتانو = Lusitano, فريزيان = Friesian, هانوفر = Hanoverian, وارمبلود هولندي = Dutch Warmblood, كوارتر أمريكي = American Quarter Horse, أبالوزا = Appaloosa, أخال تيكي = Akhal-Teke
        ليبيزانر = Lipizzaner, كلايدسدال = Clydesdale, شاير = Shire, بوني شيتلاند = Shetland Pony, بوني ويلزي = Welsh Pony, حصان صغير = Miniature Horse, هافلينغر = Haflinger
        LIST],
    'donkey' => ['حمار وبغل', 'Donkey and mule', 'horse-head', 'بلدي = Local Donkey, شامي = Damascus Donkey, قبرصي = Cyprus Donkey, حساوي = Hassawi Donkey, صغير متوسطي = Miniature Donkey, بغل = Mule'],
    'camel' => ['إبل', 'Camel', 'camel', 'شامية = Shami Camel, خوارة = Khawar Camel, حمر = Homor Camel, وضح = Waddah Camel, مجاهيم = Majaheem Camel, عمانية = Omani Camel, سودانية = Sudani Camel, ذات سنامين = Bactrian Camel, لاما = Llama, ألبكة = Alpaca'],
    'sheep' => ['غنم', 'Sheep', 'sheep', <<<'LIST'
        عواس = Awassi, نعيمي = Naimi, نجدي = Najdi, حري = Harri, تركي = Turkish Sheep, شركسي = Circassian Sheep, رومانوف = Romanov, دوربر = Dorper, ميرينو = Merino, سوفولك = Suffolk, تيكسل = Texel, عساف = Assaf, لاكون = Lacaune
        LIST],
    'goat' => ['ماعز', 'Goat', 'goat', <<<'LIST'
        شامي = Damascus Goat, جبلي سوري = Syrian Mountain Goat, بلدي = Local Goat, سانين = Saanen, ألبي = Alpine, بور = Boer, نوبي = Nubian, أنغورا = Angora Goat, كشمير = Cashmere Goat, توغنبرغ = Toggenburg, لامانشا = LaMancha, قزم أفريقي = Pygmy Goat, نيجيري قزم = Nigerian Dwarf
        LIST],
    'cow' => ['بقر وجاموس', 'Cattle and buffalo', 'cow-head', <<<'LIST'
        شامي = Damascus Cattle, عكشي = Akshi, جولاني = Golani, بلدي = Local Cattle, هولشتاين = Holstein, جيرزي = Jersey, سيمنتال = Simmental, براون سويس = Brown Swiss, مونبليارد = Montbéliarde, أنغوس = Angus, هيرفورد = Hereford, ليموزين = Limousin, شاروليه = Charolais, براهمان = Brahman, جاموس = Water Buffalo
        LIST],
    'monkey' => ['قرد', 'Monkey', 'monkey', 'مارموسيت = Marmoset, كابوشين = Capuchin, سعدان سنجابي = Squirrel Monkey, مكاك ريسوس = Rhesus Macaque, فرفت = Vervet Monkey, تامارين = Tamarin, ليمور = Lemur'],
    'other' => ['نوع آخر', 'Other', 'paw-print', 'ثعلب فنك = Fennec Fox, غزال = Gazelle, راكون = Raccoon, نعام = Ostrich, إيمو = Emu'],
];
