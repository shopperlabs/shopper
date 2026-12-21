<?php

declare(strict_types=1);

return [

    'menu' => 'Kampanyalar',
    'single' => 'kampanya',
    'title' => 'Pazarlama kampanyalarını yönetin',
    'description' => 'Promosyonları, isteğe bağlı bir harcama veya kullanım bütçesiyle bir kampanya altında gruplandırın.',

    'name' => 'Ad',
    'name_placeholder' => '2026 Yaz İndirimi',
    'currency' => 'Para birimi',
    'budget_type' => 'Bütçe türü',
    'budget_amount' => 'Bütçe tutarı',
    'budget_count' => 'Kullanım bütçesi',
    'budget' => 'Bütçe',
    'promotions' => 'Promosyonlar',
    'no_budget' => 'Bütçe yok',
    'currency_frozen_helper' => 'Kampanya bütçe hareketleri kaydettikten sonra para birimi değiştirilemez.',

    'create' => [
        'description' => 'Yeni bir kampanya oluşturun. Sağdaki özet, formu doldurdukça güncellenir.',
    ],

    'edit' => [
        'description' => 'Bu kampanyayı güncelleyin ve bütçe kullanımını inceleyin.',
    ],

    'sections' => [
        'general' => 'Genel',
        'general_description' => 'Kampanyanın adı, para birimi ve görünürlüğü.',
        'budget' => 'Bütçe',
        'budget_description' => 'Bu kampanyanın ne kadar harcayabileceğini veya kaç kez kullanılabileceğini sınırlayın.',
        'schedule' => 'Zamanlama',
        'schedule_description' => 'Kampanyanın ne zaman başlayıp ne zaman biteceği.',
        'advanced' => 'Gelişmiş',
        'advanced_description' => 'Kampanyaya eklenen özel meta veriler.',
    ],

    'summary' => [
        'title' => 'Kampanya özeti',
        'empty' => 'Özetin gerçek zamanlı güncellendiğini görmek için formu doldurun.',
        'rows' => [
            'name' => 'Ad',
            'currency' => 'Para birimi',
            'budget' => 'Bütçe',
            'schedule' => 'Zamanlama',
            'visibility' => 'Görünürlük',
        ],
        'visibility_public' => 'Aktif',
        'visibility_hidden' => 'Devre dışı',
    ],

    'budget_panel' => [
        'title' => 'Bütçe kullanımı',
        'spend' => 'Harcama',
        'count' => 'Kullanım',
        'none' => 'Bu kampanyanın bütçe sınırı yok.',
    ],

    'promotions_panel' => [
        'title' => 'Bağlı promosyonlar',
        'empty' => 'Bu kampanyaya henüz bağlı bir promosyon yok.',
    ],

    'save' => ':name kampanyası başarıyla kaydedildi!',

];
