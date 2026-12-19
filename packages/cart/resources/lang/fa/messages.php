<?php

declare(strict_types=1);

return [

    'exceptions' => [
        'cart_completed' => 'سبد خرید قبلاً تکمیل شده است.',
        'cart_not_found' => 'سبد خرید یافت نشد.',
        'insufficient_stock' => 'موجودی این کالا کافی نیست.',
    ],

    'discount' => [
        'not_found' => 'کد تخفیف یافت نشد.',
        'not_active' => 'تخفیف فعال نیست.',
        'not_started' => 'تخفیف هنوز شروع نشده است.',
        'expired' => 'تخفیف منقضی شده است.',
        'usage_limit_reached' => 'حد مجاز استفاده از تخفیف به پایان رسیده است.',
        'already_used' => 'این تخفیف قبلاً توسط این مشتری استفاده شده است.',
        'requires_login' => 'این تخفیف نیازمند ورود مشتری است.',
        'customer_not_eligible' => 'مشتری واجد شرایط استفاده از این تخفیف نیست.',
        'not_available_in_zone' => 'این تخفیف در این منطقه در دسترس نیست.',
        'min_amount_not_reached' => 'حداقل مبلغ خرید برآورده نشده است.',
        'min_quantity_not_reached' => 'حداقل تعداد برآورده نشده است.',
        'invalid_value' => 'مقدار تخفیف باید بیشتر از صفر باشد.',
        'invalid_percentage' => 'درصد تخفیف نمی‌تواند از 100% بیشتر باشد.',
    ],

];
