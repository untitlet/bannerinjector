<?php
namespace Untitle\BannerInjector\Lib;

use Bitrix\Main\Application;
use Bitrix\Main\Page\Asset;

/**
 * Обработчик для подготовки и вывода баннеров
 */
class BannerHandler
{
    private static $instance = null;
    private $moduleId = 'untitlet.bannerinjector';
    private $iblockId = null;
    private $isEnabled = true;
    private $defaultCssClass = '.catalog-item,.product-item';
    private $cacheTime = 3600;
    private $debugMode = false;

    private function __construct()
    {
        $this->iblockId = \COption::GetOptionString($this->moduleId, 'iblock_id');
        $this->isEnabled = (\COption::GetOptionString($this->moduleId, 'enabled', 'Y') === 'Y');
        $this->defaultCssClass = \COption::GetOptionString($this->moduleId, 'default_css_class', $this->defaultCssClass);
        $this->cacheTime = (int)\COption::GetOptionString($this->moduleId, 'cache_time', $this->cacheTime);
        $this->debugMode = (\COption::GetOptionString($this->moduleId, 'debug_mode', 'N') === 'Y');
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Инициализация хуков
     */
    public function init()
    {
        if (!$this->isEnabled || !$this->iblockId) {
            return;
        }

        // Регистрируем хук на конец страницы
        AddEventHandler('main', 'OnAfterHTMLEnd', [$this, 'onAfterHtmlEnd']);
        
        // Регистрируем хук на изменение элементов инфоблока для инвалидации кеша
        AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', [$this, 'onAfterIBlockElementUpdate']);
        AddEventHandler('iblock', 'OnAfterIBlockElementAdd', [$this, 'onAfterIBlockElementAdd']);
        AddEventHandler('iblock', 'OnAfterIBlockElementDelete', [$this, 'onAfterIBlockElementDelete']);
    }

    /**
     * Хук OnAfterHTMLEnd - вывод баннеров
     */
    public function onAfterHtmlEnd()
    {
        if (!$this->isEnabled || !$this->iblockId) {
            return;
        }

        global $APPLICATION, $CACHE_MANAGER;
        
        $currentPage = $APPLICATION->GetCurPage();
        $cacheId = 'banner_injector_' . md5($currentPage);
        $cacheDir = '/untitlet_bannerinjector/banners';
        
        // Получаем данные из кеша или генерируем новые
        $obCache = new \CTimeCache($this->cacheTime, $cacheDir, ['untitlet.bannerinjector']);
        
        if ($obCache->InitCache($cacheId)) {
            $bannersData = $obCache->GetVars();
        } else {
            $obCache->StartDataCache();
            
            // Получаем баннеры
            $banners = BannerTable::getBannersForPage($currentPage, $this->iblockId);
            
            // Формируем JSON для фронтенда
            $bannersData = $this->prepareBannersJson($banners);
            
            // Добавляем теги для инвалидации
            if ($CACHE_MANAGER) {
                $CACHE_MANAGER->RegisterTag('iblock_banner_' . $this->iblockId);
                $CACHE_MANAGER->RegisterTag('page_' . md5($currentPage));
            }
            
            $obCache->EndDataCache($bannersData);
        }

        // Выводим JS-инжектор
        $this->outputInjectorScript($bannersData);
        
        // Выводим fallback для отключенного JS
        $this->outputFallback($bannersData);
    }

    /**
     * Подготавливает данные баннеров для JSON
     */
    private function prepareBannersJson($banners)
    {
        $result = [];
        
        foreach ($banners as $banner) {
            $imageUrl = '';
            
            // Получаем URL изображения
            if ($banner['BANNER_IMAGE']) {
                $imageUrl = BannerTable::getImageUrl($banner['BANNER_IMAGE']);
            } elseif ($banner['PREVIEW_PICTURE']) {
                $imageUrl = BannerTable::getImageUrl($banner['PREVIEW_PICTURE']);
            } elseif ($banner['DETAIL_PICTURE']) {
                $imageUrl = BannerTable::getImageUrl($banner['DETAIL_PICTURE']);
            }

            // Валидация URL ссылки
            $linkUrl = $banner['BANNER_LINK_URL'];
            if ($linkUrl && !$this->validateUrl($linkUrl)) {
                $linkUrl = '';
            }

            $result[] = [
                'position' => $banner['POSITION'],
                'html' => htmlspecialcharsbx($banner['BANNER_HTML'], ENT_QUOTES | ENT_HTML5),
                'image' => $imageUrl,
                'link_url' => htmlspecialcharsbx($linkUrl, ENT_QUOTES | ENT_HTML5),
                'link_target' => htmlspecialcharsbx($banner['BANNER_LINK_TARGET'], ENT_QUOTES | ENT_HTML5),
                'link_rel' => htmlspecialcharsbx($banner['BANNER_LINK_REL'], ENT_QUOTES | ENT_HTML5),
                'css_class' => htmlspecialcharsbx($banner['CSS_CLASS_TARGET'], ENT_QUOTES | ENT_HTML5)
            ];
        }
        
        return $result;
    }

    /**
     * Выводит JS-инжектор
     */
    private function outputInjectorScript($bannersData)
    {
        if (empty($bannersData)) {
            return;
        }

        $jsonBanners = json_encode($bannersData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        
        // Собираем все уникальные CSS классы
        $allClasses = [];
        foreach ($bannersData as $banner) {
            $classes = explode(',', $banner['css_class']);
            foreach ($classes as $class) {
                $class = trim($class);
                if ($class) {
                    $allClasses[$class] = true;
                }
            }
        }
        
        $selector = implode(',', array_keys($allClasses));
        ?>
<script data-banner-injector>
(function(){
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectBanners);
    } else {
        injectBanners();
    }

    function injectBanners() {
        var targetSelector = '<?= htmlspecialcharsbx($selector, ENT_QUOTES) ?>';
        var banners = <?= $jsonBanners ?>;
        
        if (!banners || !banners.length) {
            return;
        }

        var items = document.querySelectorAll(targetSelector);
        if (!items || !items.length) {
            return;
        }

        banners.forEach(function(banner) {
            var wrapper = banner.link_url ? document.createElement('a') : document.createElement('div');
            wrapper.className = 'banner-injector-item';
            wrapper.innerHTML = banner.html;
            
            if (banner.link_url) {
                wrapper.href = banner.link_url;
                wrapper.target = banner.link_target || '_blank';
                wrapper.rel = banner.link_rel || 'noopener noreferrer';
                
                if (banner.image) {
                    wrapper.style.backgroundImage = 'url(' + banner.image + ')';
                    wrapper.style.backgroundSize = 'cover';
                    wrapper.style.backgroundPosition = 'center';
                    wrapper.style.display = 'block';
                }
            } else if (banner.image) {
                var img = document.createElement('img');
                img.src = banner.image;
                img.alt = 'Banner';
                img.loading = 'lazy';
                img.setAttribute('role', 'img');
                wrapper.appendChild(img);
            }
            
            var pos = parseInt(banner.position) || 0;
            
            if (pos <= 0) {
                // Вставка в начало
                if (items[0] && items[0].parentNode) {
                    items[0].parentNode.insertBefore(wrapper, items[0]);
                }
            } else if (pos === -1 || pos >= items.length) {
                // Вставка в конец
                var lastItem = items[items.length - 1];
                if (lastItem && lastItem.parentNode) {
                    lastItem.parentNode.appendChild(wrapper);
                }
            } else {
                // Вставка после N-го элемента
                var targetItem = items[pos - 1];
                if (targetItem && targetItem.parentNode) {
                    targetItem.insertAdjacentElement('afterend', wrapper);
                }
            }
        });
    }
})();
</script>
<?php
    }

    /**
     * Выводит fallback для отключенного JS
     */
    private function outputFallback($bannersData)
    {
        if (empty($bannersData)) {
            return;
        }
        
        // Fallback выводится через noscript или как скрытый контейнер
        // который может быть обработан сервером
        ?>
<div class="banner-injector-fallback" style="display:none;" data-banners='<?= htmlspecialcharsbx(json_encode($bannersData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>'></div>
<noscript>
    <style>.banner-injector-fallback{display:block!important;}</style>
<?php
        foreach ($bannersData as $banner) {
            echo '<div class="banner-injector-item banner-fallback-item">';
            if ($banner['link_url']) {
                echo '<a href="' . htmlspecialcharsbx($banner['link_url']) . '" target="' . htmlspecialcharsbx($banner['link_target']) . '" rel="' . htmlspecialcharsbx($banner['link_rel']) . '">';
            }
            echo $banner['html'];
            if ($banner['link_url']) {
                echo '</a>';
            }
            echo '</div>';
        }
?>
</noscript>
<?php
    }

    /**
     * Валидация URL
     */
    private function validateUrl($url)
    {
        // Блокируем javascript: и другие опасные схемы
        if (preg_match('/^(javascript|data|vbscript):/i', $url)) {
            return false;
        }
        
        // Разрешаем относительные URL
        if (strpos($url, '/') === 0 || strpos($url, '#') === 0) {
            return true;
        }
        
        // Проверяем абсолютные URL
        return (bool)filter_var($url, FILTER_VALIDATE_URL);
    }

    /**
     * Хук после обновления элемента
     */
    public function onAfterIBlockElementUpdate($arFields)
    {
        if ($arFields['IBLOCK_ID'] == $this->iblockId) {
            BannerTable::clearCache($this->iblockId);
            
            if ($this->debugMode) {
                AddMessage2Log("Banner updated, cache cleared. IBLOCK_ID: {$arFields['IBLOCK_ID']}", 'bannerinjector');
            }
        }
    }

    /**
     * Хук после добавления элемента
     */
    public function onAfterIBlockElementAdd($arFields)
    {
        if ($arFields['IBLOCK_ID'] == $this->iblockId) {
            BannerTable::clearCache($this->iblockId);
            
            if ($this->debugMode) {
                AddMessage2Log("Banner added, cache cleared. IBLOCK_ID: {$arFields['IBLOCK_ID']}", 'bannerinjector');
            }
        }
    }

    /**
     * Хук после удаления элемента
     */
    public function onAfterIBlockElementDelete($arFields)
    {
        if ($arFields['IBLOCK_ID'] == $this->iblockId) {
            BannerTable::clearCache($this->iblockId);
            
            if ($this->debugMode) {
                AddMessage2Log("Banner deleted, cache cleared. IBLOCK_ID: {$arFields['IBLOCK_ID']}", 'bannerinjector');
            }
        }
    }
}
