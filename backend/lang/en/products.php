<?php

// Customer-facing product text. Product names: lang/en/enums.php → insurance_product.
return [

    'motor' => [
        'title' => 'Compulsory motor insurance',
        'description' => 'Third-party liability cover, required by law for every vehicle on the road.',
        'covers' => [
            'Injuries to people in accidents caused by your vehicle',
            'Damage to other people\'s property',
            'Valid for a full year from the start date',
        ],
    ],

    'unified_motor' => [
        'title' => 'Unified motor vehicle policy',
        'description' => 'Your liability fully covered: the compulsory insurance plus part of the supplementary cover, for the driver\'s liability to others.',
        'covers' => [
            'Injury and death of others, in full',
            'Damage to other people\'s property up to 10,000 LYD',
            'Deductible of 1,000 LYD as set in the policy terms',
            'Valid for a full year from the start date',
        ],
    ],

    'travel' => [
        'title' => 'Travel insurance',
        'description' => 'Medical and emergency cover while travelling, suitable for visa applications.',
        'covers' => [
            'Emergency medical treatment abroad',
            'Medical transport and evacuation',
            'Delayed or lost baggage',
        ],
    ],

    'orange_card' => [
        'title' => 'Orange Card',
        'description' => 'Cover for your car when you drive it to participating Arab countries.',
        'covers' => [
            'Third-party liability outside Libya',
            'Accepted at the borders of participating countries',
            'Duration based on your trip',
        ],
    ],

    'foreign_workers' => [
        'title' => 'Foreign workers insurance',
        'description' => 'Health cover required to issue or renew a worker\'s residence permit.',
        'covers' => [
            'Emergency treatment and hospital stay',
            'Work injuries',
            'One year, renewable',
        ],
    ],

    'vitality' => [
        'title' => 'Vitality health insurance',
        'description' => 'Health insurance for you and your family. Send a request and the company will contact you with the details and the price.',
        'covers' => [
            'Health insurance for one person or a family',
            'A company employee contacts you with the price and details',
        ],
    ],

    'medical_liability' => [
        'title' => 'Medical liability insurance - individual',
        'description' => 'For doctors of every specialty, dentists and pharmacists: protection against malpractice claims.',
        'covers' => [
            'Compensation due to patients for professional errors',
            'Legal defence costs',
            'Every medical specialty and pharmacists',
        ],
    ],

    'medical_liability_group' => [
        'title' => 'Medical liability insurance - group',
        'description' => 'For hospitals, clinics and medical centres: all of the facility\'s doctors under one policy.',
        'covers' => [
            'All of the facility\'s doctors and surgeons, foreign doctors included',
            'Compensation due to patients and legal defence costs',
            'Cover for one, two or three years',
        ],
    ],

    // Cards that hold several products (config products.groups).
    'groups' => [
        'health' => [
            'name' => 'Health insurance',
            'description' => 'Vitality health insurance and medical liability insurance for doctors and healthcare facilities.',
        ],
        'medical' => [
            'name' => 'Medical liability',
            'description' => 'Choose individual for a doctor or pharmacist, or group for a hospital, clinic or medical centre.',
        ],
    ],

    'fields' => [
        'vehicle' => 'Vehicle',
        'destination_country' => 'Destination country',
        'travel_date' => 'Travel date',
        'duration_days' => 'Duration (days)',
        'workers_count' => 'Number of workers',
        'nationality' => 'Nationality',
        'employer_name' => 'Employer',
        'specialty' => 'Specialty',
        'workplace' => 'Workplace',
        'coverage_limit' => 'Requested cover limit (LYD)',
        'insured_count' => 'Number of people to insure',
        'entity_name' => 'Facility name',
        'doctors_count' => 'Number of doctors',
        'surgeons_count' => 'Number of surgeons',
        'foreign_doctors_count' => 'Number of foreign doctors',
        'coverage_years' => 'Cover period',
    ],

    // Choices of the select fields: options.<field key>.<option>.
    'options' => [
        'specialty' => [
            'general_practitioner' => 'General practitioner',
            'general_surgery' => 'General surgery',
            'internal_medicine' => 'Internal medicine',
            'pediatrics' => 'Pediatrics',
            'pulmonology' => 'Chest medicine',
            'obstetrics_gynecology' => 'Obstetrics and gynecology',
            'cardiology' => 'Cardiology',
            'cardiothoracic_surgery' => 'Cardiothoracic surgery',
            'orthopedics' => 'Orthopedics',
            'neurology' => 'Neurology',
            'neurosurgery' => 'Neurosurgery',
            'ophthalmology' => 'Ophthalmology',
            'ent' => 'Ear, nose and throat',
            'dermatology' => 'Dermatology',
            'urology' => 'Urology',
            'nephrology' => 'Nephrology',
            'gastroenterology' => 'Gastroenterology and endoscopy',
            'oncology' => 'Oncology',
            'endocrinology' => 'Endocrinology and diabetes',
            'rheumatology' => 'Rheumatology',
            'psychiatry' => 'Psychiatry',
            'anesthesiology' => 'Anesthesia and resuscitation',
            'radiology' => 'Radiology',
            'laboratory' => 'Laboratory',
            'emergency_medicine' => 'Emergency medicine',
            'intensive_care' => 'Intensive care',
            'plastic_surgery' => 'Plastic surgery',
            'pediatric_surgery' => 'Pediatric surgery',
            'vascular_surgery' => 'Vascular surgery',
            'maxillofacial_surgery' => 'Maxillofacial surgery',
            'dentistry' => 'Dentistry',
            'physiotherapy' => 'Physiotherapy',
            'pharmacist' => 'Pharmacist',
            'other' => 'Other specialty (write it in the notes)',
        ],
        'coverage_years' => [
            '1' => 'One year',
            '2' => 'Two years',
            '3' => 'Three years',
        ],
    ],

    'documents' => [
        'vehicle_registration' => 'Vehicle registration',
        'national_id' => 'Owner\'s national number',
        'passport' => 'Valid passport',
        'worker_passport' => 'Worker\'s passport copy',
        'employer_documents' => 'Employer or sponsor details',
        'practice_license' => 'License to practise',
        'identity_document' => 'Proof of identity (ID card or passport)',
        'facility_license' => 'Facility operating licence',
    ],

];
