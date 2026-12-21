<?php

declare(strict_types=1);

return [

    'system' => [
        'dashboard' => [
            'display_name' => 'Kontrol Paneline Erişim',
            'description' => 'Kullanıcının yönetim kontrol paneline erişmesine izin verir.',
        ],
        'settings' => [
            'display_name' => 'Ayarlara Erişim',
            'description' => 'Kullanıcının ayar sayfalarını görüntülemesine ve yönetmesine izin verir.',
        ],
        'users' => [
            'display_name' => 'Kullanıcıları Görüntüle',
            'description' => 'Kullanıcının ekip ve rol yönetimi alanına erişmesine izin verir.',
        ],
    ],

    'generate' => [
        'browse' => [
            'display_name' => ':item Gözat',
            'description' => 'Arama, filtreler ve sayfalandırma ile tüm :item kayıtlarına göz atılmasına izin verir.',
        ],
        'read' => [
            'display_name' => ':item Oku',
            'description' => 'Tek bir :item kaydının tüm detaylarının okunmasına izin verir.',
        ],
        'edit' => [
            'display_name' => ':item Düzenle',
            'description' => 'Mevcut bir :item kaydının düzenlenmesine ve güncellenmesine izin verir.',
        ],
        'create' => [
            'display_name' => ':item Oluştur',
            'description' => 'Yeni bir :item kaydı oluşturulmasına izin verir.',
        ],
        'delete' => [
            'display_name' => ':item Sil',
            'description' => 'Bir :item kaydının kalıcı olarak silinmesine izin verir.',
        ],
    ],

];
