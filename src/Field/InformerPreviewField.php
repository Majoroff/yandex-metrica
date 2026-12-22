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
use Joomla\Registry\Registry;
use JoomlaCenter\Plugin\System\YandexMetrica\Helper\CodeBuilder;

/**
 * Live read-only preview of the Yandex Metrica informer appearance.
 */
final class InformerPreviewField extends FormField
{
    protected $type = 'InformerPreview';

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
        $previewId = htmlspecialchars($this->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $message   = htmlspecialchars(Text::_('PLG_SYSTEM_YANDEXMETRICA_INFORMER_PREVIEW_NO_ID'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $content = $counterId > 0
            ? CodeBuilder::buildInformerCode($counterId, $params, 'ru-RU')
            : '<span class="text-muted">' . $message . '</span>';

        $html = '<div id="' . $previewId . '" class="yandex-metrica-informer-preview border rounded p-3 d-flex align-items-center"'
            . ' style="min-height:64px; background:repeating-conic-gradient(rgba(127,127,127,.08) 0 25%, transparent 0 50%) 50% / 16px 16px;">'
            . $content . '</div>';

        $html .= <<<'JS'
<script>
(function () {
    const preview = document.getElementById('__FIELD_ID__');

    if (!preview) {
        return;
    }

    const form = preview.closest('form');

    if (!form) {
        return;
    }

    const noIdMessage = __NO_ID_MESSAGE__;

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

    const refresh = () => {
        const counterId = parseInt(value('counter_id', '0'), 10) || 0;

        if (counterId <= 0) {
            preview.innerHTML = '<span class="text-muted"></span>';
            preview.querySelector('span').textContent = noIdMessage;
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
        const dimension = dimensions[size];
        const src = 'https://informer.yandex.ru/informer/' + counterId + '/'
            + size + '_' + arrow + '_' + start + '_' + end + '_' + text + '_' + indicator;

        const img = document.createElement('img');
        img.src = src;
        img.width = dimension[0];
        img.height = dimension[1];
        img.alt = 'Yandex Metrica';
        img.style.border = '0';
        img.style.width = dimension[0] + 'px';
        img.style.height = dimension[1] + 'px';

        preview.replaceChildren(img);
    };

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
}());
</script>
JS;

        return str_replace(
            ['__FIELD_ID__', '__NO_ID_MESSAGE__'],
            [addslashes($this->id), json_encode(Text::_('PLG_SYSTEM_YANDEXMETRICA_INFORMER_PREVIEW_NO_ID'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
            $html
        );
    }
}
