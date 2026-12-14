<?php
declare(strict_types=1);

namespace App\Data;

/** Reference data for Indian geography + country/region mapping. */
final class Geo
{
    public const INDIAN_STATES = [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat', 'Haryana',
        'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
        'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana',
        'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Delhi', 'Jammu and Kashmir', 'Ladakh',
        'Puducherry', 'Chandigarh', 'Andaman and Nicobar Islands', 'Lakshadweep', 'Dadra and Nagar Haveli and Daman and Diu',
    ];

    public const STATE_ALIASES = [
        'orissa' => 'Odisha', 'nct of delhi' => 'Delhi', 'new delhi' => 'Delhi', 'uttaranchal' => 'Uttarakhand',
        'pondicherry' => 'Puducherry', 'j&k' => 'Jammu and Kashmir', 'jammu & kashmir' => 'Jammu and Kashmir',
        'up' => 'Uttar Pradesh', 'mp' => 'Madhya Pradesh', 'tn' => 'Tamil Nadu', 'wb' => 'West Bengal',
        // Common spellings seen on employers' career sites
        'maharastra' => 'Maharashtra', 'maharshtra' => 'Maharashtra', 'chattisgarh' => 'Chhattisgarh', 'chhatisgarh' => 'Chhattisgarh',
        'chhattisgadh' => 'Chhattisgarh', 'jharkand' => 'Jharkhand', 'rajastan' => 'Rajasthan', 'telengana' => 'Telangana',
        'tamilnadu' => 'Tamil Nadu', 'uttarpradesh' => 'Uttar Pradesh', 'madhyapradesh' => 'Madhya Pradesh', 'andhrapradesh' => 'Andhra Pradesh',
        'westbengal' => 'West Bengal', 'orrisa' => 'Odisha', 'karnatka' => 'Karnataka', 'gujrat' => 'Gujarat', 'meghalya' => 'Meghalaya',
    ];

    public const CITY_ALIASES = [
        'bangalore' => 'Bengaluru', 'new york city' => 'New York', 'nyc' => 'New York', 'washington dc' => 'Washington', 'washington d.c.' => 'Washington', 'bombay' => 'Mumbai', 'calcutta' => 'Kolkata', 'madras' => 'Chennai',
        'gurgaon' => 'Gurugram', 'new delhi' => 'Delhi', 'delhi ncr' => 'Delhi', 'ncr' => 'Delhi', 'poona' => 'Pune',
        'trivandrum' => 'Thiruvananthapuram', 'cochin' => 'Kochi', 'baroda' => 'Vadodara', 'mysore' => 'Mysuru',
        'vizag' => 'Visakhapatnam', 'pondicherry' => 'Puducherry', 'benares' => 'Varanasi', 'banaras' => 'Varanasi',
        'allahabad' => 'Prayagraj', 'gauhati' => 'Guwahati', 'mangalore' => 'Mangaluru', 'hubli' => 'Hubballi',
        'belgaum' => 'Belagavi', 'calicut' => 'Kozhikode', 'simla' => 'Shimla', 'navi mumbai' => 'Navi Mumbai',
    ];

    public const CITY_STATE = [
        'Delhi' => 'Delhi', 'Mumbai' => 'Maharashtra', 'Pune' => 'Maharashtra', 'Nagpur' => 'Maharashtra', 'Navi Mumbai' => 'Maharashtra',
        'Nashik' => 'Maharashtra', 'Aurangabad' => 'Maharashtra', 'Thane' => 'Maharashtra',
        'Bengaluru' => 'Karnataka', 'Mysuru' => 'Karnataka', 'Mangaluru' => 'Karnataka', 'Hubballi' => 'Karnataka', 'Belagavi' => 'Karnataka',
        'Chennai' => 'Tamil Nadu', 'Coimbatore' => 'Tamil Nadu', 'Madurai' => 'Tamil Nadu', 'Tiruchirappalli' => 'Tamil Nadu',
        'Kolkata' => 'West Bengal', 'Siliguri' => 'West Bengal', 'Darjeeling' => 'West Bengal',
        'Hyderabad' => 'Telangana', 'Warangal' => 'Telangana', 'Visakhapatnam' => 'Andhra Pradesh', 'Vijayawada' => 'Andhra Pradesh',
        'Ahmedabad' => 'Gujarat', 'Vadodara' => 'Gujarat', 'Surat' => 'Gujarat', 'Rajkot' => 'Gujarat', 'Gandhinagar' => 'Gujarat', 'Bhuj' => 'Gujarat',
        'Jaipur' => 'Rajasthan', 'Udaipur' => 'Rajasthan', 'Jodhpur' => 'Rajasthan', 'Ajmer' => 'Rajasthan', 'Bikaner' => 'Rajasthan', 'Kota' => 'Rajasthan',
        'Lucknow' => 'Uttar Pradesh', 'Noida' => 'Uttar Pradesh', 'Varanasi' => 'Uttar Pradesh', 'Kanpur' => 'Uttar Pradesh', 'Prayagraj' => 'Uttar Pradesh',
        'Agra' => 'Uttar Pradesh', 'Ghaziabad' => 'Uttar Pradesh', 'Gorakhpur' => 'Uttar Pradesh',
        'Gurugram' => 'Haryana', 'Faridabad' => 'Haryana', 'Panchkula' => 'Haryana',
        'Patna' => 'Bihar', 'Gaya' => 'Bihar', 'Muzaffarpur' => 'Bihar', 'Purnia' => 'Bihar',
        'Ranchi' => 'Jharkhand', 'Jamshedpur' => 'Jharkhand', 'Dhanbad' => 'Jharkhand',
        'Bhubaneswar' => 'Odisha', 'Cuttack' => 'Odisha', 'Koraput' => 'Odisha', 'Rourkela' => 'Odisha',
        'Bhopal' => 'Madhya Pradesh', 'Indore' => 'Madhya Pradesh', 'Jabalpur' => 'Madhya Pradesh', 'Gwalior' => 'Madhya Pradesh',
        'Raipur' => 'Chhattisgarh', 'Bilaspur' => 'Chhattisgarh', 'Bastar' => 'Chhattisgarh',
        'Guwahati' => 'Assam', 'Dibrugarh' => 'Assam', 'Silchar' => 'Assam', 'Shillong' => 'Meghalaya', 'Imphal' => 'Manipur',
        'Aizawl' => 'Mizoram', 'Kohima' => 'Nagaland', 'Agartala' => 'Tripura', 'Gangtok' => 'Sikkim', 'Itanagar' => 'Arunachal Pradesh',
        'Chandigarh' => 'Chandigarh', 'Ludhiana' => 'Punjab', 'Amritsar' => 'Punjab', 'Mohali' => 'Punjab',
        'Dehradun' => 'Uttarakhand', 'Haldwani' => 'Uttarakhand', 'Shimla' => 'Himachal Pradesh', 'Dharamshala' => 'Himachal Pradesh',
        'Srinagar' => 'Jammu and Kashmir', 'Jammu' => 'Jammu and Kashmir', 'Leh' => 'Ladakh',
        'Thiruvananthapuram' => 'Kerala', 'Kochi' => 'Kerala', 'Kozhikode' => 'Kerala', 'Thrissur' => 'Kerala',
        'Panaji' => 'Goa', 'Puducherry' => 'Puducherry',
        'Gadchiroli' => 'Maharashtra', 'Chandrapur' => 'Maharashtra', 'Wardha' => 'Maharashtra', 'Yavatmal' => 'Maharashtra', 'Amravati' => 'Maharashtra', 'Akola' => 'Maharashtra', 'Nanded' => 'Maharashtra', 'Latur' => 'Maharashtra', 'Beed' => 'Maharashtra', 'Solapur' => 'Maharashtra', 'Kolhapur' => 'Maharashtra', 'Satara' => 'Maharashtra', 'Sangli' => 'Maharashtra', 'Jalgaon' => 'Maharashtra', 'Dhule' => 'Maharashtra', 'Nandurbar' => 'Maharashtra', 'Ahmednagar' => 'Maharashtra', 'Osmanabad' => 'Maharashtra', 'Ratnagiri' => 'Maharashtra', 'Palghar' => 'Maharashtra',
        'Ujjain' => 'Madhya Pradesh', 'Sagar' => 'Madhya Pradesh', 'Rewa' => 'Madhya Pradesh', 'Satna' => 'Madhya Pradesh', 'Chhindwara' => 'Madhya Pradesh', 'Mandla' => 'Madhya Pradesh', 'Dindori' => 'Madhya Pradesh', 'Balaghat' => 'Madhya Pradesh', 'Jhabua' => 'Madhya Pradesh', 'Khandwa' => 'Madhya Pradesh', 'Barwani' => 'Madhya Pradesh', 'Shivpuri' => 'Madhya Pradesh', 'Sidhi' => 'Madhya Pradesh', 'Shahdol' => 'Madhya Pradesh', 'Damoh' => 'Madhya Pradesh', 'Panna' => 'Madhya Pradesh', 'Betul' => 'Madhya Pradesh',
        'Bhilwara' => 'Rajasthan', 'Banswara' => 'Rajasthan', 'Dungarpur' => 'Rajasthan', 'Barmer' => 'Rajasthan', 'Jaisalmer' => 'Rajasthan', 'Alwar' => 'Rajasthan', 'Sawai Madhopur' => 'Rajasthan', 'Tonk' => 'Rajasthan', 'Sikar' => 'Rajasthan', 'Churu' => 'Rajasthan', 'Pali' => 'Rajasthan', 'Rajsamand' => 'Rajasthan', 'Pratapgarh' => 'Rajasthan', 'Salumbar' => 'Rajasthan', 'Baran' => 'Rajasthan', 'Jhalawar' => 'Rajasthan', 'Bharatpur' => 'Rajasthan',
        'Meerut' => 'Uttar Pradesh', 'Bareilly' => 'Uttar Pradesh', 'Aligarh' => 'Uttar Pradesh', 'Moradabad' => 'Uttar Pradesh', 'Jhansi' => 'Uttar Pradesh', 'Bahraich' => 'Uttar Pradesh', 'Shravasti' => 'Uttar Pradesh', 'Balrampur' => 'Uttar Pradesh', 'Sitapur' => 'Uttar Pradesh', 'Hardoi' => 'Uttar Pradesh', 'Barabanki' => 'Uttar Pradesh', 'Ayodhya' => 'Uttar Pradesh', 'Mirzapur' => 'Uttar Pradesh', 'Sonbhadra' => 'Uttar Pradesh', 'Chitrakoot' => 'Uttar Pradesh', 'Banda' => 'Uttar Pradesh', 'Lalitpur' => 'Uttar Pradesh', 'Azamgarh' => 'Uttar Pradesh', 'Ballia' => 'Uttar Pradesh', 'Mathura' => 'Uttar Pradesh',
        'Bhagalpur' => 'Bihar', 'Darbhanga' => 'Bihar', 'Begusarai' => 'Bihar', 'Samastipur' => 'Bihar', 'Sitamarhi' => 'Bihar', 'Araria' => 'Bihar', 'Katihar' => 'Bihar', 'Kishanganj' => 'Bihar', 'Saharsa' => 'Bihar', 'Madhubani' => 'Bihar', 'Nalanda' => 'Bihar', 'Rohtas' => 'Bihar', 'Vaishali' => 'Bihar', 'Saran' => 'Bihar', 'Siwan' => 'Bihar',
        'Hazaribagh' => 'Jharkhand', 'Bokaro' => 'Jharkhand', 'Dumka' => 'Jharkhand', 'Giridih' => 'Jharkhand', 'Palamu' => 'Jharkhand', 'Gumla' => 'Jharkhand', 'Khunti' => 'Jharkhand', 'Pakur' => 'Jharkhand', 'Sahibganj' => 'Jharkhand', 'Chaibasa' => 'Jharkhand', 'Deoghar' => 'Jharkhand', 'Lohardaga' => 'Jharkhand',
        'Sambalpur' => 'Odisha', 'Berhampur' => 'Odisha', 'Balasore' => 'Odisha', 'Kalahandi' => 'Odisha', 'Kandhamal' => 'Odisha', 'Rayagada' => 'Odisha', 'Mayurbhanj' => 'Odisha', 'Keonjhar' => 'Odisha', 'Sundargarh' => 'Odisha', 'Nabarangpur' => 'Odisha', 'Malkangiri' => 'Odisha', 'Bolangir' => 'Odisha', 'Puri' => 'Odisha',
        'Dantewada' => 'Chhattisgarh', 'Kanker' => 'Chhattisgarh', 'Sukma' => 'Chhattisgarh', 'Bijapur' => 'Chhattisgarh', 'Kondagaon' => 'Chhattisgarh', 'Narayanpur' => 'Chhattisgarh', 'Korba' => 'Chhattisgarh', 'Durg' => 'Chhattisgarh', 'Bhilai' => 'Chhattisgarh', 'Rajnandgaon' => 'Chhattisgarh', 'Surguja' => 'Chhattisgarh', 'Ambikapur' => 'Chhattisgarh', 'Jashpur' => 'Chhattisgarh',
        'Dharwad' => 'Karnataka', 'Kalaburagi' => 'Karnataka', 'Raichur' => 'Karnataka', 'Ballari' => 'Karnataka', 'Tumakuru' => 'Karnataka', 'Shivamogga' => 'Karnataka', 'Davanagere' => 'Karnataka', 'Vijayapura' => 'Karnataka', 'Bidar' => 'Karnataka', 'Koppal' => 'Karnataka', 'Yadgir' => 'Karnataka', 'Chitradurga' => 'Karnataka', 'Hassan' => 'Karnataka', 'Udupi' => 'Karnataka',
        'Vellore' => 'Tamil Nadu', 'Salem' => 'Tamil Nadu', 'Erode' => 'Tamil Nadu', 'Tirunelveli' => 'Tamil Nadu', 'Thanjavur' => 'Tamil Nadu', 'Tiruppur' => 'Tamil Nadu', 'Dindigul' => 'Tamil Nadu', 'Ramanathapuram' => 'Tamil Nadu', 'Cuddalore' => 'Tamil Nadu', 'Villupuram' => 'Tamil Nadu', 'Nagapattinam' => 'Tamil Nadu', 'Kanchipuram' => 'Tamil Nadu', 'Krishnagiri' => 'Tamil Nadu', 'Dharmapuri' => 'Tamil Nadu', 'The Nilgiris' => 'Tamil Nadu',
        'Nellore' => 'Andhra Pradesh', 'Guntur' => 'Andhra Pradesh', 'Kurnool' => 'Andhra Pradesh', 'Anantapur' => 'Andhra Pradesh', 'Tirupati' => 'Andhra Pradesh', 'Kakinada' => 'Andhra Pradesh', 'Rajahmundry' => 'Andhra Pradesh', 'Kadapa' => 'Andhra Pradesh', 'Srikakulam' => 'Andhra Pradesh', 'Vizianagaram' => 'Andhra Pradesh', 'Ongole' => 'Andhra Pradesh',
        'Karimnagar' => 'Telangana', 'Nizamabad' => 'Telangana', 'Khammam' => 'Telangana', 'Adilabad' => 'Telangana', 'Mahbubnagar' => 'Telangana', 'Nalgonda' => 'Telangana', 'Sangareddy' => 'Telangana', 'Medak' => 'Telangana',
        'Durgapur' => 'West Bengal', 'Asansol' => 'West Bengal', 'Howrah' => 'West Bengal', 'Murshidabad' => 'West Bengal', 'Malda' => 'West Bengal', 'Bankura' => 'West Bengal', 'Purulia' => 'West Bengal', 'Jalpaiguri' => 'West Bengal', 'Cooch Behar' => 'West Bengal', 'Sundarbans' => 'West Bengal', 'Birbhum' => 'West Bengal', 'Nadia' => 'West Bengal',
        'Tezpur' => 'Assam', 'Jorhat' => 'Assam', 'Nagaon' => 'Assam', 'Barpeta' => 'Assam', 'Dhubri' => 'Assam', 'Goalpara' => 'Assam', 'Kokrajhar' => 'Assam', 'Lakhimpur' => 'Assam', 'Tinsukia' => 'Assam', 'Diphu' => 'Assam',
        'Kollam' => 'Kerala', 'Kannur' => 'Kerala', 'Alappuzha' => 'Kerala', 'Palakkad' => 'Kerala', 'Malappuram' => 'Kerala', 'Kottayam' => 'Kerala', 'Wayanad' => 'Kerala', 'Idukki' => 'Kerala', 'Kasaragod' => 'Kerala', 'Pathanamthitta' => 'Kerala',
        'Bathinda' => 'Punjab', 'Patiala' => 'Punjab', 'Jalandhar' => 'Punjab', 'Ferozepur' => 'Punjab', 'Sangrur' => 'Punjab', 'Hoshiarpur' => 'Punjab', 'Moga' => 'Punjab',
        'Karnal' => 'Haryana', 'Hisar' => 'Haryana', 'Rohtak' => 'Haryana', 'Sonipat' => 'Haryana', 'Ambala' => 'Haryana', 'Panipat' => 'Haryana', 'Nuh' => 'Haryana', 'Rewari' => 'Haryana', 'Sirsa' => 'Haryana', 'Bhiwani' => 'Haryana',
        'Bhavnagar' => 'Gujarat', 'Jamnagar' => 'Gujarat', 'Junagadh' => 'Gujarat', 'Anand' => 'Gujarat', 'Bharuch' => 'Gujarat', 'Navsari' => 'Gujarat', 'Valsad' => 'Gujarat', 'Dahod' => 'Gujarat', 'Godhra' => 'Gujarat', 'Palanpur' => 'Gujarat', 'Mehsana' => 'Gujarat', 'Porbandar' => 'Gujarat', 'Narmada' => 'Gujarat',
        'Haridwar' => 'Uttarakhand', 'Rishikesh' => 'Uttarakhand', 'Almora' => 'Uttarakhand', 'Nainital' => 'Uttarakhand', 'Pithoragarh' => 'Uttarakhand', 'Chamoli' => 'Uttarakhand', 'Uttarkashi' => 'Uttarakhand', 'Tehri' => 'Uttarakhand', 'Rudraprayag' => 'Uttarakhand', 'Pauri' => 'Uttarakhand',
        'Kullu' => 'Himachal Pradesh', 'Manali' => 'Himachal Pradesh', 'Mandi' => 'Himachal Pradesh', 'Solan' => 'Himachal Pradesh', 'Chamba' => 'Himachal Pradesh', 'Kangra' => 'Himachal Pradesh', 'Kinnaur' => 'Himachal Pradesh', 'Lahaul and Spiti' => 'Himachal Pradesh',
        'Anantnag' => 'Jammu and Kashmir', 'Baramulla' => 'Jammu and Kashmir', 'Kupwara' => 'Jammu and Kashmir', 'Udhampur' => 'Jammu and Kashmir', 'Kathua' => 'Jammu and Kashmir', 'Poonch' => 'Jammu and Kashmir', 'Rajouri' => 'Jammu and Kashmir',
        'Kargil' => 'Ladakh',
        'Tura' => 'Meghalaya', 'Jowai' => 'Meghalaya',
        'Churachandpur' => 'Manipur', 'Ukhrul' => 'Manipur',
        'Dimapur' => 'Nagaland',
        'Tawang' => 'Arunachal Pradesh', 'Pasighat' => 'Arunachal Pradesh', 'Ziro' => 'Arunachal Pradesh',
        'Namchi' => 'Sikkim',
        'Margao' => 'Goa', 'Vasco da Gama' => 'Goa',
        'New Delhi' => 'Delhi',
    ];

    public const COUNTRIES = [
        // code => [name, region]
        'IN' => ['India', 'India'],
        'BD' => ['Bangladesh', 'South Asia'], 'NP' => ['Nepal', 'South Asia'], 'LK' => ['Sri Lanka', 'South Asia'],
        'PK' => ['Pakistan', 'South Asia'], 'BT' => ['Bhutan', 'South Asia'], 'AF' => ['Afghanistan', 'South Asia'], 'MV' => ['Maldives', 'South Asia'],
        'KE' => ['Kenya', 'Africa'], 'UG' => ['Uganda', 'Africa'], 'TZ' => ['Tanzania', 'Africa'], 'ET' => ['Ethiopia', 'Africa'],
        'NG' => ['Nigeria', 'Africa'], 'GH' => ['Ghana', 'Africa'], 'ZA' => ['South Africa', 'Africa'], 'RW' => ['Rwanda', 'Africa'],
        'MW' => ['Malawi', 'Africa'], 'ZM' => ['Zambia', 'Africa'], 'ZW' => ['Zimbabwe', 'Africa'], 'MZ' => ['Mozambique', 'Africa'],
        'SN' => ['Senegal', 'Africa'], 'CD' => ['Democratic Republic of the Congo', 'Africa'], 'SD' => ['Sudan', 'Africa'],
        'SS' => ['South Sudan', 'Africa'], 'SO' => ['Somalia', 'Africa'], 'CM' => ['Cameroon', 'Africa'], 'SL' => ['Sierra Leone', 'Africa'],
        'LR' => ['Liberia', 'Africa'], 'ML' => ['Mali', 'Africa'], 'NE' => ['Niger', 'Africa'], 'BF' => ['Burkina Faso', 'Africa'],
        'EG' => ['Egypt', 'Africa'], 'MA' => ['Morocco', 'Africa'], 'TN' => ['Tunisia', 'Africa'], 'CI' => ["Côte d'Ivoire", 'Africa'],
        'TD' => ['Chad', 'Africa'], 'CF' => ['Central African Republic', 'Africa'], 'MG' => ['Madagascar', 'Africa'], 'BI' => ['Burundi', 'Africa'],
        'GB' => ['United Kingdom', 'Europe'], 'CH' => ['Switzerland', 'Europe'], 'FR' => ['France', 'Europe'], 'DE' => ['Germany', 'Europe'],
        'NL' => ['Netherlands', 'Europe'], 'BE' => ['Belgium', 'Europe'], 'IT' => ['Italy', 'Europe'], 'ES' => ['Spain', 'Europe'],
        'SE' => ['Sweden', 'Europe'], 'NO' => ['Norway', 'Europe'], 'DK' => ['Denmark', 'Europe'], 'IE' => ['Ireland', 'Europe'],
        'AT' => ['Austria', 'Europe'], 'UA' => ['Ukraine', 'Europe'], 'PL' => ['Poland', 'Europe'], 'FI' => ['Finland', 'Europe'],
        'PT' => ['Portugal', 'Europe'], 'GR' => ['Greece', 'Europe'], 'LU' => ['Luxembourg', 'Europe'],
        'BA' => ['Bosnia and Herzegovina', 'Europe'], 'RS' => ['Serbia', 'Europe'], 'RO' => ['Romania', 'Europe'], 'MD' => ['Moldova', 'Europe'],
        'GE' => ['Georgia', 'Europe'], 'AM' => ['Armenia', 'Europe'], 'KZ' => ['Kazakhstan', 'Asia-Pacific'], 'UZ' => ['Uzbekistan', 'Asia-Pacific'],
        'KG' => ['Kyrgyzstan', 'Asia-Pacific'], 'TJ' => ['Tajikistan', 'Asia-Pacific'],
        'AE' => ['United Arab Emirates', 'Middle East'], 'JO' => ['Jordan', 'Middle East'], 'LB' => ['Lebanon', 'Middle East'],
        'SY' => ['Syria', 'Middle East'], 'IQ' => ['Iraq', 'Middle East'], 'YE' => ['Yemen', 'Middle East'], 'TR' => ['Turkey', 'Middle East'],
        'SA' => ['Saudi Arabia', 'Middle East'], 'QA' => ['Qatar', 'Middle East'], 'PS' => ['Palestine', 'Middle East'], 'OM' => ['Oman', 'Middle East'],
        'US' => ['United States', 'North America'], 'CA' => ['Canada', 'North America'],
        'MX' => ['Mexico', 'Latin America'], 'BR' => ['Brazil', 'Latin America'], 'CO' => ['Colombia', 'Latin America'], 'PE' => ['Peru', 'Latin America'],
        'GT' => ['Guatemala', 'Latin America'], 'HT' => ['Haiti', 'Latin America'], 'HN' => ['Honduras', 'Latin America'], 'AR' => ['Argentina', 'Latin America'],
        'CL' => ['Chile', 'Latin America'], 'EC' => ['Ecuador', 'Latin America'], 'BO' => ['Bolivia', 'Latin America'], 'VE' => ['Venezuela', 'Latin America'],
        'ID' => ['Indonesia', 'Asia-Pacific'], 'PH' => ['Philippines', 'Asia-Pacific'], 'VN' => ['Vietnam', 'Asia-Pacific'], 'TH' => ['Thailand', 'Asia-Pacific'],
        'KH' => ['Cambodia', 'Asia-Pacific'], 'MM' => ['Myanmar', 'Asia-Pacific'], 'LA' => ['Laos', 'Asia-Pacific'], 'MY' => ['Malaysia', 'Asia-Pacific'],
        'SG' => ['Singapore', 'Asia-Pacific'], 'CN' => ['China', 'Asia-Pacific'], 'JP' => ['Japan', 'Asia-Pacific'], 'KR' => ['South Korea', 'Asia-Pacific'],
        'AU' => ['Australia', 'Asia-Pacific'], 'NZ' => ['New Zealand', 'Asia-Pacific'], 'FJ' => ['Fiji', 'Asia-Pacific'], 'PG' => ['Papua New Guinea', 'Asia-Pacific'],
        'TL' => ['Timor-Leste', 'Asia-Pacific'], 'MN' => ['Mongolia', 'Asia-Pacific'], 'HK' => ['Hong Kong', 'Asia-Pacific'],
    ];

    /** US state codes: "San Francisco, CA" must not become Canada. (IN is kept as India.) */
    public const US_STATES = ['AL', 'AK', 'AZ', 'AR', 'CA', 'CO', 'CT', 'DE', 'FL', 'GA', 'HI', 'ID', 'IL', 'IA', 'KS', 'KY', 'LA', 'ME', 'MD', 'MA', 'MI', 'MN', 'MS', 'MO', 'MT', 'NE', 'NV', 'NH', 'NJ', 'NM', 'NY', 'NC', 'ND', 'OH', 'OK', 'OR', 'PA', 'RI', 'SC', 'SD', 'TN', 'TX', 'UT', 'VT', 'VA', 'WA', 'WV', 'WI', 'WY', 'DC'];

    /** Major development-sector hubs outside India (city => country code). */
    public const WORLD_CITIES = [
        'london' => 'GB', 'oxford' => 'GB', 'new york' => 'US', 'new york city' => 'US', 'nyc' => 'US', 'san francisco' => 'US', 'washington' => 'US',
        'washington dc' => 'US', 'washington, d.c.' => 'US', 'boston' => 'US', 'seattle' => 'US', 'chicago' => 'US', 'toronto' => 'CA', 'ottawa' => 'CA',
        'geneva' => 'CH', 'zurich' => 'CH', 'paris' => 'FR', 'brussels' => 'BE', 'berlin' => 'DE', 'bonn' => 'DE', 'amsterdam' => 'NL', 'the hague' => 'NL',
        'rome' => 'IT', 'copenhagen' => 'DK', 'stockholm' => 'SE', 'oslo' => 'NO', 'dublin' => 'IE', 'vienna' => 'AT',
        'nairobi' => 'KE', 'mombasa' => 'KE', 'kisumu' => 'KE', 'kampala' => 'UG', 'addis ababa' => 'ET', 'dar es salaam' => 'TZ', 'kigali' => 'RW',
        'lilongwe' => 'MW', 'blantyre' => 'MW', 'lusaka' => 'ZM', 'harare' => 'ZW', 'maputo' => 'MZ', 'johannesburg' => 'ZA', 'cape town' => 'ZA',
        'pretoria' => 'ZA', 'accra' => 'GH', 'lagos' => 'NG', 'abuja' => 'NG', 'dakar' => 'SN', 'kinshasa' => 'CD', 'goma' => 'CD', 'bukavu' => 'CD',
        'juba' => 'SS', 'khartoum' => 'SD', 'mogadishu' => 'SO', 'freetown' => 'SL', 'monrovia' => 'LR', 'bamako' => 'ML', 'niamey' => 'NE',
        'ouagadougou' => 'BF', 'cairo' => 'EG', 'rabat' => 'MA', 'abidjan' => 'CI',
        'dhaka' => 'BD', "cox's bazar" => 'BD', 'kathmandu' => 'NP', 'colombo' => 'LK', 'islamabad' => 'PK', 'karachi' => 'PK', 'lahore' => 'PK',
        'peshawar' => 'PK', 'kabul' => 'AF', 'thimphu' => 'BT', 'male' => 'MV',
        'amman' => 'JO', 'beirut' => 'LB', 'dubai' => 'AE', 'abu dhabi' => 'AE', 'istanbul' => 'TR', 'gaziantep' => 'TR', 'erbil' => 'IQ', 'baghdad' => 'IQ', 'sanaa' => 'YE',
        'bangkok' => 'TH', 'manila' => 'PH', 'jakarta' => 'ID', 'hanoi' => 'VN', 'phnom penh' => 'KH', 'yangon' => 'MM', 'singapore' => 'SG',
        'kuala lumpur' => 'MY', 'beijing' => 'CN', 'tokyo' => 'JP', 'sydney' => 'AU', 'melbourne' => 'AU', 'canberra' => 'AU', 'suva' => 'FJ',
        'mexico city' => 'MX', 'bogota' => 'CO', 'bogotá' => 'CO', 'lima' => 'PE', 'port-au-prince' => 'HT', 'guatemala city' => 'GT', 'sao paulo' => 'BR',
        'são paulo' => 'BR', 'brasilia' => 'BR', 'buenos aires' => 'AR', 'santiago' => 'CL', 'quito' => 'EC', 'la paz' => 'BO', 'tegucigalpa' => 'HN',
        'sarajevo' => 'BA', 'kyiv' => 'UA', 'warsaw' => 'PL', 'lisbon' => 'PT', 'madrid' => 'ES', 'barcelona' => 'ES', 'athens' => 'GR', 'helsinki' => 'FI',
        'los angeles' => 'US', 'atlanta' => 'US', 'denver' => 'US', 'miami' => 'US', 'philadelphia' => 'US', 'houston' => 'US', 'austin' => 'US', 'baltimore' => 'US',
        'minneapolis' => 'US', 'portland' => 'US', 'new jersey' => 'US', 'vancouver' => 'CA', 'montreal' => 'CA', 'manchester' => 'GB', 'edinburgh' => 'GB',
        'birmingham' => 'GB', 'cambridge' => 'GB', 'brighton' => 'GB', 'munich' => 'DE', 'frankfurt' => 'DE', 'hamburg' => 'DE', 'eschborn' => 'DE',
        'lyon' => 'FR', 'milan' => 'IT', 'florence' => 'IT', 'luxembourg' => 'LU', 'prague' => 'CZ', 'budapest' => 'HU', 'bucharest' => 'RO', 'chisinau' => 'MD',
        'tbilisi' => 'GE', 'yerevan' => 'AM', 'baku' => 'AZ', 'hong kong' => 'HK', 'seoul' => 'KR', 'taipei' => 'TW', 'shanghai' => 'CN', 'doha' => 'QA',
        'riyadh' => 'SA', 'kuwait city' => 'KW', 'muscat' => 'OM', 'ankara' => 'TR', 'tunis' => 'TN', 'algiers' => 'DZ', 'tripoli' => 'LY', 'kano' => 'NG',
        'port harcourt' => 'NG', 'maiduguri' => 'NG', 'kumasi' => 'GH', 'tamale' => 'GH', 'lome' => 'TG', 'lomé' => 'TG', 'cotonou' => 'BJ', 'douala' => 'CM',
        'yaounde' => 'CM', 'yaoundé' => 'CM', 'antananarivo' => 'MG', 'windhoek' => 'NA', 'gaborone' => 'BW', 'maseru' => 'LS', 'mbabane' => 'SZ', 'hargeisa' => 'SO',
        'asmara' => 'ER', 'djibouti' => 'DJ', 'n\'djamena' => 'TD', 'bangui' => 'CF', 'brazzaville' => 'CG', 'luanda' => 'AO', 'gulu' => 'UG', 'arusha' => 'TZ',
        'dodoma' => 'TZ', 'mwanza' => 'TZ', 'bujumbura' => 'BI', 'zanzibar' => 'TZ', 'lubumbashi' => 'CD', 'bunia' => 'CD', 'conakry' => 'GN', 'nouakchott' => 'MR',
        'banjul' => 'GM', 'bissau' => 'GW', 'ulaanbaatar' => 'MN', 'tashkent' => 'UZ', 'almaty' => 'KZ', 'astana' => 'KZ', 'bishkek' => 'KG', 'dushanbe' => 'TJ',
        'auckland' => 'NZ', 'wellington' => 'NZ', 'port moresby' => 'PG', 'honiara' => 'SB', 'apia' => 'WS', 'caracas' => 'VE', 'managua' => 'NI', 'san salvador' => 'SV',
        'san jose' => 'CR', 'panama city' => 'PA', 'santo domingo' => 'DO', 'kingston' => 'JM', 'asuncion' => 'PY', 'asunción' => 'PY', 'montevideo' => 'UY',
        'cusco' => 'PE', 'medellin' => 'CO', 'medellín' => 'CO', 'cali' => 'CO', 'rio de janeiro' => 'BR', 'recife' => 'BR', 'vientiane' => 'LA',
        'ho chi minh city' => 'VN', 'cebu' => 'PH', 'davao' => 'PH', 'surabaya' => 'ID', 'bali' => 'ID', 'chittagong' => 'BD', 'chattogram' => 'BD',
        'sylhet' => 'BD', 'khulna' => 'BD', 'rajshahi' => 'BD', 'pokhara' => 'NP', 'biratnagar' => 'NP', 'kandy' => 'LK', 'jaffna' => 'LK',
        'quetta' => 'PK', 'multan' => 'PK', 'hyderabad pakistan' => 'PK', 'herat' => 'AF', 'mazar-i-sharif' => 'AF', 'kandahar' => 'AF', 'damascus' => 'SY',
        'aleppo' => 'SY', 'gaza' => 'PS', 'ramallah' => 'PS', 'jerusalem' => 'IL', 'tel aviv' => 'IL', 'aden' => 'YE', 'mosul' => 'IQ',
    ];

    public const COUNTRY_ALIASES = [
        'bosnia' => 'BA', 'bosnia and herzegovina' => 'BA', 'balkans' => null,
        'usa' => 'US', 'united states of america' => 'US', 'u.s.' => 'US', 'uk' => 'GB', 'great britain' => 'GB', 'england' => 'GB',
        'uae' => 'AE', 'drc' => 'CD', 'congo, democratic republic of the' => 'CD', 'bharat' => 'IN', 'viet nam' => 'VN',
        'lao pdr' => 'LA', "cote d'ivoire" => 'CI', 'ivory coast' => 'CI', 'türkiye' => 'TR', 'turkiye' => 'TR',
        'occupied palestinian territory' => 'PS', 'syrian arab republic' => 'SY', 'united republic of tanzania' => 'TZ',
    ];

    public static function countryCode(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $up = strtoupper($v);
        if (strlen($up) === 2 && isset(self::COUNTRIES[$up])) {
            return $up;
        }
        $low = mb_strtolower($v);
        if (array_key_exists($low, self::COUNTRY_ALIASES)) {
            return self::COUNTRY_ALIASES[$low];
        }
        foreach (self::COUNTRIES as $code => [$name]) {
            if (mb_strtolower($name) === $low) {
                return $code;
            }
        }
        if (strlen($up) === 3) {
            $iso3 = ['IND' => 'IN', 'USA' => 'US', 'GBR' => 'GB', 'KEN' => 'KE', 'BGD' => 'BD', 'NPL' => 'NP', 'PAK' => 'PK', 'LKA' => 'LK', 'CHE' => 'CH'];
            return $iso3[$up] ?? null;
        }
        return null;
    }

    public static function normaliseCity(?string $city): ?string
    {
        $city = trim((string) preg_replace('/\s+/', ' ', (string) $city));
        $city = trim($city, " ,.-");
        if ($city === '' || mb_strlen($city) > 80) {
            return null;
        }
        $low = mb_strtolower($city);
        if (isset(self::CITY_ALIASES[$low])) {
            return self::CITY_ALIASES[$low];
        }
        return mb_convert_case($city, MB_CASE_TITLE, 'UTF-8');
    }

    public static function normaliseState(?string $state): ?string
    {
        $state = trim((string) $state, " ,.-");
        if ($state === '') {
            return null;
        }
        $low = mb_strtolower($state);
        if (isset(self::STATE_ALIASES[$low])) {
            return self::STATE_ALIASES[$low];
        }
        foreach (self::INDIAN_STATES as $s) {
            if (mb_strtolower($s) === $low) {
                return $s;
            }
        }
        return mb_convert_case($state, MB_CASE_TITLE, 'UTF-8');
    }

    public static function worldCityCountry(?string $city): ?string
    {
        return $city ? (self::WORLD_CITIES[mb_strtolower(trim($city))] ?? null) : null;
    }

    public static function stateForCity(?string $city): ?string
    {
        return $city ? (self::CITY_STATE[$city] ?? null) : null;
    }

    public static function isIndianState(string $s): bool
    {
        return in_array($s, self::INDIAN_STATES, true);
    }
}
