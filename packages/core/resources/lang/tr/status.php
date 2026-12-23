<?php

declare(strict_types=1);

return [
    'archived' => 'Arşivlendi',
    'awaiting' => 'Beklemede',
    'cancelled' => 'İptal Edildi',
    'completed' => 'Tamamlandı',
    'new' => 'Yeni',
    'not_paid' => 'Ödenmedi',
    'not_refunded' => 'İade edilmedi',
    'partial-refund' => 'Kısmen iade edildi',
    'pending' => 'Beklemede',
    'processing' => 'İşleniyor',
    'treatment' => 'İşlemde',
    'refunded' => 'İade Edildi',
    'rejected' => 'Reddedildi',

    'payment' => [
        'partially_paid' => 'Kısmen ödendi',
        'pending' => 'Ödeme bekliyor',
        'authorized' => 'Yetkilendirildi',
        'paid' => 'Ödendi',
        'partially_refunded' => 'Kısmen iade edildi',
        'refunded' => 'İade Edildi',
        'voided' => 'Geçersiz Kılındı',
    ],

    'shipping' => [
        'unfulfilled' => 'Gerçekleştirilmedi',
        'partially_shipped' => 'Kısmen gönderildi',
        'shipped' => 'Gönderildi',
        'partially_delivered' => 'Kısmen teslim edildi',
        'delivered' => 'Teslim Edildi',
        'partially_returned' => 'Kısmen iade edildi',
        'returned' => 'İade Edildi',
    ],

    'fulfillment' => [
        'pending' => 'Gerçekleştirme bekleniyor',
        'forwarded' => 'Tedarikçiye İletildi',
        'processing' => 'Hazırlanıyor',
        'shipped' => 'Gönderildi',
        'delivered' => 'Teslim Edildi',
        'cancelled' => 'İptal Edildi',
    ],

    'shipment' => [
        'pending' => 'Etiket oluşturuldu',
        'picked_up' => 'Teslim alındı',
        'in_transit' => 'Transitte',
        'at_sorting_center' => 'Tasnif merkezinde',
        'out_for_delivery' => 'Teslimata çıktı',
        'delivered' => 'Teslim Edildi',
        'delivery_failed' => 'Teslimat başarısız',
        'returned' => 'İade Edildi',
    ],

    'stock' => [
        'reserved' => 'Sipariş için ayrıldı',
        'cancelled' => 'İptal edilen siparişten serbest bırakıldı',
    ],

    'discount' => [
        'draft' => 'Taslak',
        'scheduled' => 'Planlandı',
        'active' => 'Aktif',
        'disabled' => 'Devre Dışı',
        'expired' => 'Süresi Doldu',
        'limit_reached' => 'Limite ulaşıldı',
        'inapplicable' => 'Uygulanamaz',
    ],

    'campaign' => [
        'draft' => 'Taslak',
        'scheduled' => 'Planlandı',
        'active' => 'Aktif',
        'disabled' => 'Devre Dışı',
        'expired' => 'Süresi Doldu',
        'budget_exhausted' => 'Bütçe tükendi',
    ],
];
