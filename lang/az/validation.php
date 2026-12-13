<?php

// Only the rules this site uses are translated; any missing line falls back to English.
return [
    'accepted' => ':Attribute qəbul edilməlidir.',
    'array' => ':Attribute massiv olmalıdır.',
    'between' => [
        'array' => ':Attribute :min ilə :max element arasında olmalıdır.',
        'file' => ':Attribute :min ilə :max kilobayt arasında olmalıdır.',
        'numeric' => ':Attribute :min ilə :max arasında olmalıdır.',
        'string' => ':Attribute :min ilə :max simvol arasında olmalıdır.',
    ],
    'boolean' => ':Attribute sahəsi doğru və ya yanlış olmalıdır.',
    'confirmed' => ':Attribute təsdiqi uyğun gəlmir.',
    'current_password' => 'Şifrə düzgün deyil.',
    'email' => ':Attribute düzgün e-poçt ünvanı olmalıdır.',
    'exists' => 'Seçilmiş :attribute yanlışdır.',
    'file' => ':Attribute fayl olmalıdır.',
    'gte' => [
        'numeric' => ':Attribute :value dəyərindən böyük və ya ona bərabər olmalıdır.',
    ],
    'image' => ':Attribute şəkil olmalıdır.',
    'in' => 'Seçilmiş :attribute yanlışdır.',
    'integer' => ':Attribute tam ədəd olmalıdır.',
    'max' => [
        'array' => ':Attribute ən çox :max element ehtiva edə bilər.',
        'file' => ':Attribute :max kilobaytdan böyük olmamalıdır.',
        'numeric' => ':Attribute :max dəyərindən böyük olmamalıdır.',
        'string' => ':Attribute ən çox :max simvol ola bilər.',
    ],
    'mimes' => ':Attribute aşağıdakı növlərdən biri olmalıdır: :values.',
    'mimetypes' => ':Attribute aşağıdakı növlərdən biri olmalıdır: :values.',
    'min' => [
        'array' => ':Attribute ən azı :min element ehtiva etməlidir.',
        'file' => ':Attribute ən azı :min kilobayt olmalıdır.',
        'numeric' => ':Attribute ən azı :min olmalıdır.',
        'string' => ':Attribute ən azı :min simvol olmalıdır.',
    ],
    'numeric' => ':Attribute rəqəm olmalıdır.',
    'password' => [
        'letters' => ':Attribute ən azı bir hərf ehtiva etməlidir.',
        'mixed' => ':Attribute ən azı bir böyük və bir kiçik hərf ehtiva etməlidir.',
        'numbers' => ':Attribute ən azı bir rəqəm ehtiva etməlidir.',
        'symbols' => ':Attribute ən azı bir simvol ehtiva etməlidir.',
        'uncompromised' => 'Bu :attribute məlumat sızıntısında görünüb. Fərqli :attribute seç.',
    ],
    'regex' => ':Attribute formatı yanlışdır.',
    'required' => ':Attribute sahəsi mütləqdir.',
    'string' => ':Attribute mətn olmalıdır.',
    'unique' => 'Bu :attribute artıq istifadə olunur.',
    'uploaded' => ':Attribute yüklənə bilmədi.',
    'prohibited' => ':Attribute sahəsinə icazə verilmir.',

    'custom' => [],

    'msg' => [
        'phone' => 'Düzgün Azərbaycan telefon nömrəsi yaz, məs. 050 123 45 67.',
        'images_required' => 'Ən azı bir şəkil əlavə et.',
        'image_unreadable' => 'Şəkillərdən biri oxuna bilmədi. Başqa şəkil sına.',
    ],

    'attributes' => [
        'name' => 'ad', 'email' => 'e-poçt', 'phone' => 'telefon', 'password' => 'şifrə',
        'password_confirmation' => 'şifrə təkrarı', 'current_password' => 'cari şifrə',
        'city_id' => 'şəhər', 'category_id' => 'kateqoriya', 'title' => 'başlıq', 'description' => 'təsvir',
        'price' => 'qiymət', 'condition' => 'vəziyyət', 'contact_name' => 'əlaqə adı',
        'contact_phone' => 'telefon nömrəsi', 'contact_email' => 'e-poçt', 'district' => 'rayon', 'address' => 'ünvan',
        'images' => 'şəkillər', 'images.*' => 'şəkil', 'terms' => 'şərtlər', 'message' => 'mesaj', 'subject' => 'mövzu',
        'login' => 'e-poçt və ya telefon', 'q' => 'axtarış',
    ],
];
