<?php
/**
 * Traza del módulo en fichero propio. Es la única vía de logging: nada de error_log ni de
 * PrestaShopLogger, que mezclarían estas líneas con las del núcleo.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkMailDesignerLogger
{
    const FILE = 'bkmaildesigner.log';
    /** Tamaño a partir del cual el fichero se rota */
    const MAX_BYTES = 1048576;
    /** Longitud máxima de una entrada: lo que pase se corta */
    const MAX_LENGTH = 2000;

    public static function error($message)
    {
        self::write('error', $message);
    }

    public static function warning($message)
    {
        self::write('warning', $message);
    }

    public static function confirmation($message)
    {
        self::write('confirmation', $message);
    }

    /**
     * Solo escribe con la traza encendida: en marcha normal el fichero no crece.
     */
    public static function debug($message)
    {
        if (BkMailDesignerConfig::isOn(BkMailDesignerConfig::DEBUG)) {
            self::write('debug', $message);
        }
    }

    /**
     * Últimas líneas del fichero, para el visor de la pantalla de ajustes.
     *
     * @param int $lines
     *
     * @return string
     */
    public static function tail($lines = 40)
    {
        $file = self::path();
        if (!is_file($file)) {
            return '';
        }
        $all = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return implode(PHP_EOL, array_slice((array) $all, -$lines));
    }

    /**
     * Fichero del registro, en el directorio de logs de PrestaShop (var/logs), que la tienda cierra al acceso
     * web. Invariante: el registro nunca se escribe bajo modules/, que se sirve tal cual.
     *
     * @return string
     */
    public static function path()
    {
        return _PS_ROOT_DIR_ . '/var/logs/' . self::FILE;
    }

    /**
     * Lleva al registro de la tienda el que el módulo guardaba en su carpeta log/ y borra esa carpeta entera, de modo
     * que bajo modules/ no queda ningún registro descargable. Lo llaman install() y la actualización que lo publique.
     */
    public static function moveLegacyLog()
    {
        $legacy = _PS_MODULE_DIR_ . 'bkmaildesigner/log/';
        if (!is_dir($legacy)) {
            return;
        }
        // El actual y el rotado. Invariante: la carpeta solo se borra con todo su registro ya en var/logs
        foreach (['', '.1'] as $suffix) {
            $source = $legacy . self::FILE . $suffix;
            $target = self::path() . $suffix;
            if (!is_file($source)) {
                continue;
            }
            $moved = is_file($target)
                ? file_put_contents($target, file_get_contents($source) . file_get_contents($target), LOCK_EX) !== false
                    && @unlink($source)
                : @rename($source, $target);
            if (!$moved) {
                return;
            }
        }
        Tools::deleteDirectory($legacy);
    }

    private static function write($level, $message)
    {
        $file = self::path();
        if (is_file($file) && filesize($file) > self::MAX_BYTES) {
            @rename($file, $file . '.1');
        }

        // Una entrada, una línea: sin saltos ni caracteres de control, para que lo que llega de fuera no pueda fingir
        // otra línea, y con tope de longitud, para que un mensaje enorme no fuerce la rotación.
        $message = Tools::substr(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $message), 0, self::MAX_LENGTH);
        @file_put_contents($file, sprintf('[%s] %s: %s%s', date('Y-m-d H:i:s'), strtoupper($level), $message, PHP_EOL), FILE_APPEND);
    }
}
