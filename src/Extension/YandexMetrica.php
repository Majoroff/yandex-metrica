<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.YandexMetrica
 *
 * @copyright   (C) 2026 joomla.center
 * @license     GNU General Public License version 2 or later
 */

namespace JoomlaCenter\Plugin\System\YandexMetrica\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use JoomlaCenter\Plugin\System\YandexMetrica\Helper\CodeBuilder;

/**
 * Generates and inserts a Yandex Metrica tag and optional informer.
 */
final class YandexMetrica extends CMSPlugin implements SubscriberInterface
{
    /**
     * Load the plugin language automatically.
     *
     * @var bool
     */
    protected $autoloadLanguage = true;

    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise'      => 'onAfterInitialise',
            'onBeforeCompileHead'    => 'onBeforeCompileHead',
            'onAfterCleanModuleList' => 'onAfterCleanModuleList',
            'onAfterRender'         => 'onAfterRender',
        ];
    }


    /**
     * Returns the visitor IP for the uncached IP transfer request.
     *
     * @param object $event Joomla application event.
     */
    public function onAfterInitialise($event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $input = $app->getInput();

        if ($input->getInt('yandexmetrica_ip', 0) !== 1) {
            return;
        }

        $counterId = $this->getCounterId();
        $requested = $input->getInt('counter_id', 0);
        $mode      = (string) $this->params->get('ip_address_mode', 'none');

        if ($counterId === null || $requested !== $counterId || !in_array($mode, ['full', 'masked'], true)) {
            $this->sendIpResponse('');

            return;
        }

        $ip = $this->getVisitorIp();

        if ($ip === '') {
            $this->sendIpResponse('');

            return;
        }

        if ($mode === 'masked') {
            $ip = $this->maskIpAddress($ip);
        }

        $this->sendIpResponse($ip);
    }

    /**
     * Adds the JavaScript part of the counter to the document.
     *
     * @param object $event Joomla application event.
     */
    public function onBeforeCompileHead($event): void
    {
        $app = $this->getApplication();

        if (!$this->shouldTrack()) {
            return;
        }

        $document = method_exists($event, 'getDocument') ? $event->getDocument() : $app->getDocument();

        if (!$document instanceof HtmlDocument) {
            return;
        }

        $counterId = $this->getCounterId();

        if ($counterId === null) {
            return;
        }

        $document->getWebAssetManager()->addInlineScript(
            CodeBuilder::buildJavascript($counterId, $this->params, $this->buildIpEndpoint($counterId)),
            ['name' => 'plg.system.yandexmetrica']
        );
    }

    /**
     * Injects the informer as a virtual rendered module into the selected site position.
     * This also makes an otherwise empty position visible to template countModules() checks.
     *
     * @param object $event Joomla module list event.
     */
    public function onAfterCleanModuleList($event): void
    {
        if (!$this->shouldTrack() || !(bool) $this->params->get('informer_enabled', 0)) {
            return;
        }

        $counterId = $this->getCounterId();
        $position  = strtolower(trim((string) $this->params->get('informer_position', '')));

        if ($counterId === null || $position === '') {
            return;
        }

        $modules = $this->getModulesFromEvent($event);

        if ($modules === null) {
            return;
        }

        $app      = $this->getApplication();
        $language = $app->getLanguage()->getTag();
        $content  = CodeBuilder::buildInformer($counterId, $this->params, $language);

        if ($content === '') {
            return;
        }

        $module                  = new \stdClass();
        $module->id              = -975310864;
        $module->title           = 'Yandex Metrica Informer';
        $module->module          = 'mod_yandexmetrica_informer';
        $module->name            = 'yandexmetrica_informer';
        $module->position        = $position;
        $module->content         = $content;
        $module->contentRendered = true;
        $module->showtitle       = 0;
        $module->control         = '';
        $module->style           = null;
        $module->menuid          = 0;
        // Force the "none" chrome so the informer is not wrapped in the template's module markup.
        $module->params          = json_encode(['style' => 'system-none']);

        $order = (string) $this->params->get('informer_order', 'end');
        $index = null;

        if ($order === 'start') {
            foreach ($modules as $i => $existing) {
                if (isset($existing->position) && strtolower((string) $existing->position) === $position) {
                    $index = $i;
                    break;
                }
            }

            if ($index === null) {
                $modules[] = $module;
            } else {
                array_splice($modules, $index, 0, [$module]);
            }
        } else {
            foreach ($modules as $i => $existing) {
                if (isset($existing->position) && strtolower((string) $existing->position) === $position) {
                    $index = $i + 1;
                }
            }

            if ($index === null) {
                $modules[] = $module;
            } else {
                array_splice($modules, $index, 0, [$module]);
            }
        }

        $this->updateModulesEvent($event, $modules);
    }

    /**
     * Reads the module list from both Joomla 4 generic events and Joomla 5/6 concrete events.
     *
     * @param object $event Joomla module list event.
     *
     * @return array<int, object>|null
     */
    private function getModulesFromEvent($event): ?array
    {
        if (method_exists($event, 'getModules')) {
            $modules = $event->getModules();

            return is_array($modules) ? $modules : null;
        }

        if (method_exists($event, 'getArgument')) {
            $modules = $event->getArgument(0, null);

            return is_array($modules) ? $modules : null;
        }

        return null;
    }

    /**
     * Writes the module list back to both Joomla 4 generic events and Joomla 5/6 concrete events.
     *
     * @param object             $event   Joomla module list event.
     * @param array<int, object> $modules Updated module list.
     */
    private function updateModulesEvent($event, array $modules): void
    {
        if (method_exists($event, 'updateModules')) {
            $event->updateModules($modules);

            return;
        }

        if (method_exists($event, 'setArgument')) {
            $event->setArgument(0, $modules);
        }
    }

    /**
     * Adds the noscript image immediately after the opening body tag.
     *
     * @param object $event Joomla application event.
     */
    public function onAfterRender($event): void
    {
        if (!$this->shouldTrack() || !(bool) $this->params->get('noscript', 1)) {
            return;
        }

        $counterId = $this->getCounterId();

        if ($counterId === null) {
            return;
        }

        $app      = $this->getApplication();
        $document = $app->getDocument();

        if (!$document instanceof HtmlDocument) {
            return;
        }

        $body = $app->getBody();

        if (!is_string($body) || stripos($body, '<body') === false) {
            return;
        }

        $marker = 'https://mc.yandex.ru/watch/' . $counterId;

        // Avoid a duplicate fallback image if the same counter was inserted elsewhere.
        if (strpos($body, $marker) !== false) {
            return;
        }

        $noscript = '<noscript><div><img src="' . $marker . '" style="position:absolute; left:-9999px;" alt="" /></div></noscript>';
        $updated  = preg_replace('/(<body\\b[^>]*>)/i', '$1' . $noscript, $body, 1);

        if (is_string($updated) && $updated !== $body) {
            $app->setBody($updated);
        }
    }

    /**
     * Checks whether the current request should contain Metrica output.
     */
    private function shouldTrack(): bool
    {
        $app = $this->getApplication();

        // Never insert analytics or the informer into the administrator application or other clients.
        if (!$app->isClient('site')) {
            return false;
        }

        $excludedGroups = (array) $this->params->get('exclude_user_groups', []);
        $excludedGroups = array_values(array_filter(array_map('intval', $excludedGroups)));

        if ($excludedGroups !== []) {
            $identity = $app->getIdentity();

            if ($identity && array_intersect($excludedGroups, array_map('intval', $identity->getAuthorisedGroups()))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Builds the uncached frontend endpoint used to resolve the current visitor IP.
     */
    private function buildIpEndpoint(int $counterId): string
    {
        $mode = (string) $this->params->get('ip_address_mode', 'none');

        if (!in_array($mode, ['full', 'masked'], true)) {
            return '';
        }

        return Uri::root() . 'index.php?option=com_ajax&format=raw&yandexmetrica_ip=1&counter_id=' . $counterId;
    }

    /**
     * Sends an uncached JSON response and terminates the current request.
     */
    private function sendIpResponse(string $ip): void
    {
        $app = $this->getApplication();

        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->setHeader('Expires', '0', true);

        $json = json_encode(['ip' => $ip], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $app->setBody(is_string($json) ? $json : '{"ip":""}');
        $app->close();
    }

    /**
     * Resolves the visitor IP, taking common reverse-proxy/CDN headers into account.
     */
    private function getVisitorIp(): string
    {
        $server = $this->getApplication()->getInput()->server;
        $candidates = [
            $server->getString('HTTP_CF_CONNECTING_IP', ''),
            $server->getString('HTTP_TRUE_CLIENT_IP', ''),
            $server->getString('HTTP_X_REAL_IP', ''),
            $server->getString('HTTP_X_FORWARDED_FOR', ''),
            $server->getString('REMOTE_ADDR', ''),
        ];

        foreach ($candidates as $candidate) {
            foreach (explode(',', (string) $candidate) as $value) {
                $value = trim($value);

                if ($value !== '' && filter_var($value, FILTER_VALIDATE_IP)) {
                    return $value;
                }
            }
        }

        return '';
    }

    /**
     * Masks IPv4 to /24 and IPv6 to /64.
     */
    private function maskIpAddress(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);

            if (count($parts) === 4) {
                $parts[3] = '0';

                return implode('.', $parts);
            }

            return $ip;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = @inet_pton($ip);

            if (is_string($packed) && strlen($packed) === 16) {
                $masked = substr($packed, 0, 8) . str_repeat("\0", 8);
                $result = @inet_ntop($masked);

                if (is_string($result) && $result !== '') {
                    return $result;
                }
            }
        }

        return $ip;
    }

    /**
     * Returns a valid positive numeric counter ID.
     */
    private function getCounterId(): ?int
    {
        $counterId = (int) $this->params->get('counter_id', 0);

        return $counterId > 0 ? $counterId : null;
    }
}
