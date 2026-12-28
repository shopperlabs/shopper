<?php

declare(strict_types=1);

return [

    'tagline' => 'Çevrimiçi alışveriş aracı',

    'customer' => [
        'subject' => ':name mağazasına hoş geldiniz',
        'greeting' => 'Merhaba :name',
        'account_created' => ':website web sitesinde sizin için bir hesap oluşturuldu',
        'set_password' => 'Hesabınıza giriş yapmak için bir şifre seçin.',
        'set_password_action' => 'Şifremi seç',
        'link_expiry' => 'Bu bağlantının süresi :count dakika içinde dolacak. Sonrasında şifremi unuttum sayfasından yeni bir bağlantı isteyin.',
    ],

    'admin' => [
        'subject' => 'Shopper\'a hoş geldiniz',
        'greeting' => 'Merhaba :name',
        'account_created' => ':website web sitesinde sizin için bir yönetici hesabı oluşturuldu',
        'set_password' => 'Yönetim paneline giriş yapmak için bir şifre seçin.',
        'set_password_action' => 'Şifremi seç',
        'link_expiry' => 'Bu bağlantının süresi :count dakika içinde dolacak. Sonrasında şifremi unuttum sayfasından yeni bir bağlantı isteyin.',
    ],

    'low_stock' => [
        'subject' => 'Düşük stok: :product',
        'body' => 'Stok azaldı: :product ürününden :stock adet kaldı. Güvenlik stoğu: :threshold.',
    ],

];
