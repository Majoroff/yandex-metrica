<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.YandexMetrica
 *
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 */

namespace JoomlaCenter\Plugin\System\YandexMetrica\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use JoomlaCenter\Plugin\System\YandexMetrica\Helper\CodeBuilder;

/**
 * Read-only live preview of the generated Yandex Metrica counter code.
 */
final class CounterCodeField extends FormField
{
    protected $type = 'CounterCode';

    protected function getInput(): string
    {
        $paramsValue = $this->form->getValue('params');

        if ($paramsValue instanceof Registry) {
            $params = clone $paramsValue;
        } elseif (is_array($paramsValue) || is_object($paramsValue)) {
            $params = new Registry((array) $paramsValue);
        } else {
            $params = new Registry();
        }

        $counterId = (int) $params->get('counter_id', 0);
        $ipEndpoint = $counterId > 0 ? Uri::root() . 'index.php?option=com_ajax&format=raw&yandexmetrica_ip=1&counter_id=' . $counterId : '';
        $code      = CodeBuilder::buildCounterCode($counterId > 0 ? $counterId : null, $params, $ipEndpoint);
        $id        = htmlspecialchars($this->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $buttonId  = $id . '-copy';
        $escaped   = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $copy      = htmlspecialchars(Text::_('PLG_SYSTEM_YANDEXMETRICA_COPY_CODE'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = '<div class="yandex-metrica-code-field">'
            . '<div class="d-flex justify-content-end mb-2">'
            . '<button type="button" id="' . $buttonId . '" class="btn btn-secondary btn-sm" title="' . $copy . '" aria-label="' . $copy . '">'
            . '<span class="icon-copy" aria-hidden="true"></span>'
            . '</button>'
            . '</div>'
            . '<textarea id="' . $id . '" class="form-control font-monospace" rows="18" readonly spellcheck="false"'
            . ' style="min-height:320px; white-space:pre; overflow:auto;">' . $escaped . '</textarea>'
            . '</div>';

        $html .= <<<'JS'
<script>
(function () {
    const textarea = document.getElementById('__FIELD_ID__');
    const copyButton = document.getElementById('__BUTTON_ID__');

    if (!textarea) {
        return;
    }

    const form = textarea.closest('form');

    if (!form) {
        return;
    }

    const copyLabel = __COPY_LABEL__;
    const copiedLabel = __COPIED_LABEL__;
    const siteRoot = __SITE_ROOT__;

    const value = (key, fallback = '') => {
        const field = form.elements['jform[params][' + key + ']'];

        if (!field || typeof field.value === 'undefined' || field.value === '') {
            return fallback;
        }

        return field.value;
    };

    const enabled = (key, fallback = false) => value(key, fallback ? '1' : '0') === '1';

    const trustedDomains = () => {
        const raw = String(value('trusted_domains', '')).trim();

        if (!raw) {
            return [];
        }

        return [...new Set(raw.split(/[\r\n,;]+/)
            .map((item) => item.trim())
            .filter((item) => item && /^[a-z0-9.-]+(?::\d+)?$/i.test(item)))];
    };

    const initConfig = () => {
        const bounceMode = String(value('accurate_track_bounce', 'true'));
        let bounce = true;

        if (bounceMode === 'false') {
            bounce = false;
        } else if (bounceMode === 'custom') {
            bounce = Math.max(1, parseInt(value('accurate_track_bounce_ms', '15000'), 10) || 15000);
        }

        const config = {
            ssr: enabled('ssr', true),
            webvisor: enabled('webvisor', false),
            clickmap: enabled('clickmap', true),
            trackLinks: enabled('track_links', true),
            accurateTrackBounce: bounce,
            trackHash: enabled('track_hash', false),
            sendTitle: enabled('send_title', true)
        };

        if (enabled('ecommerce', false)) {
            config.ecommerce = String(value('ecommerce_layer', 'dataLayer')).trim() || 'dataLayer';
        }

        if (enabled('defer', false)) {
            config.defer = true;
        }

        if (enabled('trigger_event', false)) {
            config.triggerEvent = true;
        }

        if (enabled('disable_ytm', false)) {
            config.disableYtm = true;
        }

        if (enabled('child_iframe', false)) {
            config.childIframe = true;
            const domains = trustedDomains();

            if (domains.length) {
                config.trustedDomains = domains;
            }
        }

        return config;
    };

    const updateCopyState = () => {
        if (copyButton) {
            copyButton.disabled = textarea.value === '';
        }
    };

    const refresh = () => {
        const counterId = parseInt(value('counter_id', '0'), 10) || 0;

        if (counterId <= 0) {
            textarea.value = '';
            updateCopyState();
            return;
        }

        let scriptUrl = 'https://mc.yandex.ru/metrika/tag.js';

        if (enabled('ssr', true)) {
            scriptUrl += '?id=' + counterId;
        }

        const js = "(function(m,e,t,r,i,k,a){\n"
            + "    m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};\n"
            + "    m[i].l=1*new Date();\n"
            + "    for (var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}\n"
            + "    k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)\n"
            + "})(window,document,'script','" + scriptUrl + "','ym');\n"
            + "ym(" + counterId + ",'init'," + JSON.stringify(initConfig()) + ");";

        const ipMode = String(value('ip_address_mode', 'none'));

        if ((ipMode === 'full' || ipMode === 'masked') && siteRoot) {
            const endpoint = siteRoot + 'index.php?option=com_ajax&format=raw&yandexmetrica_ip=1&counter_id=' + counterId;
            js += "\nif (window.fetch) {\n"
                + "    var yandexMetricaIpUrl = " + JSON.stringify(endpoint) + " + '&_=' + Date.now();\n"
                + "    fetch(yandexMetricaIpUrl, {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}})\n"
                + "        .then(function(response){return response.ok ? response.json() : null;})\n"
                + "        .then(function(data){if(data && data.ip){ym(" + counterId + ",'params',{ip_address:data.ip});}})\n"
                + "        .catch(function(){});\n"
                + "}";
        }

        let code = '<!-- Yandex Metrica counter -->\n<script type="text/javascript">\n'
            + js + '\n<\/script>';

        if (enabled('noscript', true)) {
            code += '\n<noscript><div><img src="https://mc.yandex.ru/watch/' + counterId
                + '" style="position:absolute; left:-9999px;" alt="" /></div></noscript>';
        }

        code += '\n<!-- /Yandex Metrica counter -->';

        if (enabled('one_line', false)) {
            code = code.replace(/\s*[\r\n]+\s*/g, ' ').trim();
        }

        textarea.value = code;
        updateCopyState();
    };

    const copyCode = async () => {
        if (!copyButton || !textarea.value) {
            return;
        }

        let copied = false;

        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(textarea.value);
                copied = true;
            } catch (error) {
                copied = false;
            }
        }

        if (!copied) {
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            textarea.focus();
            textarea.select();
            copied = document.execCommand('copy');
            textarea.setSelectionRange(start, end);
        }

        if (copied) {
            const icon = copyButton.querySelector('span');
            copyButton.title = copiedLabel;
            copyButton.setAttribute('aria-label', copiedLabel);

            if (icon) {
                icon.className = 'icon-check';
            }

            window.setTimeout(() => {
                copyButton.title = copyLabel;
                copyButton.setAttribute('aria-label', copyLabel);

                if (icon) {
                    icon.className = 'icon-copy';
                }
            }, 1500);
        }
    };

    if (copyButton) {
        copyButton.addEventListener('click', copyCode);
    }

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
}());
</script>
JS;

        return str_replace(
            ['__FIELD_ID__', '__BUTTON_ID__', '__COPY_LABEL__', '__COPIED_LABEL__', '__SITE_ROOT__'],
            [
                addslashes($this->id),
                addslashes($this->id . '-copy'),
                json_encode(Text::_('PLG_SYSTEM_YANDEXMETRICA_COPY_CODE'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode(Text::_('PLG_SYSTEM_YANDEXMETRICA_CODE_COPIED'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode(Uri::root(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            $html
        );
    }
}
