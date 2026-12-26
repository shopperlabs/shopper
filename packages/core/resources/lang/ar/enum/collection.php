<?php

declare(strict_types=1);

return [
    'automatic' => 'تلقائية',
    'automatic_description' => 'ستتم إضافة المنتجات التي تطابق الشروط التي تحددها تلقائياً إلى المجموعة.',
    'manual' => 'يدوية',
    'manual_description' => 'أضف المنتجات إلى هذه المجموعة واحداً تلو الآخر.',

    'rules' => [
        'product_title' => 'عنوان المنتج',
        'product_brand' => 'العلامة التجارية للمنتج',
        'product_category' => 'فئة المنتج',
        'product_price' => 'سعر المنتج',
        'compare_at_price' => 'السعر قبل الخصم',
        'inventory_stock' => 'كمية المخزون',
        'product_created_at' => 'تاريخ إنشاء المنتج',
        'product_featured' => 'منتج مميز',
        'product_rating' => 'تقييم المنتج',
        'product_sales_count' => 'عدد مبيعات المنتج',
    ],

    'operator' => [
        'equals_to' => 'يساوي',
        'not_equals_to' => 'لا يساوي',
        'less_than' => 'أقل من',
        'greater_than' => 'أكبر من',
        'starts_with' => 'يبدأ بـ',
        'ends_with' => 'ينتهي بـ',
        'contains' => 'يحتوي على',
        'not_contains' => 'لا يحتوي على',
    ],
];
