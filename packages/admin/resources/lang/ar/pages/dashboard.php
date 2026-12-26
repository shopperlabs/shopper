<?php

declare(strict_types=1);

return [

    'menu' => 'لوحة التحكم',
    'welcome_message' => 'مرحباً بك في Shopper',
    'welcome_description' => 'إليك ما تحتاجه لتجهيز متجرك وتشغيله.',

    'cards' => [
        'doc_title' => 'التوثيق',
    ],

    'guide' => [
        'title' => 'دليل الإعداد',
        'description' => 'أكمل هذه الخطوات لبدء البيع.',
        'progress' => 'من :total مكتمل',
        'dismiss' => 'تجاهل',
        'footer_hint' => 'يمكنك دائماً الوصول إلى هذه الإعدادات لاحقاً.',

        'steps' => [
            'add_product' => [
                'title' => 'أضف منتجك الأول',
                'description' => 'أضف المنتجات مع الأسعار والصور والمتغيرات للبدء في بناء الكتالوج الخاص بك.',
                'action' => 'إضافة منتج',
            ],
            'create_collection' => [
                'title' => 'أنشئ مجموعة',
                'description' => 'نظّم منتجاتك في مجموعات لتسهيل تصفح المتجر على العملاء.',
                'action' => 'إنشاء مجموعة',
            ],
            'setup_zones' => [
                'title' => 'إعداد مناطق الشحن',
                'description' => 'قم بإعداد مناطق الشحن لتحديد أماكن التوصيل وتكلفته.',
                'action' => 'إعداد الشحن',
            ],
            'setup_payments' => [
                'title' => 'إعداد طرق الدفع',
                'description' => 'أضف طرق دفع ليتمكن عملاؤك من سداد قيمة طلباتهم.',
                'action' => 'إعداد المدفوعات',
            ],
            'setup_taxes' => [
                'title' => 'إعداد الضرائب',
                'description' => 'قم بإعداد المناطق الضريبية ومعدلات الضريبة لحساب الضرائب تلقائياً على الطلبات.',
                'action' => 'إعداد الضرائب',
            ],
        ],
    ],

    'stats' => [
        'revenue' => 'إجمالي الإيرادات',
        'products' => 'إجمالي المنتجات',
        'orders' => 'إجمالي الطلبات',
        'customers' => 'إجمالي العملاء',
        'vs_last_month' => 'مقارنة بالشهر الماضي',
        'view_more' => 'عرض المزيد',
    ],

    'chart' => [
        'heading' => 'الأداء',
        'series_label' => 'الإيرادات',
    ],

    'recent_orders' => [
        'heading' => 'أحدث الطلبات',
        'view_all' => 'عرض الكل',
        'empty' => 'لا توجد طلبات بعد.',
    ],

    'top_products' => [
        'heading' => 'المنتجات الأكثر مبيعاً',
        'view_all' => 'عرض الكل',
        'product' => 'المنتج',
        'sales' => 'المبيعات',
        'reviews' => 'التقييمات',
        'empty' => 'لا توجد مبيعات بعد.',
    ],

    'addons' => [
        'title' => 'وسّع إمكانيات متجرك',
        'badge' => 'إضافة',
        'learn_more' => 'اعرف المزيد',
        'configure' => 'إعداد شركات الشحن',

        'stripe' => [
            'title' => 'Stripe',
            'description' => 'اقبل بطاقات الائتمان وApple Pay وGoogle Pay عبر Stripe.',
        ],
        'carriers' => [
            'title' => 'شركات الشحن',
            'description' => 'اربط UPS وFedEx وUSPS وغيرها للحصول على أسعار شحن فورية.',
        ],
    ],

];
