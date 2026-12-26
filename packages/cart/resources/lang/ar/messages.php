<?php

declare(strict_types=1);

return [

    'exceptions' => [
        'cart_completed' => 'تم إتمام السلة بالفعل.',
        'cart_not_found' => 'لم يتم العثور على السلة.',
        'insufficient_stock' => 'المخزون غير كافٍ لهذا العنصر.',
    ],

    'discount' => [
        'not_found' => 'لم يتم العثور على رمز الخصم.',
        'not_active' => 'الخصم غير نشط.',
        'not_started' => 'لم يبدأ الخصم بعد.',
        'expired' => 'انتهت صلاحية الخصم.',
        'usage_limit_reached' => 'تم الوصول إلى الحد الأقصى لاستخدام الخصم.',
        'already_used' => 'تم استخدام الخصم بالفعل من قبل هذا العميل.',
        'requires_login' => 'يتطلب الخصم تسجيل دخول العميل.',
        'customer_not_eligible' => 'العميل غير مؤهل للاستفادة من هذا الخصم.',
        'not_available_in_zone' => 'الخصم غير متاح في هذه المنطقة.',
        'min_amount_not_reached' => 'لم يتم بلوغ الحد الأدنى لمبلغ الشراء.',
        'min_quantity_not_reached' => 'لم يتم بلوغ الحد الأدنى للكمية.',
        'invalid_value' => 'يجب أن تكون قيمة الخصم أكبر من الصفر.',
        'invalid_percentage' => 'لا يمكن أن تتجاوز نسبة الخصم 100%.',
    ],

];
