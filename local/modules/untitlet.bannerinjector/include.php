<?php
// Файл подключения модуля
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Untitle\BannerInjector\Lib\BannerHandler;
use Untitle\BannerInjector\Lib\Config;

// Автозагрузка классов
spl_autoload_register(function ($class) {
    $prefix = 'Untitle\\BannerInjector\\Lib\\';
    $baseDir = __DIR__ . '/lib/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Инициализация обработчика если модуль активен
if (Loader::includeModule('untitlet.bannerinjector')) {
    $config = Config::getInstance();
    
    if ($config->isEnabled()) {
        $handler = BannerHandler::getInstance();
        $handler->init();
    }
}
