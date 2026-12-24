<?php
/**
 * BK Mail Designer — actualización a 1.0.5.
 *
 * El registro del módulo vive en el directorio de logs de PrestaShop (BkMailDesignerLogger::path()). Lleva allí el que haya en
 * modules/bkmaildesigner/log/ y borra esa carpeta, de modo que bajo modules/ no queda ningún registro descargable. Sin la
 * carpeta antigua no hace nada.
 *
 * Además pone en checo el nombre de las pestañas del back office que siguen con el nombre de serie en inglés. Un nombre
 * que el comerciante haya cambiado se queda como está.
 *
 * Sin cambios de esquema. Idempotente.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_0_5($module)
{
    BkMailDesignerLogger::moveLegacyLog();

    $names = [
        ['AdminBkMailDesignerTab', 'cs', 'Mail Designer', 'Návrhář e-mailů'],
        ['AdminBkMailDesigner', 'cs', 'Emails', 'E-maily'],
    ];
    foreach ($names as list($class, $iso, $default, $name)) {
        $ok = Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'tab_lang` tl
             INNER JOIN `' . _DB_PREFIX_ . 'tab` t ON t.`id_tab` = tl.`id_tab`
             INNER JOIN `' . _DB_PREFIX_ . 'lang` l ON l.`id_lang` = tl.`id_lang`
             SET tl.`name` = \'' . pSQL($name) . '\'
             WHERE t.`class_name` = \'' . pSQL($class) . '\' AND t.`module` = \'bkmaildesigner\'
               AND l.`iso_code` = \'' . pSQL($iso) . '\' AND tl.`name` = \'' . pSQL($default) . '\''
        );
        if (!$ok) {
            return false;
        }
    }

    BkMailDesignerLogger::confirmation('Actualizado a 1.0.5');
    \BkModules\Registry\V2\InstallReporter::report($module->name, '1.0.5', 'upgrade');

    return true;
}
