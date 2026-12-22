<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.YandexMetrica
 *
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;

return new class () implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (strtolower($type) !== 'update') {
            return true;
        }

        $app = Factory::getApplication();

        if (!method_exists($app, 'enqueueMessage')) {
            return true;
        }

        $language     = $app->getLanguage();
        $currentTag   = strtolower((string) $language->getTag());
        $languageTag  = strpos($currentTag, 'ru') === 0 ? 'ru-RU' : 'en-GB';

        $language->load('plg_system_yandexmetrica.sys', JPATH_ADMINISTRATOR, $languageTag, true);

        $jedUrl  = Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_JED_URL');
        $pageUrl = Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_PAGE_URL');

        $message = '<h2 class="mt-3 mb-3">' . Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_TITLE') . '</h2>'
            . '<p>' . Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_JED_TEXT')
            . '<br><a href="' . $jedUrl . '" target="_blank" rel="noopener noreferrer">'
            . Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_JED_LINK') . '</a>.</p>'
            . '<p>' . Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_FEEDBACK_TEXT')
            . '<br><a href="' . $pageUrl . '" target="_blank" rel="noopener noreferrer">'
            . Text::_('PLG_SYSTEM_YANDEXMETRICA_POSTUPDATE_PAGE_LINK') . '</a>.</p>';

        $app->enqueueMessage($message, 'info');

        return true;
    }
};
