<?php

declare(strict_types=1);

return [

    'menu' => 'الخصومات',
    'single' => 'خصم',
    'title' => 'إدارة الخصومات والعروض الترويجية',
    'description' => 'أنشئ وأدر رموز الخصم والعروض الترويجية التي تُطبّق عند إتمام الطلب أو على طلبات العملاء.',

    'empty_message' => 'لم يتم العثور على أي خصم...',
    'search' => 'البحث عن رمز الخصم',
    'name_helptext' => 'سيقوم العملاء بإدخال رمز الخصم هذا عند إتمام الطلب.',
    'percentage' => 'نسبة مئوية',
    'percentage_description' => 'خصم يُطبّق بنسبة %',
    'fixed_amount' => 'مبلغ ثابت',
    'fixed_amount_description' => 'خصم بأرقام صحيحة',
    'configuration_description' => 'يُطبّق رمز الخصم من لحظة الضغط على زر النشر، ويبقى نشطاً ما لم يتم تعديله.',
    'condition_description' => 'يُطبّق رمز الخصم على جميع المنتجات ما لم يتم تعديله.',
    'applies_to' => 'ينطبق على',
    'entire_order' => 'الطلب بالكامل',
    'specific_products' => 'منتجات محددة',
    'select_products' => 'اختر المنتجات',
    'min_requirement' => 'الحد الأدنى للمتطلبات',
    'none' => 'لا يوجد',
    'min_amount' => 'الحد الأدنى لمبلغ الشراء (:currency)',
    'min_value' => 'الحد الأدنى المطلوب',
    'applies_only_selected' => 'ينطبق فقط على المنتجات المحددة.',
    'min_quantity' => 'الحد الأدنى لكمية العناصر',
    'customer_eligibility' => 'أهلية العملاء',
    'everyone' => 'الجميع',
    'specific_customers' => 'عملاء محددون',
    'select_customers' => 'اختر العملاء',
    'usage_limits' => 'حدود الاستخدام',
    'usage_label' => 'تحديد العدد الإجمالي لمرات استخدام هذا الخصم',
    'usage_label_description' => 'ينطبق هذا الحد على جميع العملاء، وليس لكل عميل على حدة.',
    'usage_value' => 'قيمة حد الاستخدام',
    'limit_one_per_user' => 'قصر الاستخدام على مرة واحدة لكل عميل',
    'active_dates' => 'تواريخ التفعيل',
    'active_dates_description' => 'التواريخ التي سيكون فيها الخصم متاحاً للمستخدمين.',
    'start_date' => 'تاريخ البدء',
    'choose_start_date' => 'اختر فترة تاريخ البدء',
    'end_date' => 'تاريخ الانتهاء',
    'choose_end_date' => 'اختر تاريخ الانتهاء',
    'empty_code' => 'لم يتم إدخال أي معلومات بعد.',
    'count_items' => ':count عنصر',
    'min_purchase' => 'الحد الأدنى للشراء',

    'modals' => [
        'stock_available' => ':stock متوفر',
        'add_products' => 'إضافة منتجات',
        'add_selected_products' => 'إضافة المنتجات المحددة',
        'search_product' => 'البحث عن منتج بالاسم',

        'add_customers' => 'إضافة عملاء',
        'search_customer' => 'البحث عن عميل بالاسم',
        'add_selected_customers' => 'إضافة العملاء المحددين',

        'remove' => [
            'title' => 'حذف هذا الرمز',
            'description' => 'هل أنت متأكد من رغبتك في حذف هذا الرمز؟ ستتم إزالة جميع هذه البيانات. لا يمكن التراجع عن هذا الإجراء.',
            'success_message' => 'تمت إزالة رمز الخصم بنجاح!',
        ],
    ],

    'active_today' => 'نشط اليوم',
    'active_from_today' => 'نشط ابتداءً من اليوم',
    'active_from' => 'نشط من :date',
    'active_date' => 'نشط في :date',
    'active_from_to' => 'نشط من :start إلى :end',
    'one_per_customer' => 'مرة واحدة لكل عميل',

    'save' => 'تم حفظ رمز الخصم :code بنجاح!',
    'total_use' => 'مرات الاستخدام',

];
