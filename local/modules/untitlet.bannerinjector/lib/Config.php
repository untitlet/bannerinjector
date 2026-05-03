<?php
namespace Untitle\BannerInjector\Lib;

/**
 * Класс конфигурации модуля
 */
class Config
{
    private static $instance = null;
    private $moduleId = 'untitlet.bannerinjector';
    
    private $defaults = [
        'enabled' => 'Y',
        'default_css_class' => '.catalog-item,.product-item',
        'cache_time' => 3600,
        'debug_mode' => 'N'
    ];

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Получает значение опции
     */
    public function get($key, $default = null)
    {
        $value = \COption::GetOptionString($this->moduleId, $key);
        
        if ($value === '' && $default !== null) {
            return $default;
        }
        
        if ($value === '' && isset($this->defaults[$key])) {
            return $this->defaults[$key];
        }
        
        return $value;
    }

    /**
     * Устанавливает значение опции
     */
    public function set($key, $value)
    {
        \COption::SetOptionString($this->moduleId, $key, $value);
    }

    /**
     * Получает все настройки модуля
     */
    public function getAll()
    {
        return [
            'enabled' => $this->get('enabled', 'Y'),
            'default_css_class' => $this->get('default_css_class', '.catalog-item,.product-item'),
            'cache_time' => (int)$this->get('cache_time', 3600),
            'debug_mode' => $this->get('debug_mode', 'N'),
            'iblock_id' => $this->get('iblock_id')
        ];
    }

    /**
     * Проверяет включен ли модуль
     */
    public function isEnabled()
    {
        return $this->get('enabled', 'Y') === 'Y';
    }

    /**
     * Проверяет включен ли debug режим
     */
    public function isDebugMode()
    {
        return $this->get('debug_mode', 'N') === 'Y';
    }

    /**
     * Получает ID инфоблока баннеров
     */
    public function getIblockId()
    {
        return (int)$this->get('iblock_id');
    }

    /**
     * Получает дефолтный CSS класс
     */
    public function getDefaultCssClass()
    {
        return $this->get('default_css_class', '.catalog-item,.product-item');
    }

    /**
     * Получает время кеширования
     */
    public function getCacheTime()
    {
        return (int)$this->get('cache_time', 3600);
    }
}
