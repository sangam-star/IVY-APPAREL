<?php

function getNepalProvinces() {
    return [
        1 => 'Koshi Pradesh',
        2 => 'Madhesh Pradesh',
        3 => 'Bagmati Pradesh',
        4 => 'Gandaki Pradesh',
        5 => 'Lumbini Pradesh',
        6 => 'Karnali Pradesh',
        7 => 'Sudurpashchim Pradesh',
    ];
}

function getNepalDistricts() {
    return [
        1 => ['Bhojpur', 'Dhankuta', 'Ilam', 'Jhapa', 'Khotang', 'Morang', 'Okhaldhunga', 'Panchthar', 'Sankhuwasabha', 'Solukhumbu', 'Sunsari', 'Taplejung', 'Terhathum', 'Udayapur'],
        2 => ['Bara', 'Dhanusha', 'Mahottari', 'Parsa', 'Rautahat', 'Saptari', 'Sarlahi', 'Siraha'],
        3 => ['Bhaktapur', 'Chitwan', 'Dhading', 'Dolakha', 'Kathmandu', 'Kavrepalanchok', 'Lalitpur', 'Makwanpur', 'Nuwakot', 'Ramechhap', 'Rasuwa', 'Sindhuli', 'Sindhupalchok'],
        4 => ['Baglung', 'Gorkha', 'Kaski', 'Lamjung', 'Manang', 'Mustang', 'Myagdi', 'Nawalpur', 'Parvat', 'Syangja', 'Tanahun'],
        5 => ['Arghakhanchi', 'Banke', 'Bardiya', 'Dang', 'Eastern Rukum', 'Gulmi', 'Kapilvastu', 'Parasi', 'Palpa', 'Pyuthan', 'Rolpa', 'Rupandehi'],
        6 => ['Dailekh', 'Dolpa', 'Humla', 'Jajarkot', 'Jumla', 'Kalikot', 'Mugu', 'Salyan', 'Surkhet', 'Western Rukum'],
        7 => ['Achham', 'Baitadi', 'Bajhang', 'Bajura', 'Dadeldhura', 'Darchula', 'Doti', 'Kailali', 'Kanchanpur'],
    ];
}

function getNepalMunicipalities() {
    return [
        // --- Koshi Pradesh (1) ---
        'Bhojpur' => ['Bhojpur', 'Shadananda', 'Tyamke Maiyum', 'Ramprasad Rai', 'Hatuwagadhi', 'Pauwadungma', 'Arun'],
        'Dhankuta' => ['Dhankuta', 'Pakhribas', 'Mahalaxmi', 'Sangurigadhi', 'Chhathar Jorpati', 'Chaubise', 'Sahidbhumi', 'Khalsa Chhintang Sahidbhumi'],
        'Ilam' => ['Ilam', 'Deumai', 'Mangsebung', 'Chulachuli', 'Mai', 'Suryodaya', 'Sandakpur', 'Fakphokthum', 'Maijogmai'],
        'Jhapa' => ['Mechinagar', 'Birtamod', 'Arjundhara', 'Kankai', 'Shivasatakshi', 'Gauradaha', 'Damak', 'Bhadrapur', 'Buddhashanti', 'Haldibari', 'Kamal', 'Gauriganj', 'Barhadashi', 'Jhapa'],
        'Khotang' => ['Diktel Rupakot Majhuwagadhi', 'Halesi Tuwachung', 'Khotehang', 'Dipakshil', 'Aiselukharka', 'Jantedhunga', 'Kepilasgadhi', 'Barahapokhari', 'Rawa Beshi', 'Sakela'],
        'Morang' => ['Biratnagar', 'Belbari', 'Letang', 'Pathari Shanishchare', 'Rangeli', 'Sundar Haraicha', 'Ratuwamai', 'Uralabari', 'Miklajung', 'Kerabari', 'Jahada', 'Dhanpalthan', 'Gramthan', 'Budhiganga', 'Katahari'],
        'Okhaldhunga' => ['Siddhicharan', 'Khijidemba', 'Champadevi', 'Chishankhugadhi', 'Manebhanjyang', 'Moluwa', 'Likhu', 'Sunkoshi'],
        'Panchthar' => ['Phidim', 'Miklajung', 'Phalelung', 'Phalgunanda', 'Hilihang', 'Kummayak', 'Tumbewah', 'Yangwarak'],
        'Sankhuwasabha' => ['Khandbari', 'Chainpur', 'Madi', 'Panchkhapan', 'Dharmadevi', 'Makalu', 'Silichong', 'Sabhapokhari', 'Chichila', 'Bhotkhola'],
        'Solukhumbu' => ['Solu Dudhkunda', 'Khumbu Pasanglhamu', 'Sotang', 'Mahakulung', 'Likhu Pike', 'Necha Salyan', 'Dhudha Koushika'],
        'Sunsari' => ['Dharan', 'Itahari', 'Inaruwa', 'Duhabi', 'Gadhi', 'Barahachhetra', 'Ramdhuni', 'Koshi', 'Harinagara', 'Dewanganj', 'Bhokraha Narsing'],
        'Taplejung' => ['Phungling', 'Aathrai Tribeni', 'Sidingwa', 'Phaktanglung', 'Mikwakhola', 'Meringden', 'Maiwakhola', 'Pathivara Yangwarak', 'Sirijangha'],
        'Terhathum' => ['Myanglung', 'Laligurans', 'Phedap', 'Menchhayayem', 'Chhathar', 'Aathrai'],
        'Udayapur' => ['Gaighat', 'Chaudandigadhi', 'Beltar Basaha', 'Triyuga', 'Katari', 'Limchungbung', 'Rautamai', 'Tapli', 'Udayapurgadhi'],
        // --- Madhesh Pradesh (2) ---
        'Bara' => ['Kalaiya', 'Jitpur Simara', 'Mahagadhimai', 'Simraungadh', 'Kolhabi', 'Nijgadh', 'Pheta', 'Prasauni', 'Bishrampur', 'Kawasoti', 'Karaiyamai', 'Devtal', 'Baragadhi', 'Parwanipur', 'Aadarsha Kotwal', 'Sujanpur'],
        'Dhanusha' => ['Janakpur', 'Dhanushadham', 'Mithila Bihari', 'Sabaila', 'Hansapur', 'Kamala', 'Mithila', 'Nagarain', 'Lakshminiya', 'Bateshwar', 'Shahidnagar', 'Chhireshwarnath', 'Ganeshman Charnath', 'Dhanauji', 'Aurahi'],
        'Mahottari' => ['Jaleshwar', 'Bardibas', 'Gaushala', 'Ramgopalpur', 'Balawa', 'Pipra', 'Samsi', 'Manra Siswa', 'Aurahi', 'Mahottari', 'Loharpatti', 'Ekadar', 'Sonama', 'Matai', 'Bhangaha'],
        'Parsa' => ['Birgunj', 'Bahudarmai', 'Parsagadhi', 'Pokhariya', 'Kalikamai', 'Sakhuwa Prasauni', 'Bindabasini', 'Chhipaharmai', 'Dharmapur', 'Jagarnathpur', 'Jirabhawani', 'Paterwa Sugauli', 'Pakahamainpur'],
        'Rautahat' => ['Gaur', 'Chandrapur', 'Garuda', 'Paroha', 'Dewahi Gonahi', 'Brindaban', 'Rajpur', 'Gadhimai', 'Phatuwa Bijayapur', 'Ishanath', 'Madhav Narayan', 'Baudhimai', 'Durga Bhagwati', 'Mangalsen', 'Yamunamai', 'Rajdevi'],
        'Saptari' => ['Rajbiraj', 'Bodebarsain', 'Hanumannagar Kalankini', 'Saptakoshi', 'Sambhunath', 'Rupani', 'Bishnupur', 'Tilathi Koiladi', 'Sharda', 'Surunga', 'Balan Bihul', 'Agnisair Krishna Savaran', 'Kanchanpur', 'Mahadeva', 'Rajgadh', 'Dakneshwori', 'Chhinnamasta'],
        'Sarlahi' => ['Malangwa', 'Lalbandi', 'Haripurwa', 'Ishworpur', 'Harion', 'Balara', 'Barahathawa', 'Bishnu', 'Godaita', 'Kabilasi', 'Chakraghatta', 'Chandranagar', 'Ramnagar', 'Parsa', 'Kaudena', 'Basbariya', 'Bramhapuri'],
        'Siraha' => ['Siraha', 'Lahan', 'Dhanagadhimai', 'Golbazar', 'Mirchaiya', 'Naraha', 'Karjanha', 'Bariyarpatti', 'Aurahi', 'Sukhipur', 'Bhagawanpur', 'Sakhuwanankarkatti', 'Kalyanpur Chamber', 'Bishnupur', 'Arnama'],
        // --- Bagmati Pradesh (3) ---
        'Bhaktapur' => ['Bhaktapur', 'Changunarayan', 'Suryabinayak', 'Madhyapur Thimi'],
        'Chitwan' => ['Bharatpur', 'Ratnanagar', 'Khairhani', 'Kalika', 'Madi', 'Ichchhakamana', 'Gardi'],
        'Dhading' => ['Dhading Besi', 'Nilkhantha', 'Jwalamukhi', 'Benighat Rorang', 'Gajuri', 'Galchi', 'Gangajamuna', 'Thakre', 'Netrawati', 'Tripurasundari', 'Siddhalek', 'Rubi Valley', 'Khaniyabash'],
        'Dolakha' => ['Bhimeshwor', 'Jiri', 'Kalinchok', 'Melung', 'Baiteshwar', 'Tamakoshi', 'Shailung', 'Bigu', 'Gaurishankar'],
        'Kathmandu' => ['Kathmandu', 'Kirtipur', 'Budhanilkantha', 'Chandragiri', 'Dakshinkali', 'Gokarneshwar', 'Kageshwari Manohara', 'Nagarjun', 'Shankharapur', 'Tarakeshwar', 'Tokha', 'Dauchadwar', 'Kapan'],
        'Kavrepalanchok' => ['Dhulikhel', 'Banepa', 'Panauti', 'Namobuddha', 'Mandan Deupur', 'Panchkhal', 'Temal', 'Khanikhola', 'Bethanchok', 'Bhumlu', 'Mahabharat', 'Roshi'],
        'Lalitpur' => ['Lalitpur', 'Godawari', 'Mahalaxmi', 'Konjyosom', 'Bagmati'],
        'Makwanpur' => ['Hetauda', 'Thaha', 'Makwanpurgadhi', 'Kailash', 'Indrasarowar', 'Bhairav', 'Raksirang', 'Manahari', 'Bagmati'],
        'Nuwakot' => ['Bidur', 'Belkotgadhi', 'Kakani', 'Panchakanya', 'Likhu', 'Dupcheshwar', 'Shivapuri', 'Tadi', 'Suryagadhi', 'Kispang'],
        'Ramechhap' => ['Manthali', 'Ramechhap', 'Khaniyapani', 'Doramba', 'Gokulganga', 'Likhu Tamakoshi', 'Sunapati', 'Umakunda', 'Khadadevi'],
        'Rasuwa' => ['Amargadhi', 'Dhunche', 'Gosaikunda', 'Kalika', 'Naukunda', 'Parbatikunda', 'Uttargaya'],
        'Sindhuli' => ['Kamalamai', 'Dudhauli', 'Sunkoshi', 'Ghyanglekh', 'Hariharpur', 'Tinpatan', 'Phikkal', 'Bahadurpur', 'Shailung'],
        'Sindhupalchok' => ['Chautara', 'Melamchi', 'Indrawati', 'Barhabise', 'Balephi', 'Bhotekoshi', 'Lisangkhu Pakhar', 'Helambu', 'Sunkoshi', 'Jugal', 'Tripurasundari'],
        // --- Gandaki Pradesh (4) ---
        'Baglung' => ['Baglung', 'Galkot', 'Jaimini', 'Dhorpatan', 'Bareng', 'Bonijgadh', 'Kanthekhola', 'Tamankhola', 'Tarakhola', 'Nisikhola', 'Badigad'],
        'Gorkha' => ['Gorkha', 'Palungtar', 'Sulikot', 'Siranchok', 'Ajirkot', 'Bhimsen', 'Aarughat', 'Gandaki', 'Sahid Lakhan', 'Chum Nubri', 'Dharche'],
        'Kaski' => ['Pokhara', 'Annapurna', 'Machhapuchchhre', 'Madi', 'Rupa'],
        'Lamjung' => ['Besisahar', 'Madhya Nepal', 'Rainas', 'Sundarbazar', 'Kwholasothar', 'Marsyangdi', 'Dordi', 'Dudhpokhari'],
        'Manang' => ['Chame', 'Nason', 'Narpa Bhumi', 'Manang Ngisyang'],
        'Mustang' => ['Jomsom', 'Lo Ghekar Damodarkunda', 'Thasang', 'Barhagaun Muktichhetra', 'Dalome', 'Gharapjhong', 'Lomanthang'],
        'Myagdi' => ['Beni', 'Annapurna', 'Raghuganga', 'Dhaulagiri', 'Mangala', 'Malika'],
        'Nawalpur' => ['Kawasoti', 'Gaindakot', 'Devachuli', 'Madhyabindu', 'Baudikali', 'Bulingtar', 'Binayi Tribeni', 'Sarawal', 'Hupsekot'],
        'Parvat' => ['Kusma', 'Phalewas', 'Jaljala', 'Paiyun', 'Mahashila', 'Modi', 'Bihadi'],
        'Syangja' => ['Putalibazar', 'Waling', 'Galyang', 'Chapakot', 'Bheerkot', 'Arjunchaupari', 'Kaligandaki', 'Harinas'],
        'Tanahun' => ['Damauli', 'Bhanu', 'Byas', 'Shuklagandaki', 'Anbukhaireni', 'Rhishing', 'Ghiring', 'Madhya Nepal', 'Bandipur', 'Myagde', 'Devghat'],
        // --- Lumbini Pradesh (5) ---
        'Arghakhanchi' => ['Sandhikharka', 'Shitaganga', 'Bhumekasthan', 'Chhatradev', 'Panini', 'Malarani'],
        'Banke' => ['Nepalgunj', 'Kohalpur', 'Narainapur', 'Rapti Sonari', 'Baijanath', 'Khajura', 'Duduwa', 'Janaki'],
        'Bardiya' => ['Gulariya', 'Rajapur', 'Madhuban', 'Thakurbaba', 'Bansgadhi', 'Barbardiya', 'Geruwa', 'Badhaiyatal'],
        'Dang' => ['Ghorahi', 'Tulsipur', 'Lamahi', 'Gadhawa', 'Rajpur', 'Shantinagar', 'Rapti', 'Dangisharan', 'Gadawa'],
        'Eastern Rukum' => ['Rukumkot', 'Sisne', 'Putha Uttarganga', 'Bhume'],
        'Gulmi' => ['Resunga', 'Musikot', 'Isma', 'Malika', 'Chandrakot', 'Satyawati', 'Dhurkot', 'Madane', 'Kali Gandaki', 'Chhatrakot', 'Ruru'],
        'Kapilvastu' => ['Kapilvastu', 'Banganga', 'Buddhabhumi', 'Shivaraj', 'Krishnanagar', 'Maharajgunj', 'Yashodhara', 'Suddhodhan', 'Mayadevi'],
        'Parasi' => ['Bardaghat', 'Ramgram', 'Sunwal', 'Susta', 'Pratapur', 'Palhinandan'],
        'Palpa' => ['Tansen', 'Rampur', 'Mathagadhi', 'Ribdikot', 'Tinau', 'Bagnaskali', 'Purbakhola', 'Rambha', 'Nisdi'],
        'Pyuthan' => ['Pyuthan', 'Swargadwari', 'Naubahini', 'Mallarani', 'Mandavi', 'Gaumukhi', 'Sarumarani', 'Ayirawati', 'Jhimruk'],
        'Rolpa' => ['Liwang', 'Rolpa', 'Sunil', 'Gangadev', 'Madi', 'Sunchhahari', 'Runtigadhi', 'Sukidaha', 'Pariwartan', 'Thawang', 'Duikholi', 'Triveni'],
        'Rupandehi' => ['Butwal', 'Devdaha', 'Lumbini Sanskritik', 'Sainamaina', 'Siddharthanagar', 'Tilottama', 'Siyari', 'Gaidahawa', 'Kanchan', 'Kotahimai', 'Marchawarimai', 'Mayadevi', 'Omsatiya', 'Rohini', 'Samarimai', 'Suddhodhan'],
        // --- Karnali Pradesh (6) ---
        'Dailekh' => ['Narayan', 'Dullu', 'Aathabis', 'Chamunda Bindrasaini', 'Bhagawatimai', 'Bhairabi', 'Naumule', 'Mahabu', 'Thantikandh', 'Gurans'],
        'Dolpa' => ['Thuli Bheri', 'Tripurasundari', 'Dolpo Buddha', 'Shey Phoksundo', 'Jagadulla', 'Mudkechula', 'Kaike'],
        'Humla' => ['Simikot', 'Sarkegad', 'Adanchuli', 'Kharpunath', 'Tanjakot', 'Chankheli', 'Namkha'],
        'Jajarkot' => ['Bheri', 'Chhedagad', 'Kuse', 'Junichande', 'Shivalaya', 'Barekot', 'Nalagad', 'Dali'],
        'Jumla' => ['Chandannath', 'Kartik Swami', 'Sinja', 'Hima', 'Tila', 'Guthichaur', 'Tatopani', 'Patarasi'],
        'Kalikot' => ['Khandachakra', 'Raskot', 'Tilagufa', 'Narharinath', 'Pachaljharana', 'Mahawa', 'Saniverse', 'Palata', 'Sanni Triveni'],
        'Mugu' => ['Chhayanath Rara', 'Mugum Karmarong', 'Soru', 'Khatyad'],
        'Salyan' => ['Shreenagar', 'Bangad Kupinde', 'Bagchaur', 'Kalimati', 'Kumakhya', 'Darma', 'Tribeni', 'Chhatreshwari', 'Siddha Kumakh', 'Kapurkot', 'Sharada'],
        'Surkhet' => ['Birendranagar', 'Bheriganga', 'Chingad', 'Gurbhakot', 'Lekbeshi', 'Panchpuri', 'Simta', 'Barahatal'],
        'Western Rukum' => ['Mushikot', 'Chaurjahari', 'Aathbiskot', 'Sani Bheri', 'Tribeni'],
        // --- Sudurpashchim Pradesh (7) ---
        'Achham' => ['Mangalsen', 'Sanfebagar', 'Kamalbazar', 'Panchadeval Binayak', 'Chaurpati', 'Dhakari', 'Turmakhad', 'Mellekh', 'Bannisthali', 'Jayagadh', 'Ramaroshan'],
        'Baitadi' => ['Dasharathchand', 'Patan', 'Melauli', 'Purchaudi', 'Dilasaini', 'Sigas', 'Pancheshwar', 'Sunarya', 'Shivanath'],
        'Bajhang' => ['Jayaprithvi', 'Bungal', 'Shibnath', 'Chededaha', 'Surnaya', 'Bithadchir', 'Kedarseu', 'Masta', 'Durgathali', 'Talkot', 'Kanda', 'Khaptad Chhanna'],
        'Bajura' => ['Badimalika', 'Himali', 'Budhiganga', 'Swami Kartik', 'Khaptad', 'Gaumul', 'Triveni', 'Jagannath', 'Chhedagad', 'Pandav Gufa'],
        'Dadeldhura' => ['Amargadhi', 'Parshuram', 'Aalitaal', 'Ganayapdhura', 'Bhairab', 'Ajaymeru', 'Nawadurga'],
        'Darchula' => ['Mahakali', 'Lekam', 'Shaily Shikhar', 'Malikarjun', 'Darchula', 'Bhagirath', 'Apihimal', 'Duhu', 'Byas', 'Naugad'],
        'Doti' => ['Dipayal Silgadhi', 'Bogatan Phudsil', 'K I Singh', 'Aadarsha', 'Purbichauki', 'Shikhar', 'Jorayal', 'Sayal', 'Badikedar'],
        'Kailali' => ['Dhangadhi', 'Tikapur', 'Ghodaghodi', 'Lamkichuha', 'Bhajani', 'Godawari', 'Gauriganga', 'Janaki', 'Bardagoriya', 'Mohanyal', 'Joshipur', 'Chure', 'Kailari'],
        'Kanchanpur' => ['Bhimdatta', 'Punarbas', 'Bedkot', 'Mahakali', 'Shuklaphanta', 'Laljhadi', 'Belauri', 'Krishnapur'],
    ];
}
