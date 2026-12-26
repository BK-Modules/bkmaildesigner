<?php
/**
 * Datos con los que se previsualiza y se prueba un correo.
 *
 * Los correos de pedido se pintan con el último pedido real de la tienda, que es lo que enseña
 * de verdad cómo queda la tabla de productos; el resto de variables llevan un juego de valores
 * de ejemplo. Una variable que no está en ninguna de las dos listas se deja visible como
 * {variable}: en la vista previa es mejor verla que esconderla.
 *
 * Los textos de ejemplo salen del XLF de tienda en el idioma del correo que se enseña, igual que
 * las etiquetas de la tabla de pedido: aquí solo va su origen en inglés.
 *
 * @author BK Modules
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BkMailDesignerSample
{
    /**
     * @param array   $names  Variables de la plantilla, sin llaves
     * @param Context $context
     * @param int     $idLang Idioma del correo; sin él, el del contexto
     *
     * @return array {clave} => valor, incluidas las globales que añade Mail::send
     */
    public static function vars(array $names, Context $context, $idLang = 0)
    {
        // Lo que el comerciante haya fijado manda sobre lo automático: lo puso a propósito, y el
        // campo llega relleno con el valor automático, así que dejarlo tal cual no cambia nada.
        $chosen = array_merge(
            BkMailDesignerConfig::getCustomVars((int) $context->shop->id),
            BkMailDesignerConfig::getSamples((int) $context->shop->id)
        );
        $link = $context->link;
        $idLang = (int) $idLang ?: (int) $context->language->id;
        $texts = self::texts($idLang);
        $vars = [
            '{shop_logo}' => self::logoUrl(),
            '{shop_name}' => Configuration::get('PS_SHOP_NAME', null, null, (int) $context->shop->id),
            '{shop_url}' => $link->getPageLink('index', true, $idLang),
            '{my_account_url}' => $link->getPageLink('my-account', true, $idLang),
            '{guest_tracking_url}' => $link->getPageLink('guest-tracking', true, $idLang),
            '{history_url}' => $link->getPageLink('history', true, $idLang),
            '{order_slip_url}' => $link->getPageLink('order-slip', true, $idLang),
            '{color}' => (string) Configuration::get('PS_MAIL_COLOR'),
        ];

        $order = self::lastOrder($context);
        if ($order) {
            $vars = array_merge($vars, BkMailDesignerOrderVars::forOrder($order, $context));
            $vars['{voucher_num}'] = $texts['voucher'];
            $moneda = new Currency((int) $order->id_currency);
            $vars['{voucher_amount}'] = BkMailDesignerOrderVars::price(10, (string) $moneda->iso_code, $context);
        }

        foreach ($names as $name) {
            $key = '{' . $name . '}';
            if (!isset($vars[$key])) {
                $vars[$key] = self::generic($name, $context, $texts);
            }
        }

        foreach ($chosen as $name => $value) {
            $vars['{' . $name . '}'] = $value;
        }

        return $vars;
    }

    /**
     * Los textos de ejemplo en el idioma del correo.
     *
     * @param int $idLang
     *
     * @return array
     */
    private static function texts($idLang)
    {
        $language = new Language((int) $idLang);
        $locale = Validate::isLoadedObject($language) ? $language->locale : 'en-US';

        $texts = [
            'firstname' => 'Mary',
            'lastname' => 'Taylor',
            'email' => 'mary@example.com',
            'employee' => 'Anne Cooper',
            'message' => 'Hi, could you confirm the delivery date? Thank you.',
            'reply' => 'Hi Mary, your order ships tomorrow and will reach you within 48 hours. Best regards.',
            'comment' => 'We spoke to the customer by phone and are waiting for an answer.',
            'product' => 'Sample product',
            'filename' => 'products.csv',
            'return_state' => 'Package received',
            'voucher' => 'WELCOME10',
            'bank' => 'Example Bank',
            'address' => '1 Example Street<br>10001 Example City',
            'carrier' => 'Example Carrier',
            'payment' => 'Card',
            'status' => 'Accepted',
            'reason' => 'Not what I expected',
            'post_title' => 'Sample blog post',
            'comment_content' => 'Very useful, thanks for the post.',
        ];
        foreach ($texts as $key => $source) {
            $texts[$key] = \BkModules\I18n\V1\Translations::trans('bkmaildesigner', 'Modules.Bkmaildesigner.Shop', $locale, $source);
        }

        return $texts;
    }

    /**
     * URL del logo que el núcleo incrustará en el envío real.
     */
    public static function logoUrl()
    {
        $mail = (string) Configuration::get('PS_LOGO_MAIL');
        $file = $mail !== '' && is_file(_PS_IMG_DIR_ . $mail) ? $mail : (string) Configuration::get('PS_LOGO');

        return Tools::getShopProtocol() . Tools::getShopDomain() . __PS_BASE_URI__ . 'img/' . $file;
    }

    /**
     * @return Order|null
     */
    private static function lastOrder(Context $context)
    {
        $id = (int) Db::getInstance()->getValue(
            'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders`
             WHERE `id_shop` = ' . (int) $context->shop->id . ' AND `valid` = 1
             ORDER BY `id_order` DESC'
        );
        if (!$id) {
            $id = (int) Db::getInstance()->getValue(
                'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders`
                 WHERE `id_shop` = ' . (int) $context->shop->id . ' ORDER BY `id_order` DESC'
            );
        }
        if (!$id) {
            return null;
        }
        $order = new Order($id);

        return Validate::isLoadedObject($order) ? $order : null;
    }

    /**
     * La moneda de la tienda: es la que tienen que enseñar los importes de la vista previa.
     *
     * @param Context $context
     *
     * @return string
     */
    private static function isoTienda(Context $context)
    {
        if (isset($context->currency) && Validate::isLoadedObject($context->currency)) {
            return (string) $context->currency->iso_code;
        }
        $currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT', null, null, (int) $context->shop->id));

        return Validate::isLoadedObject($currency) ? (string) $currency->iso_code : '';
    }

    /**
     * Valor de ejemplo para una variable sin dato real, por familia de nombre.
     *
     * @param string  $name
     * @param Context $context
     * @param array   $texts   Los de texts()
     *
     * @return string
     */
    private static function generic($name, Context $context, array $texts)
    {
        // Los importes de ejemplo llevan la moneda y el formato de la tienda: un escaparate en
        // dólares no puede ver euros en su propia vista previa.
        $iso = self::isoTienda($context);
        $importe = function ($cantidad) use ($iso, $context) {
            return BkMailDesignerOrderVars::price($cantidad, $iso, $context);
        };
        $shopName = (string) Configuration::get('PS_SHOP_NAME', null, null, (int) $context->shop->id);
        $block = $texts['firstname'] . ' ' . $texts['lastname'] . '<br>' . $texts['address'];
        $samples = [
            'firstname' => $texts['firstname'], 'lastname' => $texts['lastname'], 'email' => $texts['email'],
            'passwd' => '••••••••', 'url' => $context->link->getPageLink('my-account', true),
            'link' => $context->link->getPageLink('my-account', true),
            'order_name' => 'KHWLILZLL', 'id_order' => '1042', 'order_link' => $context->link->getPageLink('history', true),
            'admin_order_url' => $context->link->getAdminLink('AdminOrders', true, ['route' => 'admin_orders_view', 'orderId' => 1042]),
            'date' => Tools::displayDate(date('Y-m-d H:i:s'), true),
            'message' => $texts['message'],
            'reply' => $texts['reply'],
            'comment' => $texts['comment'],
            'messages' => $texts['message'],
            'employee' => $texts['employee'], 'attached_file' => '-', 'product_name' => $texts['product'],
            'product' => $texts['product'], 'qty' => '0', 'last_qty' => '3',
            'followup' => 'https://www.example.com/tracking/PQ123456789',
            'meta_products' => $texts['product'], 'filename' => $texts['filename'],
            'id_order_return' => '7', 'state_order_return' => $texts['return_state'],
            'voucher_num' => $texts['voucher'], 'voucher_amount' => $importe(10),
            'bankwire_owner' => $shopName, 'bankwire_details' => 'ES12 3456 7890 1234 5678 9012',
            'bankwire_address' => $texts['bank'], 'check_name' => $shopName,
            'check_address_html' => $texts['address'],
            'carrier' => $texts['carrier'], 'payment' => $texts['payment'],
            'total_paid' => $importe(148.99), 'total_products' => $importe(148.99),
            'total_discounts' => $importe(0), 'total_shipping' => $importe(0),
            'total_tax_paid' => $importe(25.85),
            'delivery_block_html' => $block,
            'invoice_block_html' => $block,
            'products' => BkMailDesignerOrderVars::productRow('BKALT', $texts['product'], $importe(49.99), 1, $importe(49.99)),
            'discounts' => '', 'recycled_packaging_label' => '',
            'status' => $texts['status'], 'reason' => $texts['reason'],
            'discount' => $texts['voucher'], 'phone' => '+34 600 000 000',
            'post_title' => $texts['post_title'], 'comment_content' => $texts['comment_content'],
            'current_coverage' => '3', 'warning_coverage' => '7',
        ];
        if (isset($samples[$name])) {
            return $samples[$name];
        }

        // Familias de nombre: un módulo de terceros llama a lo mismo de muchas maneras y la vista
        // previa tiene que enseñar algo creíble sin conocer ese módulo.
        $rows = BkMailDesignerOrderVars::productRow('BKALT', $texts['product'], $importe(49.99), 1, $importe(49.99));
        $suffixes = [
            '_html' => $rows, '_url' => $context->link->getPageLink('index', true),
            '_link' => $context->link->getPageLink('index', true), '_id' => '1042',
            '_reference' => 'KHWLILZLL', '_date' => Tools::displayDate(date('Y-m-d H:i:s'), true),
            '_email' => $texts['email'], '_name' => $texts['firstname'] . ' ' . $texts['lastname'], '_message' => $samples['message'],
        ];
        foreach ($suffixes as $suffix => $value) {
            if (substr($name, -Tools::strlen($suffix)) === $suffix) {
                return $value;
            }
        }
        if ($name === 'items') {
            return $rows;
        }
        if (strpos($name, 'html_') === 0 || strpos($name, 'status_') === 0) {
            return '<p>' . $samples['message'] . '</p>';
        }
        if (strpos($name, 'date_') === 0) {
            return Tools::displayDate(date('Y-m-d H:i:s'), true);
        }

        return '{' . $name . '}';
    }
}
