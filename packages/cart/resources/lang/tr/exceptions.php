<?php

declare(strict_types=1);

return [

    'cart_completed' => 'Sepet zaten tamamlandı.',
    'cart_not_found' => 'Sepet bulunamadı.',
    'cart_owned_by_another_customer' => 'Bu sepet başka bir müşteriye ait.',
    'payment_session_collected' => 'Bu sepet zaten ödendi. Siparişi oluşturmak için ödeme adımını tamamlayın.',
    'insufficient_stock' => 'Bu ürün için yetersiz stok.',
    'price_changed' => 'Sepetinizdeki bir ürünün fiyatı değişti. Lütfen ödeme adımına geçmeden önce sepetinizi gözden geçirin.',
    'missing_price' => 'Bu ürünün :currency para biriminde fiyatı yok.',
    'quantity_minimum' => 'Miktar en az 1 olmalıdır.',
    'line_locked' => 'Bu ürünün anlaşmalı bir fiyatı var ve miktarı değiştirilemez.',
    'line_metadata_conflict' => 'Bu ürün farklı meta verilerle zaten sepette: o satırı güncelleyin veya önce kaldırın.',
    'price_negative' => 'Bir fiyat negatif olamaz.',
    'quantity_rule' => [
        'minimum' => 'Bu ürün en az :minimum miktarında sipariş edilmelidir.',
        'maximum' => 'Bu ürün :maximum miktarının üzerinde sipariş edilemez.',
        'increment' => 'Bu ürün :increment katları halinde sipariş edilmelidir.',
    ],
    'discount_not_found' => 'İndirim kodu bulunamadı.',

    'discount_limit' => [
        'global' => '":code" indirimi kullanım limitine ulaştı ve artık uygulanamaz.',
        'per_user' => 'Müşteri başına bir kullanımla sınırlı olan ":code" indirimini zaten kullandınız.',
        'automatic' => 'otomatik promosyon',
    ],

];
