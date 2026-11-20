<?php

return [
    'accepted' => ':attribute ক্ষেত্রটি অবশ্যই গ্রহণ করতে হবে।',
    'active_url' => ':attribute একটি সঠিক ওয়েব ঠিকানা নয়।',
    'after' => ':attribute তারিখটি অবশ্যই :date-এর পরের হতে হবে।',
    'alpha' => ':attribute ক্ষেত্রটিতে শুধুমাত্র বর্ণ ব্যবহার করা যাবে।',
    'alpha_num' => ':attribute ক্ষেত্রটিতে শুধুমাত্র বর্ণ এবং সংখ্যা ব্যবহার করা যাবে।',
    'array' => ':attribute একটি তালিকা (অ্যারে) হতে হবে।',
    'between' => [
        'array' => ':attribute ক্ষেত্রটিতে :min থেকে :max টি উপাদান থাকতে হবে।',
        'file' => ':attribute ফাইলের আকার :min থেকে :max কিলোবাইটের মধ্যে হতে হবে।',
        'numeric' => ':attribute সংখ্যাটি :min থেকে :max এর মধ্যে হতে হবে।',
        'string' => ':attribute ক্ষেত্রটি :min থেকে :max অক্ষরের মধ্যে হতে হবে।',
    ],
    'confirmed' => ':attribute নিশ্চিতকরণ মিলছে না।',
    'email' => ':attribute একটি সঠিক ইমেইল ঠিকানা হতে হবে।',
    'exists' => 'নির্বাচিত :attribute সঠিক নয়।',
    'image' => ':attribute অবশ্যই একটি ছবি (Image) হতে হবে।',
    'in' => 'নির্বাচিত :attribute সঠিক নয়।',
    'integer' => ':attribute অবশ্যই একটি পূর্ণসংখ্যা হতে হবে।',
    'max' => [
        'array' => ':attribute ক্ষেত্রটিতে :max টির বেশি উপাদান থাকতে পারবে না।',
        'file' => ':attribute ফাইলের আকার :max কিলোবাইটের বেশি হতে পারবে না।',
        'numeric' => ':attribute সংখ্যাটি :max এর চেয়ে বড় হতে পারবে না।',
        'string' => ':attribute ক্ষেত্রটি :max অক্ষরের বেশি হতে পারবে না।',
    ],
    'min' => [
        'array' => ':attribute ক্ষেত্রটিতে কমপক্ষে :min টি উপাদান থাকতে হবে।',
        'file' => ':attribute ফাইলের আকার কমপক্ষে :min কিলোবাইট হতে হবে।',
        'numeric' => ':attribute সংখ্যাটি কমপক্ষে :min হতে হবে।',
        'string' => ':attribute ক্ষেত্রটি কমপক্ষে :min অক্ষরের হতে হবে।',
    ],
    'numeric' => ':attribute অবশ্যই একটি সংখ্যা হতে হবে।',
    'required' => ':attribute ক্ষেত্রটি পূরণ করা আবশ্যক।',
    'string' => ':attribute অবশ্যই একটি টেক্সট হতে হবে।',
    'unique' => 'এই :attribute ইতিপূর্বে ব্যবহৃত হয়েছে।',
    'custom' => [
        'contact_phone' => [
            'required' => 'অনুগ্রহ করে জরুরি যোগাযোগের সঠিক মোবাইল নম্বর দিন।',
        ],
        'pickup_address' => [
            'required' => 'রোগীর পিকআপের ঠিকানা উল্লেখ করুন।',
        ],
        'dropoff_address' => [
            'required' => 'গন্তব্য হাসপাতালের ঠিকানা উল্লেখ করুন।',
        ],
    ],
    'attributes' => [
        'name' => 'নাম',
        'email' => 'ইমেইল',
        'phone' => 'মোবাইল নম্বর',
        'password' => 'পাসওয়ার্ড',
        'contact_phone' => 'জরুরি যোগাযোগ নম্বর',
        'pickup_address' => 'পিকআপের স্থান',
        'dropoff_address' => 'গন্তব্যের স্থান',
        'emergency_type' => 'জরুরি ধরন',
        'notes' => 'নোট / অতিরিক্ত তথ্য',
    ],
];
