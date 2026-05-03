<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Untitle\BannerInjector\Lib\Config;

if (!Loader::includeModule('untitlet.bannerinjector')) {
    ShowError('Модуль не установлен');
    return;
}

global $APPLICATION;
$APPLICATION->SetTitle('Настройки модуля "Баннер-Инжектор"');

$aTabs = [
    [
        'DIV' => 'edit1',
        'TAB' => 'Основные настройки',
        'ICON' => 'main_settings',
        'TITLE' => 'Основные параметры модуля'
    ],
    [
        'DIV' => 'edit2',
        'TAB' => 'Дополнительно',
        'ICON' => 'main_settings',
        'TITLE' => 'Дополнительные настройки'
    ]
];

$tabControl = new CAdminTabControl('tabControl', $aTabs);

$config = Config::getInstance();

// Обработка сохранения
$request = \Bitrix\Main\Context::getCurrent()->getRequest();
if ($request->isPost() && check_bitrix_sessid()) {
    $config->set('enabled', $request->getPost('enabled') ?: 'N');
    $config->set('default_css_class', $request->getPost('default_css_class') ?: '.catalog-item,.product-item');
    $config->set('cache_time', (int)$request->getPost('cache_time') ?: 3600);
    $config->set('debug_mode', $request->getPost('debug_mode') ?: 'N');
    
    LocalRedirect($APPLICATION->GetCurPageParam('success=Y'));
}

?>
<form method="POST" action="<?=$APPLICATION->GetCurPage()?>">
    <?=bitrix_sessid_post()?>
    <?$tabControl->Begin();?>
    
    <?if ($request->get('success') == 'Y'):?>
        <div class="adm-info-message"><?=GetMessage('SETTINGS_SAVED')?></div>
    <?endif;?>
    
    <?$tabControl->BeginNextTab();?>
    
    <tr>
        <td width="40%">Включить модуль:</td>
        <td>
            <input type="checkbox" name="enabled" value="Y" <?=$config->isEnabled() ? 'checked' : ''?>>
        </td>
    </tr>
    
    <tr>
        <td>CSS класс товаров по умолчанию:</td>
        <td>
            <input type="text" name="default_css_class" value="<?=htmlspecialcharsbx($config->getDefaultCssClass())?>" size="50">
            <br><small>Перечислите через запятую, например: .catalog-item,.product-item</small>
        </td>
    </tr>
    
    <tr>
        <td>Время кеширования (сек):</td>
        <td>
            <input type="number" name="cache_time" value="<?=$config->getCacheTime()?>" size="10">
        </td>
    </tr>
    
    <?$tabControl->BeginNextTab();?>
    
    <tr>
        <td>Режим отладки:</td>
        <td>
            <input type="checkbox" name="debug_mode" value="Y" <?=$config->isDebugMode() ? 'checked' : ''?>>
            <br><small>Включить логирование событий модуля</small>
        </td>
    </tr>
    
    <tr>
        <td>ID инфоблока баннеров:</td>
        <td>
            <strong><?=$config->getIblockId()?></strong>
            <?if ($config->getIblockId()):?>
                <a href="/bitrix/admin/iblock_edit.php?IBLOCK_ID=<?=$config->getIblockId()?>&type=lists&lang=ru" target="_blank">Перейти к инфоблоку</a>
            <?else:?>
                <br><span style="color:red;">Инфоблок не создан. Переустановите модуль.</span>
            <?endif;?>
        </td>
    </tr>
    
    <?$tabControl->Buttons();?>
    
    <input type="submit" name="save" value="Сохранить" class="adm-btn-save">
    <?=bitrix_sessid_post()?>
    
    <?$tabControl->End();?>
</form>

<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
?>
