<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.YandexMetrica
 *
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 */

namespace JoomlaCenter\Plugin\System\YandexMetrica\Helper;

defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Builds Yandex Metrica counter and informer code from plugin parameters.
 */
final class CodeBuilder
{
    /**
     * Builds the asynchronous Yandex Metrica loader and init call.
     */
    public static function buildJavascript(int $counterId, Registry $params, string $ipEndpoint = ''): string
    {
        $config = self::buildInitConfig($params);
        $json   = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!is_string($json)) {
            $json = '{}';
        }

        $scriptUrl = 'https://mc.yandex.ru/metrika/tag.js';

        if ((bool) $params->get('ssr', 1)) {
            $scriptUrl .= '?id=' . $counterId;
        }

        $javascript = "(function(m,e,t,r,i,k,a){\n"
            . "    m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};\n"
            . "    m[i].l=1*new Date();\n"
            . "    for (var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}\n"
            . "    k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)\n"
            . "})(window,document,'script','" . $scriptUrl . "','ym');\n"
            . "ym(" . $counterId . ",'init'," . $json . ");";

        $ipJavascript = self::buildIpTransferJavascript($counterId, $params, $ipEndpoint);

        if ($ipJavascript !== '') {
            $javascript .= "\n" . $ipJavascript;
        }

        return self::formatCode($javascript, (bool) $params->get('one_line', 0));
    }

    /**
     * Builds a complete copyable counter code snippet for the administrator preview.
     */
    public static function buildCounterCode(?int $counterId, Registry $params, string $ipEndpoint = ''): string
    {
        if ($counterId === null || $counterId <= 0) {
            return '';
        }

        $code = "<!-- Yandex Metrica counter -->\n"
            . "<script type=\"text/javascript\">\n"
            . self::buildJavascript($counterId, $params, $ipEndpoint)
            . "\n</script>";

        if ((bool) $params->get('noscript', 1)) {
            $code .= "\n<noscript><div><img src=\"https://mc.yandex.ru/watch/" . $counterId
                . "\" style=\"position:absolute; left:-9999px;\" alt=\"\" /></div></noscript>";
        }

        $code .= "\n<!-- /Yandex Metrica counter -->";

        return self::formatCode($code, (bool) $params->get('one_line', 0));
    }

    /**
     * Formats generated code as a single line when requested.
     */
    private static function formatCode(string $code, bool $oneLine): string
    {
        if (!$oneLine) {
            return $code;
        }

        $formatted = preg_replace('/\s*[\r\n]+\s*/', ' ', $code);

        return is_string($formatted) ? trim($formatted) : trim($code);
    }

    /**
     * Builds the visual informer HTML for automatic output.
     */
    public static function buildInformer(int $counterId, Registry $params, string $siteLanguage = 'ru-RU'): string
    {
        if (!(bool) $params->get('informer_enabled', 0)) {
            return '';
        }

        return self::buildInformerCode($counterId, $params, $siteLanguage);
    }

    /**
     * Builds copyable informer HTML independently of automatic output settings.
     */
    public static function buildInformerCode(int $counterId, Registry $params, string $siteLanguage = 'ru-RU'): string
    {
        if ($counterId <= 0) {
            return '';
        }

        $size      = max(1, min(3, (int) $params->get('informer_size', 3)));
        $arrow     = (int) ((bool) $params->get('informer_arrow_color', 1));
        $textColor = (int) ((bool) $params->get('informer_text_color', 0));
        $indicator = (string) $params->get('informer_indicator', 'pageviews');

        if (!in_array($indicator, ['pageviews', 'visits', 'uniques'], true)) {
            $indicator = 'pageviews';
        }

        $start = self::buildRgbaHex(
            (string) $params->get('informer_color_start', '#ffffff'),
            (int) $params->get('informer_color_start_opacity', 100)
        );
        $end = self::buildRgbaHex(
            (string) $params->get('informer_color_end', '#efefef'),
            (int) $params->get('informer_color_end_opacity', 100)
        );

        $dimensions = [
            1 => [80, 15],
            2 => [80, 31],
            3 => [88, 31],
        ];
        [$width, $height] = $dimensions[$size];

        $type = (string) $params->get('informer_type', 'ext');
        $type = $type === 'simple' ? 'simple' : 'ext';

        $langSetting = strtolower((string) $params->get('informer_language', 'auto'));

        if (!in_array($langSetting, ['auto', 'ru', 'en'], true)) {
            $langSetting = 'auto';
        }

        $lang = $langSetting === 'auto'
            ? (strpos(strtolower($siteLanguage), 'ru') === 0 ? 'ru' : 'en')
            : $langSetting;

        $alt   = $lang === 'ru' ? 'Яндекс.Метрика' : 'Yandex Metrica';
        $title = $lang === 'ru'
            ? 'Яндекс.Метрика: данные за сегодня (просмотры, визиты и посетители)'
            : 'Yandex Metrica: today\'s data (pageviews, sessions and users)';

        $imageUrl = 'https://informer.yandex.ru/informer/' . $counterId . '/'
            . $size . '_' . $arrow . '_' . $start . '_' . $end . '_' . $textColor . '_' . $indicator;
        $statsUrl = 'https://metrika.yandex.ru/stat/?id=' . $counterId . '&amp;from=informer';

        $attributes = '';

        if ($type === 'ext') {
            $attributes = ' class="ym-advanced-informer" data-cid="' . $counterId . '" data-lang="' . $lang . '"';
        }

        $code = '<div class="yandex-metrica-informer">' . "\n"
            . '    <!-- Yandex Metrica informer -->' . "\n"
            . '    <a href="' . $statsUrl . '" target="_blank" rel="nofollow noopener">' . "\n"
            . '        <img src="' . htmlspecialchars($imageUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . "\n"
            . '             style="width:' . $width . 'px; height:' . $height . 'px; border:0;"' . "\n"
            . '             alt="' . htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . "\n"
            . '             title="' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . "\n"
            . '             ' . ltrim($attributes) . ' />' . "\n"
            . '    </a>' . "\n"
            . '    <!-- /Yandex Metrica informer -->' . "\n"
            . '</div>';

        return self::formatCode($code, (bool) $params->get('informer_one_line', 0));
    }

    /**
     * Converts plugin parameters to Yandex Metrica init parameters.
     *
     * @return array<string, mixed>
     */
    public static function buildInitConfig(Registry $params): array
    {
        $config = [
            'ssr'                 => (bool) $params->get('ssr', 1),
            'webvisor'            => (bool) $params->get('webvisor', 0),
            'clickmap'            => (bool) $params->get('clickmap', 1),
            'trackLinks'          => (bool) $params->get('track_links', 1),
            'accurateTrackBounce' => self::getAccurateTrackBounceValue($params),
            'trackHash'           => (bool) $params->get('track_hash', 0),
            'sendTitle'           => (bool) $params->get('send_title', 1),
        ];

        if ((bool) $params->get('ecommerce', 0)) {
            $layer = trim((string) $params->get('ecommerce_layer', 'dataLayer'));
            $config['ecommerce'] = $layer !== '' ? $layer : 'dataLayer';
        }

        if ((bool) $params->get('defer', 0)) {
            $config['defer'] = true;
        }

        if ((bool) $params->get('trigger_event', 0)) {
            $config['triggerEvent'] = true;
        }

        if ((bool) $params->get('disable_ytm', 0)) {
            $config['disableYtm'] = true;
        }

        if ((bool) $params->get('child_iframe', 0)) {
            $config['childIframe'] = true;
            $trustedDomains = self::getTrustedDomains($params);

            if ($trustedDomains !== []) {
                $config['trustedDomains'] = $trustedDomains;
            }
        }

        return $config;
    }

    /**
     * Builds a cache-safe request for the current visitor IP and sends it as visit params.
     */
    private static function buildIpTransferJavascript(int $counterId, Registry $params, string $ipEndpoint): string
    {
        $mode = (string) $params->get('ip_address_mode', 'none');

        if (!in_array($mode, ['full', 'masked'], true) || trim($ipEndpoint) === '') {
            return '';
        }

        $endpoint = json_encode($ipEndpoint, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!is_string($endpoint)) {
            return '';
        }

        return "if (window.fetch) {\n"
            . "    var yandexMetricaIpUrl = " . $endpoint . " + '&_=' + Date.now();\n"
            . "    fetch(yandexMetricaIpUrl, {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}})\n"
            . "        .then(function(response){return response.ok ? response.json() : null;})\n"
            . "        .then(function(data){if(data && data.ip){ym(" . $counterId . ",'params',{ip_address:data.ip});}})\n"
            . "        .catch(function(){});\n"
            . "}";
    }

    /**
     * Returns bool or custom timeout value for accurateTrackBounce.
     *
     * @return bool|int
     */
    private static function getAccurateTrackBounceValue(Registry $params)
    {
        $mode = (string) $params->get('accurate_track_bounce', 'true');

        if ($mode === 'false') {
            return false;
        }

        if ($mode === 'custom') {
            $milliseconds = (int) $params->get('accurate_track_bounce_ms', 15000);

            return max(1, $milliseconds);
        }

        return true;
    }

    /**
     * Parses comma, semicolon or line-separated trusted domains.
     *
     * @return string[]
     */
    private static function getTrustedDomains(Registry $params): array
    {
        $raw = trim((string) $params->get('trusted_domains', ''));

        if ($raw === '') {
            return [];
        }

        $items = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $items = array_map('trim', $items);
        $items = array_filter($items, static function ($value) {
            return $value !== '' && preg_match('/^[a-z0-9.-]+(?::\d+)?$/i', $value);
        });

        return array_values(array_unique($items));
    }

    /**
     * Converts #RRGGBB + opacity percentage to Yandex RRGGBBAA.
     */
    private static function buildRgbaHex(string $color, int $opacity): string
    {
        $color = strtoupper(ltrim(trim($color), '#'));

        if (!preg_match('/^[0-9A-F]{6}$/', $color)) {
            $color = 'FFFFFF';
        }

        $opacity = max(0, min(100, $opacity));
        $alpha   = (int) round(255 * ($opacity / 100));

        return $color . strtoupper(str_pad(dechex($alpha), 2, '0', STR_PAD_LEFT));
    }
}
