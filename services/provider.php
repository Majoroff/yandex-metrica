<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.YandexMetrica
 *
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use JoomlaCenter\Plugin\System\YandexMetrica\Extension\YandexMetrica;

return new class implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container) {
                $config     = (array) PluginHelper::getPlugin('system', 'yandexmetrica');
                $dispatcher = $container->get(DispatcherInterface::class);

                // Joomla 6 changed CMSPlugin::__construct() to accept the plugin config only.
                // Joomla 4/5 use the legacy dispatcher + config signature.
                if (defined('JVERSION') && version_compare(JVERSION, '6.0.0', '>=')) {
                    $plugin = new YandexMetrica($config);
                    $plugin->setDispatcher($dispatcher);
                } else {
                    $plugin = new YandexMetrica($dispatcher, $config);
                }

                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
