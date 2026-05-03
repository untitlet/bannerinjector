<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Untitle\BannerInjector\Lib\Config;

if (!Loader::includeModule('untitlet.bannerinjector')) {
    ShowError('Модуль не установлен');
    return;
}

// Проверка прав
if (!$USER->CanDoOperation('edit_iblock') && !$USER->IsAdmin()) {
    $APPLICATION->AuthForm('Недостаточно прав для доступа');
    return;
}

global $APPLICATION;
$APPLICATION->SetTitle('Список баннеров');

$config = Config::getInstance();
$iblockId = $config->getIblockId();

// Удаление баннера
$request = \Bitrix\Main\Context::getCurrent()->getRequest();
if ($request->isPost() && check_bitrix_sessid() && $request->getPost('action') == 'delete' && $request->getPost('ID')) {
    $el = new CIBlockElement;
    $el->Delete((int)$request->getPost('ID'));
    LocalRedirect($APPLICATION->GetCurPageParam('deleted=Y'));
}

// Фильтр
$filter = [];
$filterActive = false;

if (isset($_GET['filter_active']) && $_GET['filter_active'] !== '') {
    $filter['ACTIVE'] = $_GET['filter_active'];
    $filterActive = true;
}

if (isset($_GET['filter_position']) && $_GET['filter_position'] !== '') {
    $filter['PROPERTY_POSITION'] = $_GET['filter_position'];
    $filterActive = true;
}

// Список
$l = new CAdminList('banner_list', []);

$l->AddGroupAction([
    'delete' => 'Удалить выбранные'
], [
    'delete' => 'Удалить'
]);

$res = CIBlockElement::GetList(
    ['SORT' => 'ASC', 'ID' => 'DESC'],
    array_merge(['IBLOCK_ID' => $iblockId], $filter),
    false,
    false,
    [
        'ID',
        'NAME',
        'ACTIVE',
        'PROPERTY_POSITION',
        'PROPERTY_TARGET_PAGE',
        'PROPERTY_ENABLED'
    ]
);

while ($el = $res->Fetch()) {
    $row = $l->AddRow($el['ID'], $el);
    
    $row->AddField('NAME', '<a href="banner_edit.php?ID=' . $el['ID'] . '&lang=' . LANGUAGE_ID . '">' . htmlspecialcharsbx($el['NAME']) . '</a>');
    $row->AddField('ACTIVE', $el['ACTIVE'] === 'Y' ? 'Да' : 'Нет');
    $row->AddField('PROPERTY_POSITION_VALUE', $el['PROPERTY_POSITION_VALUE']);
    $row->AddField('PROPERTY_TARGET_PAGE_VALUE', htmlspecialcharsbx($el['PROPERTY_TARGET_PAGE_VALUE']));
    $row->AddField('PROPERTY_ENABLED_VALUE', $el['PROPERTY_ENABLED_VALUE'] === 'Y' ? 'Да' : 'Нет');
    
    // Контекстное меню
    $row->AddActions([
        [
            'TEXT' => 'Редактировать',
            'URL' => 'banner_edit.php?ID=' . $el['ID'] . '&lang=' . LANGUAGE_ID,
            'ICON' => 'edit'
        ],
        [
            'TEXT' => 'Удалить',
            'ACTION' => "if(confirm('Вы уверены?')){document.getElementById('action').value='delete';document.getElementById('ids[" . $el['ID'] . "]').checked=true;document.getElementById('banner_list_form').submit();}",
            'ICON' => 'delete'
        ]
    ]);
}

// Заголовки
$l->AddHeaders([
    ['id' => 'ID', 'content' => 'ID', 'sort' => 'v1', 'default' => true],
    ['id' => 'NAME', 'content' => 'Название', 'sort' => 'v1', 'default' => true],
    ['id' => 'ACTIVE', 'content' => 'Активен', 'sort' => 'v1', 'default' => true],
    ['id' => 'PROPERTY_POSITION_VALUE', 'content' => 'Позиция', 'sort' => 'v1', 'default' => true],
    ['id' => 'PROPERTY_TARGET_PAGE_VALUE', 'content' => 'Целевая страница', 'sort' => 'v1', 'default' => true],
    ['id' => 'PROPERTY_ENABLED_VALUE', 'content' => 'Включен', 'sort' => 'v1', 'default' => true]
]);

// Фильтр
$l->AddFilterHeader('Фильтр');
$l->AddFilterItem([
    'id' => 'filter_active',
    'value' => $_GET['filter_active'] ?? '',
    'type' => 'list',
    'items' => [
        '' => 'Все',
        'Y' => 'Да',
        'N' => 'Нет'
    ],
    'name' => 'Активен'
]);
$l->AddFilterItem([
    'id' => 'filter_position',
    'value' => $_GET['filter_position'] ?? '',
    'type' => 'text',
    'name' => 'Позиция'
]);

$l->Display();
?>
<p><a href="banner_edit.php?lang=<?=LANGUAGE_ID?>">Добавить баннер</a> | <a href="/bitrix/admin/settings.php?lang=<?=LANGUAGE_ID?>&mid=untitlet.bannerinjector">Настройки модуля</a></p>

<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
?>
