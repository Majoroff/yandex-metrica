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
use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/**
 * Counter ID field with a shortcut to the Yandex Metrica counter check on the site frontend.
 */
final class CounterIdField extends TextField
{
    protected $type = 'CounterId';

    protected function getInput(): string
    {
        $input     = parent::getInput();
        $label     = htmlspecialchars(Text::_('PLG_SYSTEM_YANDEXMETRICA_COUNTER_CHECK'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $buttonId  = htmlspecialchars($this->id . '-check', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $inputId   = htmlspecialchars($this->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $root      = Uri::root();
        $adminLang = strtolower((string) Factory::getApplication()->getLanguage()->getTag());
        $checkLang = strpos($adminLang, 'ru') === 0 ? 'ru' : 'en';
        $counterId = (int) $this->value;
        $disabled  = $counterId <= 0 ? ' disabled' : '';

        $html = '<div class="input-group">'
            . $input
            . '<button type="button" id="' . $buttonId . '" class="btn btn-primary"' . $disabled . '>'
            . $label
            . '</button>'
            . '</div>';

        $html .= <<<'JS'
<script>
(function () {
    const input = document.getElementById('__INPUT_ID__');
    const button = document.getElementById('__BUTTON_ID__');

    if (!input || !button) {
        return;
    }

    const root = __ROOT_URL__;
    const language = __CHECK_LANG__;

    const getCounterId = () => {
        const value = String(input.value || '').trim();

        if (!/^\d+$/.test(value)) {
            return 0;
        }

        return parseInt(value, 10) || 0;
    };

    const getCheckUrl = () => {
        const counterId = getCounterId();

        if (counterId <= 0) {
            return '';
        }

        const url = new URL(root, window.location.origin);
        url.searchParams.set('_ym_status-check', String(counterId));
        url.searchParams.set('_ym_lang', language);

        return url.toString();
    };

    const refresh = () => {
        button.disabled = getCounterId() <= 0;
    };

    input.addEventListener('input', refresh);
    input.addEventListener('change', refresh);

    button.addEventListener('click', () => {
        const url = getCheckUrl();

        if (!url) {
            return;
        }

        window.open(url, '_blank', 'noopener,noreferrer');
    });

    refresh();
})();
</script>
JS;

        return strtr($html, [
            '__INPUT_ID__'   => $inputId,
            '__BUTTON_ID__'  => $buttonId,
            '__ROOT_URL__'   => json_encode($root, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            '__CHECK_LANG__' => json_encode($checkLang, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }
}
