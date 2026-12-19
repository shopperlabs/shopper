<?php

declare(strict_types=1);

return [

    'menu' => 'تخفیف‌ها',
    'single' => 'تخفیف',
    'title' => 'مدیریت تخفیف‌ها و تبلیغات',
    'description' => 'ایجاد و مدیریت کدهای تخفیف و تبلیغات که در حین تسویه حساب یا سفارش‌های مشتریان اعمال می‌شوند.',

    'empty_message' => 'هیچ تخفیفی یافت نشد...',
    'search' => 'جستجوی کد تخفیف',
    'name_helptext' => 'مشتریان این کد تخفیف را در حین تسویه حساب وارد می‌کنند.',
    'percentage' => 'درصدی',
    'percentage_description' => 'تخفیف اعمال‌شده بر مبنای درصد',
    'fixed_amount' => 'مبلغ ثابت',
    'fixed_amount_description' => 'تخفیف به‌صورت اعداد کامل',
    'configuration_description' => 'کد تخفیف از لحظه‌ای که دکمه انتشار را فشار می‌دهید اعمال می‌شود و در صورت عدم تغییر فعال می‌ماند.',
    'condition_description' => 'کد تخفیف در صورت عدم تغییر برای همه محصولات اعمال می‌شود.',
    'applies_to' => 'اعمال می‌شود به',
    'entire_order' => 'کل سبد خرید',
    'specific_products' => 'محصولات خاص',
    'select_products' => 'انتخاب محصولات',
    'min_requirement' => 'حداقل نیازمندی‌ها',
    'none' => 'هیچ‌کدام',
    'min_amount' => 'حداقل مبلغ خرید (:currency)',
    'min_value' => 'حداقل مقدار مورد نیاز',
    'applies_only_selected' => 'فقط برای محصولات انتخاب شده اعمال می‌شود.',
    'min_quantity' => 'حداقل تعداد اقلام',
    'customer_eligibility' => 'واجد شرایط بودن مشتری',
    'everyone' => 'همه افراد',
    'specific_customers' => 'مشتریان خاص',
    'select_customers' => 'انتخاب مشتریان',
    'usage_limits' => 'محدودیت‌های استفاده',
    'usage_label' => 'محدود کردن تعداد دفعات استفاده از این تخفیف در کل',
    'usage_label_description' => 'این محدودیت برای همه مشتریان اعمال می‌شود، نه به صورت جداگانه.',
    'usage_value' => 'مقدار محدودیت استفاده',
    'limit_one_per_user' => 'محدودیت یک بار استفاده به ازای هر مشتری',
    'active_dates' => 'تاریخ‌های فعال',
    'active_dates_description' => 'تاریخ‌هایی که تخفیف در دسترس کاربران خواهد بود.',
    'start_date' => 'تاریخ شروع',
    'choose_start_date' => 'انتخاب بازه تاریخ شروع',
    'end_date' => 'تاریخ پایان',
    'choose_end_date' => 'انتخاب تاریخ پایان',
    'empty_code' => 'هنوز اطلاعاتی وارد نشده است.',
    'count_items' => ':count قلم',
    'min_purchase' => 'حداقل خرید',

    'modals' => [
        'stock_available' => ':stock موجود',
        'add_products' => 'افزودن محصولات',
        'add_selected_products' => 'افزودن محصولات انتخاب شده',
        'search_product' => 'جستجوی محصول بر اساس نام',

        'add_customers' => 'افزودن مشتریان',
        'search_customer' => 'جستجوی مشتری بر اساس نام',
        'add_selected_customers' => 'افزودن مشتریان انتخاب شده',

        'remove' => [
            'title' => 'حذف این کد',
            'description' => 'آیا مطمئن هستید که می‌خواهید این کد را حذف کنید؟ تمام این داده‌ها حذف خواهند شد. این اقدام قابل بازگشت نیست.',
            'success_message' => 'کد تخفیف با موفقیت حذف شد!',
        ],
    ],

    'active_today' => 'فعال امروز',
    'active_from_today' => 'فعال از امروز',
    'active_from' => 'فعال از :date',
    'active_date' => 'فعال :date',
    'active_from_to' => 'فعال از :start تا :end',
    'one_per_customer' => 'یک بار برای هر مشتری',

    'save' => 'کد تخفیف :code با موفقیت ذخیره شد!',
    'total_use' => 'تعداد استفاده',

];
