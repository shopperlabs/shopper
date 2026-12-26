<?php

declare(strict_types=1);

return [
    'archived' => 'مؤرشف',
    'awaiting' => 'بانتظار الإجراء',
    'cancelled' => 'ملغي',
    'completed' => 'مكتمل',
    'new' => 'جديد',
    'not_paid' => 'غير مدفوع',
    'not_refunded' => 'غير مسترد',
    'partial-refund' => 'مسترد جزئياً',
    'pending' => 'قيد الانتظار',
    'processing' => 'قيد المعالجة',
    'treatment' => 'قيد المراجعة',
    'refunded' => 'مسترد',
    'rejected' => 'مرفوض',

    'payment' => [
        'pending' => 'بانتظار الدفع',
        'authorized' => 'مصرح به',
        'paid' => 'مدفوع',
        'partially_refunded' => 'مسترد جزئياً',
        'refunded' => 'مسترد',
        'voided' => 'ملغاة',
    ],

    'shipping' => [
        'unfulfilled' => 'غير مجهز',
        'partially_shipped' => 'مشحون جزئياً',
        'shipped' => 'تم الشحن',
        'partially_delivered' => 'تم التسليم جزئياً',
        'delivered' => 'تم التسليم',
        'partially_returned' => 'مرتجع جزئياً',
        'returned' => 'مرتجع',
    ],

    'fulfillment' => [
        'pending' => 'بانتظار التجهيز',
        'forwarded' => 'محوّل إلى المورد',
        'processing' => 'قيد التجهيز',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغي',
    ],

    'shipment' => [
        'pending' => 'تم إنشاء البوليصة',
        'picked_up' => 'تم الاستلام من المتجر',
        'in_transit' => 'في الطريق',
        'at_sorting_center' => 'في مركز الفرز',
        'out_for_delivery' => 'خارج للتوصيل',
        'delivered' => 'تم التسليم',
        'delivery_failed' => 'فشل التوصيل',
        'returned' => 'مرتجع',
    ],

    'stock' => [
        'reserved' => 'محجوز للطلب',
        'cancelled' => 'محرّر من طلب ملغي',
    ],

    'discount' => [
        'draft' => 'مسودة',
        'scheduled' => 'مجدول',
        'active' => 'نشط',
        'disabled' => 'معطل',
        'expired' => 'منتهي الصلاحية',
        'limit_reached' => 'تم بلوغ الحد الأقصى',
    ],
];
