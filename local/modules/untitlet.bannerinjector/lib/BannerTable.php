<?php
namespace Untitle\BannerInjector\Lib;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\TextField;
use Bitrix\Main\Entity\BooleanField;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Iblock\ElementTable as IBlockElementTable;
use Bitrix\Iblock\PropertyEnumerationTable;

/**
 * D7 Entity для работы с баннерами
 */
class BannerTable extends DataManager
{
    public static function getTableName()
    {
        return 'b_iblock_element';
    }

    public static function getMap()
    {
        return [
            new IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true
            ]),
            new IntegerField('IBLOCK_ID', [
                'required' => true
            ]),
            new StringField('NAME', [
                'size' => 255,
                'required' => true
            ]),
            new BooleanField('ACTIVE', [
                'values' => ['Y', 'N']
            ]),
            new TextField('PREVIEW_TEXT'),
            new TextField('DETAIL_TEXT'),
            
            // Свойства инфоблока (подгружаются через reference)
            new ReferenceField(
                'PROPERTY_POSITION',
                '\Bitrix\Iblock\PropertyIndexTable',
                [
                    'join' => 'left',
                    'condition' => [
                        '=REF.IBLOCK_ID' => '#IBLOCK_ID',
                        '=REF.CODE' => 'POSITION'
                    ]
                ]
            ),
        ];
    }

    /**
     * Получает баннеры для текущей страницы
     */
    public static function getBannersForPage($currentPage, $iblockId)
    {
        if (!$iblockId) {
            return [];
        }

        $result = [];
        
        // Используем legacy API для совместимости со старыми версиями
        $res = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'PROPERTY_ENABLED' => 'Y'
            ],
            false,
            false,
            [
                'ID',
                'NAME',
                'PREVIEW_PICTURE',
                'DETAIL_PICTURE',
                'PROPERTY_POSITION',
                'PROPERTY_TARGET_PAGE',
                'PROPERTY_CSS_CLASS_TARGET',
                'PROPERTY_BANNER_IMAGE',
                'PROPERTY_BANNER_HTML',
                'PROPERTY_BANNER_LINK_URL',
                'PROPERTY_BANNER_LINK_TARGET',
                'PROPERTY_BANNER_LINK_REL'
            ]
        );

        while ($banner = $res->Fetch()) {
            // Проверяем соответствие целевой странице
            $targetPage = $banner['PROPERTY_TARGET_PAGE_VALUE'];
            
            if (!self::matchTargetPage($currentPage, $targetPage)) {
                continue;
            }

            $result[] = [
                'ID' => $banner['ID'],
                'POSITION' => (int)$banner['PROPERTY_POSITION_VALUE'],
                'TARGET_PAGE' => $targetPage,
                'CSS_CLASS_TARGET' => $banner['PROPERTY_CSS_CLASS_TARGET_VALUE'] ?: '.catalog-item,.product-item',
                'BANNER_IMAGE' => $banner['PROPERTY_BANNER_IMAGE_VALUE'],
                'BANNER_HTML' => $banner['PROPERTY_BANNER_HTML_VALUE'],
                'BANNER_LINK_URL' => $banner['PROPERTY_BANNER_LINK_URL_VALUE'],
                'BANNER_LINK_TARGET' => $banner['PROPERTY_BANNER_LINK_TARGET_VALUE'] ?: '_blank',
                'BANNER_LINK_REL' => $banner['PROPERTY_BANNER_LINK_REL_VALUE'] ?: 'noopener noreferrer',
                'PREVIEW_PICTURE' => $banner['PREVIEW_PICTURE'],
                'DETAIL_PICTURE' => $banner['DETAIL_PICTURE']
            ];
        }

        // Сортируем по позиции
        usort($result, function($a, $b) {
            return $a['POSITION'] - $b['POSITION'];
        });

        return $result;
    }

    /**
     * Проверяет соответствие текущей страницы целевой
     */
    private static function matchTargetPage($currentPage, $targetPage)
    {
        if (empty($targetPage)) {
            return false;
        }

        // Если начинается с ^, это regex
        if (strpos($targetPage, '^') === 0) {
            return (bool)preg_match($targetPage, $currentPage);
        }

        // Точное совпадение
        return rtrim($currentPage, '/') === rtrim($targetPage, '/');
    }

    /**
     * Получает URL изображения
     */
    public static function getImageUrl($imageId)
    {
        if (!$imageId) {
            return '';
        }

        $file = \CFile::GetPath($imageId);
        return $file ?: '';
    }

    /**
     * Инвалидирует кеш при изменении баннера
     */
    public static function clearCache($iblockId)
    {
        global $CACHE_MANAGER;
        
        if ($CACHE_MANAGER) {
            $CACHE_MANAGER->ClearByTag('iblock_banner_' . $iblockId);
        }
    }
}
