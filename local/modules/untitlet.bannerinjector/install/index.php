<?php
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Iblock\ElementTable;

Loc::loadMessages(__FILE__);

class untitlet_bannerinjector extends CModule
{
    var $MODULE_ID = 'untitlet.bannerinjector';
    var $MODULE_VERSION;
    var $MODULE_VERSION_DATE;
    var $MODULE_NAME;
    var $MODULE_DESCRIPTION;
    var $MODULE_GROUP_RIGHTS = 'Y';
    var $PARTNER_NAME;
    var $PARTNER_URI;

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');
        
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('UNTITLE_BANNERINJECTOR_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('UNTITLE_BANNERINJECTOR_MODULE_DESC');
        $this->PARTNER_NAME = Loc::getMessage('UNTITLE_BANNERINJECTOR_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('UNTITLE_BANNERINJECTOR_PARTNER_URI');
    }

    public function doInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->installIBlock();
        $this->installEvents();
        return true;
    }

    public function doUninstall()
    {
        $this->uninstallEvents();
        $this->uninstallIBlock();
        ModuleManager::unRegisterModule($this->MODULE_ID);
        return true;
    }

    private function installIBlock()
    {
        // Создаем тип инфоблока если нет
        $iblockType = new CIBlockType();
        $arType = [
            'ID' => 'lists',
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 100,
            'LANG' => [
                'ru' => ['NAME' => 'Списки'],
                'en' => ['NAME' => 'Lists']
            ]
        ];
        
        $existingType = CIBlockType::GetByID('lists')->Fetch();
        if (!$existingType) {
            $iblockType->Add($arType);
        }

        // Создаем инфоблок
        $ib = new CIBlock;
        $arIBlock = [
            'ACTIVE' => 'Y',
            'NAME' => 'Баннеры для инжекции',
            'CODE' => 'banner_injector',
            'IBLOCK_TYPE_ID' => 'lists',
            'SITE_ID' => ['s1'],
            'SORT' => 100,
            'LIST_PAGE_URL' => '',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
            'CANONICAL_PAGE_URL' => '',
            'INDEX_ELEMENT' => 'Y',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'VERSION' => 2,
            'RIGHTS_MODE' => 'S',
        ];

        $iblockId = $ib->Add($arIBlock);
        
        if ($iblockId) {
            // Создаем свойства
            $this->createIBlockProperties($iblockId);
            
            // Создаем демо-баннеры
            $this->createDemoBanners($iblockId);
            
            // Сохраняем ID инфоблока в опции
            \COption::SetOptionString($this->MODULE_ID, 'iblock_id', $iblockId);
        }
    }

    private function createIBlockProperties($iblockId)
    {
        $ibp = new CIBlockProperty;
        
        $props = [
            [
                'NAME' => 'Позиция',
                'CODE' => 'POSITION',
                'PROPERTY_TYPE' => 'N',
                'IS_REQUIRED' => 'Y',
                'DEFAULT_VALUE' => '0'
            ],
            [
                'NAME' => 'Целевая страница',
                'CODE' => 'TARGET_PAGE',
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'Y'
            ],
            [
                'NAME' => 'CSS класс товаров',
                'CODE' => 'CSS_CLASS_TARGET',
                'PROPERTY_TYPE' => 'S',
                'DEFAULT_VALUE' => '.catalog-item,.product-item'
            ],
            [
                'NAME' => 'Изображение баннера',
                'CODE' => 'BANNER_IMAGE',
                'PROPERTY_TYPE' => 'F',
                'FILE_TYPE' => 'jpg,jpeg,png,gif,webp',
                'MULTIPLE' => 'N'
            ],
            [
                'NAME' => 'HTML контент',
                'CODE' => 'BANNER_HTML',
                'PROPERTY_TYPE' => 'S',
                'USER_TYPE' => 'HTML',
                'MULTIPLE' => 'N'
            ],
            [
                'NAME' => 'Ссылка баннера',
                'CODE' => 'BANNER_LINK_URL',
                'PROPERTY_TYPE' => 'S'
            ],
            [
                'NAME' => 'Target ссылки',
                'CODE' => 'BANNER_LINK_TARGET',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE' => 'C',
                'VALUES' => [
                    ['VALUE' => '_self', 'DEF' => 'Y'],
                    ['VALUE' => '_blank']
                ]
            ],
            [
                'NAME' => 'Rel ссылки',
                'CODE' => 'BANNER_LINK_REL',
                'PROPERTY_TYPE' => 'S',
                'DEFAULT_VALUE' => 'noopener noreferrer'
            ],
            [
                'NAME' => 'Включен',
                'CODE' => 'ENABLED',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE' => 'C',
                'VALUES' => [
                    ['VALUE' => 'Y', 'DEF' => 'Y'],
                    ['VALUE' => 'N']
                ]
            ]
        ];

        foreach ($props as $prop) {
            $prop['IBLOCK_ID'] = $iblockId;
            $ibp->Add($prop);
        }
    }

    private function createDemoBanners($iblockId)
    {
        $el = new CIBlockElement;
        
        $demoBanners = [
            [
                'NAME' => 'Баннер вверху каталога',
                'POSITION' => '0',
                'TARGET_PAGE' => '/catalog/',
                'BANNER_HTML' => '<div class="banner-content"><h3>Новая коллекция!</h3><p>Скидки до 50%</p></div>',
                'BANNER_LINK_URL' => '/catalog/sale/',
                'BANNER_LINK_TARGET' => '_blank'
            ],
            [
                'NAME' => 'Баннер после 3 товара',
                'POSITION' => '3',
                'TARGET_PAGE' => '/catalog/',
                'BANNER_HTML' => '<div class="banner-content"><h3>Хит продаж</h3><p>Только сегодня</p></div>',
                'BANNER_LINK_URL' => '/catalog/hit/',
                'BANNER_LINK_TARGET' => '_self'
            ],
            [
                'NAME' => 'Баннер после 6 товара',
                'POSITION' => '6',
                'TARGET_PAGE' => '^\\/catalog\\/',
                'BANNER_HTML' => '<div class="banner-content"><h3>Бесплатная доставка</h3><p>При заказе от 5000₽</p></div>',
                'BANNER_LINK_URL' => '/delivery/',
                'BANNER_LINK_TARGET' => '_blank'
            ],
            [
                'NAME' => 'Баннер внизу списка',
                'POSITION' => '-1',
                'TARGET_PAGE' => '/sale/',
                'BANNER_HTML' => '<div class="banner-content"><h3>Распродажа</h3><p>Успейте купить!</p></div>',
                'BANNER_LINK_URL' => '/sale/clearance/',
                'BANNER_LINK_TARGET' => '_blank'
            ],
            [
                'NAME' => 'Баннер для новостей',
                'POSITION' => '2',
                'TARGET_PAGE' => '^\\/news\\/',
                'BANNER_HTML' => '<div class="banner-content"><h3>Подпишитесь</h3><p>На наши новости</p></div>',
                'BANNER_LINK_URL' => '/subscribe/',
                'BANNER_LINK_TARGET' => '_blank'
            ]
        ];

        foreach ($demoBanners as $banner) {
            $arFields = [
                'IBLOCK_ID' => $iblockId,
                'NAME' => $banner['NAME'],
                'ACTIVE' => 'Y',
                'ACTIVE_FROM' => date('d.m.Y'),
                'PROPERTY_VALUES' => [
                    'POSITION' => $banner['POSITION'],
                    'TARGET_PAGE' => $banner['TARGET_PAGE'],
                    'CSS_CLASS_TARGET' => '.catalog-item,.product-item',
                    'BANNER_HTML' => $banner['BANNER_HTML'],
                    'BANNER_LINK_URL' => $banner['BANNER_LINK_URL'],
                    'BANNER_LINK_TARGET' => $banner['BANNER_LINK_TARGET'],
                    'BANNER_LINK_REL' => 'noopener noreferrer',
                    'ENABLED' => 'Y'
                ]
            ];
            
            $el->Add($arFields);
        }
    }

    private function uninstallIBlock()
    {
        $iblockId = \COption::GetOptionString($this->MODULE_ID, 'iblock_id');
        if ($iblockId) {
            CIBlock::Delete($iblockId);
            \COption::RemoveOption($this->MODULE_ID, 'iblock_id');
        }
    }

    private function installEvents()
    {
        // Хуки устанавливаются через include.php
    }

    private function uninstallEvents()
    {
        // Хуки удаляются автоматически при удалении модуля
    }
}
