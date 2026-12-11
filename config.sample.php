<?php
// mektupvar.com yapılandırması
// Bu dosyayı "config.php" adıyla kopyalayın ya da install.php'yi çalıştırın.
return [
    'db' => [
        'driver'  => 'mysql',          // cPanel için: mysql   |   yerel deneme için: sqlite
        'host'    => 'localhost',
        'name'    => 'cpaneluser_mektupvar',
        'user'    => 'cpaneluser_mektupvar',
        'pass'    => '',
        'sqlite'  => __DIR__ . '/storage/mektupvar.sqlite',
    ],
    // Sitenin tam adresi, sonunda / olmadan
    'app_url' => 'https://mektupvar.com',
    // En az 32 karakterlik rastgele anahtar. Kimlik numaraları bununla şifrelenir.
    // KURULUMDAN SONRA ASLA DEĞİŞTİRMEYİN, yoksa kayıtlı kimlik bilgileri okunamaz.
    'app_key' => 'BURAYA-EN-AZ-32-KARAKTERLIK-RASTGELE-BIR-ANAHTAR',
    'debug'   => false,
];
