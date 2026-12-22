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

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use JoomlaCenter\Plugin\System\YandexMetrica\Helper\CodeBuilder;

/**
 * Read-only live preview of the generated Yandex Metrica informer code.
 */
final class InformerCodeField extends FormField
{
    protected $type = 'InformerCode';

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
        $language  = Factory::getApplication()->getLanguage()->getTag();
        $code      = $counterId > 0 ? CodeBuilder::buildInformerCode($counterId, $params, $language) : '';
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
            . '<textarea id="' . $id . '" class="form-control font-monospace" rows="12" readonly spellcheck="false"'
            . ' style="min-height:260px; white-space:pre; overflow:auto;">' . $escaped . '</textarea>'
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

    const value = (key, fallback = '') => {
        const field = form.elements['jform[params][' + key + ']'];

        if (!field || typeof field.value === 'undefined' || field.value === '') {
            return fallback;
        }

        return field.value;
    };

    const color = (key, fallback) => {
        const raw = String(value(key, fallback)).trim().replace(/^#/, '').toUpperCase();
        return /^[0-9A-F]{6}$/.test(raw) ? raw : fallback.replace(/^#/, '').toUpperCase();
    };

    const rgbaHex = (colorValue, opacityValue) => {
        const opacity = Math.max(0, Math.min(100, parseInt(opacityValue, 10) || 0));
        const alpha = Math.round(255 * (opacity / 100)).toString(16).toUpperCase().padStart(2, '0');
        return colorValue + alpha;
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

        let size = parseInt(value('informer_size', '3'), 10) || 3;
        size = Math.max(1, Math.min(3, size));

        const dimensions = {
            1: [80, 15],
            2: [80, 31],
            3: [88, 31]
        };

        let indicator = String(value('informer_indicator', 'pageviews'));

        if (!['pageviews', 'visits', 'uniques'].includes(indicator)) {
            indicator = 'pageviews';
        }

        const type = String(value('informer_type', 'ext')) === 'simple' ? 'simple' : 'ext';
        const arrow = String(value('informer_arrow_color', '1')) === '1' ? 1 : 0;
        const text = String(value('informer_text_color', '0')) === '1' ? 1 : 0;
        const start = rgbaHex(
            color('informer_color_start', '#FFFFFF'),
            value('informer_color_start_opacity', '100')
        );
        const end = rgbaHex(
            color('informer_color_end', '#EFEFEF'),
            value('informer_color_end_opacity', '100')
        );

        let langSetting = String(value('informer_language', 'auto')).toLowerCase();

        if (!['auto', 'ru', 'en'].includes(langSetting)) {
            langSetting = 'auto';
        }

        const documentLanguage = String(document.documentElement.lang || '').toLowerCase();
        const lang = langSetting === 'auto' ? (documentLanguage.indexOf('ru') === 0 ? 'ru' : 'en') : langSetting;
        const alt = lang === 'ru' ? 'Яндекс.Метрика' : 'Yandex Metrica';
        const title = lang === 'ru'
            ? 'Яндекс.Метрика: данные за сегодня (просмотры, визиты и посетители)'
            : "Yandex Metrica: today's data (pageviews, sessions and users)";

        const dimension = dimensions[size];
        const imageUrl = 'https://informer.yandex.ru/informer/' + counterId + '/'
            + size + '_' + arrow + '_' + start + '_' + end + '_' + text + '_' + indicator;
        const statsUrl = 'https://metrika.yandex.ru/stat/?id=' + counterId + '&amp;from=informer';
        const attributes = type === 'ext'
            ? 'class="ym-advanced-informer" data-cid="' + counterId + '" data-lang="' + lang + '"'
            : '';

        let code = '<div class="yandex-metrica-informer">\n'
            + '    <!-- Yandex Metrica informer -->\n'
            + '    <a href="' + statsUrl + '" target="_blank" rel="nofollow noopener">\n'
            + '        <img src="' + imageUrl + '"\n'
            + '             style="width:' + dimension[0] + 'px; height:' + dimension[1] + 'px; border:0;"\n'
            + '             alt="' + alt + '"\n'
            + '             title="' + title + '"\n'
            + (attributes ? '             ' + attributes + ' />\n' : '             />\n')
            + '    </a>\n'
            + '    <!-- /Yandex Metrica informer -->\n'
            + '</div>';

        if (String(value('informer_one_line', '0')) === '1') {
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
            ['__FIELD_ID__', '__BUTTON_ID__', '__COPY_LABEL__', '__COPIED_LABEL__'],
            [
                addslashes($this->id),
                addslashes($this->id . '-copy'),
                json_encode(Text::_('PLG_SYSTEM_YANDEXMETRICA_COPY_CODE'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode(Text::_('PLG_SYSTEM_YANDEXMETRICA_CODE_COPIED'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            $html
        );
    }
}
