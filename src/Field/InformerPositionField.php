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
use Joomla\CMS\HTML\HTMLHelper;

/**
 * Site module position selector rendered exactly like the Position field
 * on Joomla's module edit page.
 */
final class InformerPositionField extends FormField
{
    protected $type = 'InformerPosition';

    /**
     * Core com_modules layout used by ModulesPositioneditField.
     *
     * @var string
     */
    protected $layout = 'joomla.form.field.modulespositionedit';

    /**
     * Client name (site or administrator).
     *
     * @var string
     */
    protected $client = 'site';

    /**
     * Attach the XML definition and read the requested client.
     */
    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        $result = parent::setup($element, $value, $group);

        if ($result === true) {
            $this->client = $this->element['client'] ? (string) $this->element['client'] : 'site';
        }

        return $result;
    }

    /**
     * Render the same searchable/custom-value position selector used by com_modules.
     */
    protected function getInput()
    {
        $app = Factory::getApplication();
        $app->getLanguage()->load('com_modules', JPATH_ADMINISTRATOR);

        // The Modules HTML service is normally registered when com_modules is booted.
        // Plugin configuration is rendered by com_plugins, so boot it explicitly here.
        if (method_exists($app, 'bootComponent')) {
            $app->bootComponent('com_modules');
        }

        $data      = $this->getLayoutData();
        $clientId  = $this->client === 'administrator' ? 1 : 0;
        $positions = HTMLHelper::_('modules.positions', $clientId, 1, $this->value);

        $data['client']    = $clientId;
        $data['positions'] = $positions;

        $renderer = $this->getRenderer($this->layout);
        $renderer->setComponent('com_modules');
        $renderer->setClient(1);

        return $renderer->render($data);
    }
}
