<?php

declare(strict_types=1);

return [
    'title' => 'Webhook\'lar',
    'add_webhook' => 'Webhook ekle',
    'empty' => 'Webhook aboneliği yok',
    'no_webhook' => 'Henüz webhook aboneliği yok. Mağazanızda olaylar gerçekleştiğinde harici bir sistemi bilgilendirmek için bir tane ekleyin.',
    'events' => 'Olaylar',
    'deliveries' => 'Teslimatlar',
    'no_delivery' => 'Bu webhook için henüz teslimat yok.',
    'attempt' => 'Deneme :number',
    'redeliver' => 'Yeniden gönder',
    'redelivered' => 'Teslimat yeniden kuyruğa alındı.',
    'redeliver_refused' => 'Bu olayın kaynağı artık mevcut değil, yük yeniden gönderilemiyor.',
    'created' => 'Webhook oluşturuldu',
    'updated' => 'Webhook güncellendi',
    'unsafe_url' => 'Webhook URL\'si https kullanmalı ve genel bir adrese çözümlenmelidir.',
    'regenerate_secret' => 'Gizli anahtarı yenile',
    'regenerate_secret_warning' => 'Mevcut gizli anahtar hemen çalışmayı durdurur. Alıcı uç noktanızı yenisiyle güncelleyin.',
    'secret_regenerated' => 'Gizli anahtar yenilendi',
    'secret_reveal' => 'İmzalama gizli anahtarı (şimdi kopyalayın, bir daha gösterilmeyecek): :secret',
    'cap_reached' => 'Maksimum webhook aboneliği sayısına ulaşıldı.',
];
