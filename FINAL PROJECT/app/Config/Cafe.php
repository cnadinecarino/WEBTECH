<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class Cafe extends BaseConfig
{
    public string $name = 'CAFE!N';
    public string $address = '19 Central Ave, Diliman';
    public string $city = 'Quezon City, Metro Manila';
    public string $phone = '+63 916 513 6582';
    public string $facebook = 'https://www.facebook.com/profile.php?id=100063704666281';
    public string $maps = 'https://www.google.com/maps/search/?api=1&query=CAFE%21N%2019%20Central%20Ave%20Diliman%20Quezon%20City';
    public string $reviews = 'https://www.google.com/search?q=cafein+coffee+bar&kgmid=%2Fg%2F11lzwdrlh_';
    // Set only after confirming current hours with the cafe.
    public string $hours = '';
}
