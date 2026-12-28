<?php

declare(strict_types=1);

return [

    'save' => ':item başarıyla kaydedildi',
    'create' => ':item başarıyla oluşturuldu',
    'update' => ':item başarıyla güncellendi',
    'delete' => ':item başarıyla silindi',
    'enabled' => ':item başarıyla etkinleştirildi',
    'disabled' => ':item başarıyla devre dışı bırakıldı',
    'verified' => ':item başarıyla doğrulandı',
    'approved' => ':item başarıyla onaylandı',
    'disapproved' => ':item başarıyla reddedildi',
    'visibility' => ':item görünürlüğü başarıyla güncellendi',
    'saved' => 'Kaydedildi',

    'attributes' => [
        'remove' => 'Özellik başarıyla kaldırıldı',
        'enable' => 'Özellik başarıyla etkinleştirildi',
        'disable' => 'Özellik başarıyla devre dışı bırakıldı',
    ],

    'auth' => [
        'password' => 'Bu şifre kayıtlarımızla eşleşmiyor.',
    ],

    'store_info' => 'Mağaza bilgileri başarıyla güncellendi',

    'inventory' => [
        'removed' => 'Envanter başarıyla kaldırıldı.',
        'updated' => 'Stok başarıyla güncellendi.',
    ],

    'initialize' => 'Mağaza başarıyla kuruldu, artık her şeyi yönetebilirsiniz.',

    'legal' => 'Yasal politikanız başarıyla güncellendi',

    'users_roles' => [
        'role_added' => 'Bir rol başarıyla oluşturuldu',
        'role_deleted' => 'Rol başarıyla silindi.',
        'admin_deleted' => 'Yönetici başarıyla silindi',
        'user_id_copied' => 'Kullanıcı kimliği panoya kopyalandı',
        'permission_add' => 'Yeni bir izin oluşturuldu ve bu role eklendi',
        'permission_revoke' => ':permission izni bu rolden kaldırıldı',
        'permission_allow' => ':permission izni bu role verildi',
        'password_changed' => 'Şifreniz başarıyla güncellendi',
        'current_password' => 'Bu sizin mevcut şifreniz değil.',
        'profile_update' => 'Profiliniz başarıyla güncellendi',
        'two_factor_enabled' => 'İki faktörlü doğrulamayı başarıyla etkinleştirdiniz',
        'two_factor_disabled' => 'İki faktörlü doğrulamayı başarıyla devre dışı bıraktınız',
        'two_factor_generate' => 'İki faktörlü doğrulama kurtarma kodlarınızı başarıyla yeniden oluşturdunuz.',
    ],

    'passkeys' => [
        'registered' => 'Passkey’iniz başarıyla kaydedildi',
        'deleted' => 'Passkey’iniz başarıyla silindi',
        'failed' => 'Passkey’iniz kaydedilemedi',
    ],

    'orders' => [
        'archived' => 'Sipariş başarıyla arşivlendi',
    ],

    'payment' => [
        'add' => 'Ödeme yöntemi başarıyla kaydedildi!',
        'update' => 'Ödeme yönteminiz başarıyla güncellendi',
    ],

    'carrier' => [
        'add' => 'Kargo şirketi başarıyla eklendi!',
        'update' => 'Kargo şirketi başarıyla güncellendi.',
    ],

    'products' => [
        'remove' => ':item başarıyla kaldırıldı.',
    ],

    'shipments' => [
        'label_created' => 'Kargo etiketi oluşturuldu',
    ],

    'unauthorized' => [
        'title' => 'Yetkisiz',
        'body' => 'Bu işlemi gerçekleştirme izniniz bulunmuyor.',
        'administrator_role' => 'Yönetici rolünü yalnızca bir yönetici yönetebilir.',
        'customer_role' => 'Müşteri rolü ekip ayarlarından yönetilemez.',
        'administrator_only' => 'Yalnızca bir yönetici izin oluşturabilir veya silebilir.',
        'permission_scope' => 'Yalnızca kendinizde bulunan bir izni verebilirsiniz.',
        'protected_permission' => 'Bu izin panel için gereklidir ve silinemez.',
    ],

    'database' => [
        'view_product' => 'Ürünü görüntüle',
        'view_products' => 'Ürünleri görüntüle',
        'product_import' => [
            'title' => 'Ürün içe aktarma tamamlandı',
            'body' => ':imported ürün içe aktarıldı, :failed başarısız oldu.',
        ],
        'low_stock' => [
            'title' => 'Düşük stok',
            'body' => ':product: :stock adet kaldı, güvenlik stoğu :threshold.',
        ],
        'open' => 'Bildirimleri aç',
        'view_order' => 'Siparişi görüntüle',
        'order_created' => [
            'title' => 'Yeni sipariş alındı',
            'body' => ':number numaralı sipariş az önce verildi.',
        ],
        'order_paid' => [
            'title' => 'Sipariş ödendi',
            'body' => ':number numaralı siparişin ödemesi alındı.',
        ],
        'payment_failed' => [
            'title' => 'Ödeme başarısız',
            'body' => ':number numaralı sipariş için bir ödeme denemesi başarısız oldu.',
        ],
        'payment_voided' => [
            'title' => 'Ödeme iptal edildi',
            'body' => ':number numaralı siparişin ödeme yetkilendirmesi, sipariş kargoya verildikten sonra iptal edildi. Ödemeyi başka bir yolla tahsil edin, ardından siparişi ödendi olarak işaretleyin.',
        ],
        'refund_failed' => [
            'title' => 'İade başarısız',
            'body' => ':number numaralı sipariş için bir iade denemesi başarısız oldu.',
        ],
    ],

];
