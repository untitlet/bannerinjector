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

global $APPLICATION, $LJ;
$APPLICATION->SetTitle('Редактирование баннера');

$config = Config::getInstance();
$iblockId = $config->getIblockId();
$ID = (int)$request->get('ID');

$aTabs = [
    [
        'DIV' => 'edit1',
        'TAB' => 'Баннер',
        'ICON' => 'main_settings',
        'TITLE' => 'Параметры баннера'
    ],
    [
        'DIV' => 'edit2',
        'TAB' => 'Ссылка',
        'ICON' => 'main_settings',
        'TITLE' => 'Настройки ссылки'
    ]
];

$tabControl = new CAdminTabControl('tabControl', $aTabs);

// Обработка сохранения
$request = \Bitrix\Main\Context::getCurrent()->getRequest();
$errors = [];

if ($request->isPost() && check_bitrix_sessid()) {
    $arFields = [
        'IBLOCK_ID' => $iblockId,
        'NAME' => $request->getPost('NAME'),
        'ACTIVE' => $request->getPost('ACTIVE') ?: 'N',
        'ACTIVE_FROM' => $request->getPost('ACTIVE_FROM'),
        'PROPERTY_VALUES' => [
            'POSITION' => $request->getPost('POSITION'),
            'TARGET_PAGE' => $request->getPost('TARGET_PAGE'),
            'CSS_CLASS_TARGET' => $request->getPost('CSS_CLASS_TARGET'),
            'BANNER_HTML' => $request->getPost('BANNER_HTML'),
            'BANNER_LINK_URL' => $request->getPost('BANNER_LINK_URL'),
            'BANNER_LINK_TARGET' => $request->getPost('BANNER_LINK_TARGET'),
            'BANNER_LINK_REL' => $request->getPost('BANNER_LINK_REL'),
            'ENABLED' => $request->getPost('ENABLED') ?: 'N'
        ]
    ];
    
    // Валидация URL
    $linkUrl = $arFields['PROPERTY_VALUES']['BANNER_LINK_URL'];
    if ($linkUrl && !validateUrl($linkUrl)) {
        $errors[] = 'Некорректный URL ссылки';
    }
    
    // Обработка изображения
    if (!empty($_FILES['BANNER_IMAGE']['name'])) {
        $arFields['PROPERTY_VALUES']['BANNER_IMAGE'] = $_FILES['BANNER_IMAGE'];
    }
    
    if (empty($errors)) {
        $el = new CIBlockElement;
        
        if ($ID > 0) {
            // Обновление
            if ($el->Update($ID, $arFields)) {
                LocalRedirect('banner_list.php?lang=' . LANGUAGE_ID . '&success=Y');
            } else {
                $errors[] = $el->LAST_ERROR;
            }
        } else {
            // Создание
            $newId = $el->Add($arFields);
            if ($newId) {
                LocalRedirect('banner_list.php?lang=' . LANGUAGE_ID . '&success=Y&ID=' . $newId);
            } else {
                $errors[] = $el->LAST_ERROR;
            }
        }
    }
}

// Загрузка данных для редактирования
$arBanner = null;
if ($ID > 0 && empty($errors)) {
    $res = CIBlockElement::GetList(
        [],
        ['IBLOCK_ID' => $iblockId, 'ID' => $ID],
        false,
        false,
        [
            'ID',
            'NAME',
            'ACTIVE',
            'ACTIVE_FROM',
            'PROPERTY_POSITION',
            'PROPERTY_TARGET_PAGE',
            'PROPERTY_CSS_CLASS_TARGET',
            'PROPERTY_BANNER_IMAGE',
            'PROPERTY_BANNER_HTML',
            'PROPERTY_BANNER_LINK_URL',
            'PROPERTY_BANNER_LINK_TARGET',
            'PROPERTY_BANNER_LINK_REL',
            'PROPERTY_ENABLED'
        ]
    );
    
    $arBanner = $res->Fetch();
}

$strMess = '';
if ($request->get('success') == 'Y') {
    $strMess = '<div class="adm-info-message">' . GetMessage('SAVED') . '</div>';
}

?>
<form method="POST" action="<?=$APPLICATION->GetCurPage()?>?" enctype="multipart/form-data">
    <?=bitrix_sessid_post()?>
    <input type="hidden" name="ID" value="<?=$ID?>">
    <input type="hidden" name="lang" value="<?=LANGUAGE_ID?>">
    
    <?$tabControl->Begin();?>
    
    <?=$strMess?>
    
    <?foreach ($errors as $error):?>
        <div class="adm-error-message"><?=htmlspecialcharsbx($error)?></div>
    <?endforeach;?>
    
    <?$tabControl->BeginNextTab();?>
    
    <tr>
        <td width="40%">Название:</td>
        <td><input type="text" name="NAME" value="<?=htmlspecialcharsbx($arBanner['NAME'] ?? '')?>" size="50"></td>
    </tr>
    
    <tr>
        <td>Активен:</td>
        <td><input type="checkbox" name="ACTIVE" value="Y" <?=($arBanner['ACTIVE'] ?? 'N') === 'Y' ? 'checked' : ''?>></td>
    </tr>
    
    <tr>
        <td>Дата начала активности:</td>
        <td><?=CalendarDate('ACTIVE_FROM', substr($arBanner['ACTIVE_FROM'] ?? '', 0, 10))?></td>
    </tr>
    
    <tr>
        <td>Позиция:</td>
        <td>
            <input type="number" name="POSITION" value="<?=htmlspecialcharsbx($arBanner['PROPERTY_POSITION_VALUE'] ?? '0')?>" size="5">
            <br><small>0 = вверху, 1..N = после N-го товара, -1 = внизу</small>
        </td>
    </tr>
    
    <tr>
        <td>Целевая страница:</td>
        <td>
            <input type="text" name="TARGET_PAGE" value="<?=htmlspecialcharsbx($arBanner['PROPERTY_TARGET_PAGE_VALUE'] ?? '')?>" size="50">
            <br><small>Точный путь (/catalog/) или regex (^\/sale\/)</small>
        </td>
    </tr>
    
    <tr>
        <td>CSS класс товаров:</td>
        <td>
            <input type="text" name="CSS_CLASS_TARGET" value="<?=htmlspecialcharsbx($arBanner['PROPERTY_CSS_CLASS_TARGET_VALUE'] ?? '.catalog-item,.product-item')?>" size="50">
            <br><small>Перечислите через запятую</small>
        </td>
    </tr>
    
    <tr>
        <td>HTML контент:</td>
        <td>
            <textarea name="BANNER_HTML" rows="5" cols="60"><?=htmlspecialcharsbx($arBanner['PROPERTY_BANNER_HTML_VALUE'] ?? '')?></textarea>
        </td>
    </tr>
    
    <tr>
        <td>Изображение:</td>
        <td>
            <?if ($arBanner['PROPERTY_BANNER_IMAGE_VALUE']):?>
                <?=CFile::ShowImage($arBanner['PROPERTY_BANNER_IMAGE_VALUE'], 200, 200, 'border=0')?>
                <br><label><input type="checkbox" name="BANNER_IMAGE_DEL"> Удалить</label>
                <br><?endif;?>
            <input type="file" name="BANNER_IMAGE" size="30">
        </td>
    </tr>
    
    <tr>
        <td>Включен:</td>
        <td><input type="checkbox" name="ENABLED" value="Y" <?=($arBanner['PROPERTY_ENABLED_VALUE'] ?? 'Y') === 'Y' ? 'checked' : ''?>></td>
    </tr>
    
    <?$tabControl->BeginNextTab();?>
    
    <tr>
        <td>URL ссылки:</td>
        <td>
            <input type="text" name="BANNER_LINK_URL" value="<?=htmlspecialcharsbx($arBanner['PROPERTY_BANNER_LINK_URL_VALUE'] ?? '')?>" size="50">
            <br><small>Если пусто, баннер не кликабельный</small>
        </td>
    </tr>
    
    <tr>
        <td>Target ссылки:</td>
        <td>
            <select name="BANNER_LINK_TARGET">
                <option value="_self" <?=($arBanner['PROPERTY_BANNER_LINK_TARGET_VALUE'] ?? '_blank') === '_self' ? 'selected' : ''?>>_self</option>
                <option value="_blank" <?=($arBanner['PROPERTY_BANNER_LINK_TARGET_VALUE'] ?? '_blank') === '_blank' ? 'selected' : ''?>>_blank</option>
            </select>
        </td>
    </tr>
    
    <tr>
        <td>Rel ссылки:</td>
        <td>
            <input type="text" name="BANNER_LINK_REL" value="<?=htmlspecialcharsbx($arBanner['PROPERTY_BANNER_LINK_REL_VALUE'] ?? 'noopener noreferrer')?>" size="50">
            <br><small>По умолчанию: noopener noreferrer</small>
        </td>
    </tr>
    
    <?$tabControl->Buttons();?>
    
    <input type="submit" name="save" value="Сохранить" class="adm-btn-save">
    <input type="button" value="Отмена" onclick="window.location='banner_list.php?lang=<?=LANGUAGE_ID?>'">
    
    <?if ($ID > 0):?>
        <input type="submit" name="delete" value="Удалить" class="adm-btn-delete" onclick="if(!confirm('Вы уверены?')) return false;">
    <?endif;?>
    
    <?=bitrix_sessid_post()?>
    
    <?$tabControl->End();?>
</form>

<?php
function validateUrl($url)
{
    if (preg_match('/^(javascript|data|vbscript):/i', $url)) {
        return false;
    }
    
    if (strpos($url, '/') === 0 || strpos($url, '#') === 0) {
        return true;
    }
    
    return (bool)filter_var($url, FILTER_VALIDATE_URL);
}
?>

<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
?>
