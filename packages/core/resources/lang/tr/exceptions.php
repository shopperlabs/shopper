<?php

declare(strict_types=1);

return [

    'discount_zone_frozen' => 'Zaten kullanılmış sabit tutarlı bir indirimin bölgesi değiştirilemez. Para birimini tutarlı tutmak için bölge sabit kalır.',

    'discount_terms_frozen' => 'Zaten kullanılmış bir indirimin kodu, türü veya değeri değiştirilemez. Geçmiş kullanımların doğru kalması için bu koşullar sabit kalır.',

    'campaign_budget_exceeded' => '":name" kampanyası bütçesine ulaştı ve artık uygulanamaz.',
    'payment_provider_unavailable' => 'Ödeme sağlayıcısına ulaşılamadı. Lütfen tekrar deneyin.',

    'discount_value' => [
        'not_positive' => 'İndirim değeri sıfırdan büyük olmalıdır.',
        'percentage_out_of_range' => 'Yüzdelik indirim %100\'ü geçemez.',
    ],

    'import' => [
        'invalid_number' => '":handle" ürününün :column sütunu, geçerli bir sayı olmayan ":value" değerini içeriyor.',
        'invalid_boolean' => '":handle" ürününün :column sütunu, TRUE veya FALSE olmayan ":value" değerini içeriyor.',
    ],

];
