<?php

/*
|--------------------------------------------------------------------------
| Insurance product catalog
|--------------------------------------------------------------------------
| Structure only. Names and descriptions are translated in lang/{locale}/products.php
| (product names in lang/{locale}/enums.php → insurance_product).
|
| offered   products the app shows, in display order. The others below stay defined but are
|           switched off: hidden from the catalog and refused by the API (their routes answer 404).
|           To bring one back, add its code here.
|
| instant   true  → issued and paid in the app (motor, unified motor, travel).
|           false → the customer sends a request; staff reply with a price or issue it.
| icon      key the mobile app maps to an icon.
| group     the card it sits in (see groups); without it the product has its own card on the home screen.
| fields    questions asked in the request form (request products only).
|           type: text | integer | number | date | vehicle (one of the customer's vehicles)
|                 | select (one of `options`; labels in products.options.<field key>.<option>)
| documents files the customer can attach (labels in products.documents.*).
|
| groups    cards that hold several products, e.g. التأمين الصحي → Vitality and المسؤولية الطبية,
|           which in turn holds فردي and جماعي. A card inside another card names it as `parent`.
|           A card is shown only while one of its products is offered. Names in products.groups.*.
*/

return [

    'offered' => ['motor', 'unified_motor', 'travel', 'vitality', 'medical_liability', 'medical_liability_group'],

    'groups' => [
        'health' => ['icon' => 'health'],
        'medical' => ['icon' => 'stethoscope', 'parent' => 'health'],
    ],

    'items' => [

        'motor' => [
            'instant' => true,
            'icon' => 'car',
            'documents' => ['vehicle_registration', 'national_id'],
        ],

        // وثيقة تأمين المركبات الآلية الموحدة: same steps as motor, coverage type UNIFIED.
        'unified_motor' => [
            'instant' => true,
            'icon' => 'car',
            'documents' => ['vehicle_registration', 'national_id'],
        ],

        'travel' => [
            'instant' => true,
            'icon' => 'luggage',
            'documents' => ['passport'],
        ],

        'orange_card' => [
            'instant' => false,
            'icon' => 'card',
            'fields' => [
                ['key' => 'vehicle', 'type' => 'vehicle', 'required' => true],
                ['key' => 'destination_country', 'type' => 'text', 'required' => true, 'max' => 60],
                ['key' => 'travel_date', 'type' => 'date', 'required' => true],
                ['key' => 'duration_days', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 365],
            ],
            'documents' => ['vehicle_registration', 'passport'],
        ],

        'foreign_workers' => [
            'instant' => false,
            'icon' => 'worker',
            'fields' => [
                ['key' => 'workers_count', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 1000],
                ['key' => 'nationality', 'type' => 'text', 'required' => true, 'max' => 60],
                ['key' => 'employer_name', 'type' => 'text', 'required' => true, 'max' => 120],
            ],
            'documents' => ['worker_passport', 'employer_documents'],
        ],

        // Health insurance programme. What it asks and covers is still to be confirmed by the company.
        'vitality' => [
            'instant' => false,
            'icon' => 'heart',
            'group' => 'health',
            'fields' => [
                ['key' => 'insured_count', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 50],
            ],
            'documents' => ['identity_document'],
        ],

        // One practitioner: doctor of any specialty, dentist or pharmacist.
        'medical_liability' => [
            'instant' => false,
            'icon' => 'stethoscope',
            'group' => 'medical',
            'fields' => [
                ['key' => 'specialty', 'type' => 'select', 'required' => true, 'options' => [
                    'general_practitioner', 'general_surgery', 'internal_medicine', 'pediatrics', 'pulmonology',
                    'obstetrics_gynecology', 'cardiology', 'cardiothoracic_surgery', 'orthopedics', 'neurology',
                    'neurosurgery', 'ophthalmology', 'ent', 'dermatology', 'urology', 'nephrology',
                    'gastroenterology', 'oncology', 'endocrinology', 'rheumatology', 'psychiatry',
                    'anesthesiology', 'radiology', 'laboratory', 'emergency_medicine', 'intensive_care',
                    'plastic_surgery', 'pediatric_surgery', 'vascular_surgery', 'maxillofacial_surgery',
                    'dentistry', 'physiotherapy', 'pharmacist', 'other',
                ]],
                ['key' => 'workplace', 'type' => 'text', 'required' => true, 'max' => 120],
                ['key' => 'coverage_limit', 'type' => 'number', 'required' => false, 'min' => 0, 'max' => 100000000],
            ],
            'documents' => ['practice_license'],
        ],

        // A hospital, clinic or medical centre insuring its practitioners together.
        'medical_liability_group' => [
            'instant' => false,
            'icon' => 'hospital',
            'group' => 'medical',
            'fields' => [
                ['key' => 'entity_name', 'type' => 'text', 'required' => true, 'max' => 150],
                ['key' => 'doctors_count', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 10000],
                ['key' => 'surgeons_count', 'type' => 'integer', 'required' => true, 'min' => 0, 'max' => 10000],
                ['key' => 'foreign_doctors_count', 'type' => 'integer', 'required' => true, 'min' => 0, 'max' => 10000],
                ['key' => 'coverage_years', 'type' => 'select', 'required' => true, 'options' => ['1', '2', '3']],
            ],
            'documents' => ['facility_license'],
        ],

    ],

    'request' => [
        'number_prefix' => 'REQ',
        'notes_max' => 1000,
        'document_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        'document_max_kb' => (int) env('REQUEST_DOCUMENT_MAX_KB', 5120),
    ],

];
