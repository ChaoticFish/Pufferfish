<?php

/**
 * @package     Pufferfish
 * @subpackage  pkg_pufferfish
 * @version     0.13.0
 * @copyright   (C) 2026 Chaotic Fish Design
 * @license     GNU General Public License version 2 or later
 *
 * Install guard and housekeeping for the Pufferfish package.
 *
 * - Refuses to install or update on PHP below 8.2 or Joomla below 5.
 * - Install check: before anything is copied, checks that every file in the
 *   package is there and unchanged (a cut-short download, or a transfer that
 *   drops files, is caught here and named). The build fills in the list; in
 *   the source it is empty, which skips the check.
 * - Switches each plugin on only the first time it is installed (the content
 *   plugin, then the editor button), and puts the content plugin just after
 *   Chaos Filet if that is installed. Later installs and updates leave their
 *   on/off state and order alone.
 *
 * Kept free of newer PHP syntax so it parses, and can say why, on old servers.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            InstallerScriptInterface::class,
            new class ($container->get(AdministratorApplication::class), $container->get(DatabaseInterface::class)) implements InstallerScriptInterface {
                const MIN_PHP    = '8.2.0';
                const MIN_JOOMLA = '5.0.0';

                /** Files the package must hold, with SHA-256 (line endings as \n). Filled in by build.py. */
                private $expected = array(/*EXPECTED*/);

                private $app;
                private $db;

                /** Per plugin group: true if that plugin existed before this run (filled in preflight). */
                private $existed = array();

                public function __construct($app, $db)
                {
                    $this->app = $app;
                    $this->db  = $db;
                }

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
                    if ($type === 'uninstall') {
                        return true;
                    }

                    // The package's own language file, from the zip (install) or the site (update).
                    $this->app->getLanguage()->load('pkg_pufferfish.sys', __DIR__)
                        || $this->app->getLanguage()->load('pkg_pufferfish.sys', JPATH_ADMINISTRATOR);

                    if (version_compare(PHP_VERSION, self::MIN_PHP, '<')) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_PUFFERFISH_NEEDS_PHP', '8.2', PHP_VERSION), 'error');

                        return false;
                    }

                    $problems = $this->checkFiles($adapter);

                    if ($problems) {
                        $shown = array_slice($problems, 0, 12);
                        $more  = count($problems) - count($shown);
                        $list  = implode(', ', $shown) . ($more > 0 ? ' +' . $more : '');
                        $text  = Text::_('PKG_PUFFERFISH_INSTALL_INCOMPLETE');

                        if ($text === 'PKG_PUFFERFISH_INSTALL_INCOMPLETE') {
                            $text = 'Pufferfish was not installed: some files in the package are missing or changed. Download it again and try once more. Files: %s';
                        }

                        $this->app->enqueueMessage(sprintf($text, $list), 'error');

                        return false;
                    }

                    if (version_compare(JVERSION, self::MIN_JOOMLA, '<')) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_PUFFERFISH_NEEDS_JOOMLA', (new Version())->getShortVersion()), 'error');

                        return false;
                    }

                    foreach (array('content', 'editors-xtd') as $group) {
                        $this->existed[$group] = $this->pluginExists($group);
                    }

                    return true;
                }

                public function postflight(string $type, InstallerAdapter $adapter): bool
                {
                    if ($type === 'uninstall') {
                        return true;
                    }

                    // Only a plugin that didn't exist before this run is switched on (and the content plugin placed).
                    if (empty($this->existed['content'])) {
                        $this->enable('content');
                        $this->placeAfterFilet();
                    }

                    if (empty($this->existed['editors-xtd'])) {
                        $this->enable('editors-xtd');
                    }

                    $version = (string) $adapter->getManifest()->version;

                    if ($type === 'update') {
                        $this->renameChaosLook();
                        $this->app->enqueueMessage(Text::sprintf('PKG_PUFFERFISH_UPDATED', $version), 'message');
                    } else {
                        $this->app->enqueueMessage(Text::_('PKG_PUFFERFISH_INSTALLED'), 'message');
                    }

                    return true;
                }

                /** @return string[] names of files that are missing or changed; empty when all is well or the check is off */
                private function checkFiles(InstallerAdapter $adapter): array
                {
                    if (!$this->expected) {
                        return array();
                    }

                    $root = rtrim((string) $adapter->getParent()->getPath('source'), '/\\');
                    $bad  = array();

                    foreach ($this->expected as $rel => $hash) {
                        $file = $root . '/' . $rel;

                        if (!is_file($file)) {
                            $bad[] = $rel;
                            continue;
                        }

                        $data = (string) file_get_contents($file);

                        if (hash('sha256', str_replace("\r\n", "\n", $data)) !== $hash) {
                            $bad[] = $rel;
                        }
                    }

                    return $bad;
                }

                private function pluginExists(string $group): bool
                {
                    $query = $this->query()
                        ->select('COUNT(*)')
                        ->from($this->db->quoteName('#__extensions'))
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('pufferfish'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote($group));

                    return (int) $this->db->setQuery($query)->loadResult() > 0;
                }

                private function enable(string $group): void
                {
                    $query = $this->query()
                        ->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('enabled') . ' = 1')
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('pufferfish'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote($group));

                    $this->db->setQuery($query)->execute();
                }

                /** On a first install, sit one place after Chaos Filet when it is installed. The plugin works in either order. */
                private function placeAfterFilet(): void
                {
                    $query = $this->query()
                        ->select($this->db->quoteName('ordering'))
                        ->from($this->db->quoteName('#__extensions'))
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('chaosfilet'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote('content'));

                    $filet = $this->db->setQuery($query)->loadResult();

                    if ($filet === null || $filet === false) {
                        return;
                    }

                    $update = $this->query()
                        ->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('ordering') . ' = ' . ((int) $filet + 1))
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('pufferfish'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote('content'));

                    $this->db->setQuery($update)->execute();
                }

                /** 0.13.0: the Chaos look became Clean Chaos. A saved settings value of chaos would show as the first choice in the form, so it is renamed here. */
                private function renameChaosLook(): void
                {
                    $query = $this->query()
                        ->select($this->db->quoteName(['extension_id', 'params']))
                        ->from($this->db->quoteName('#__extensions'))
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('pufferfish'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote('content'));

                    $row = $this->db->setQuery($query)->loadObject();

                    if (!$row) {
                        return;
                    }

                    $params  = json_decode((string) $row->params, true);
                    $changed = false;

                    if (!\is_array($params)) {
                        return;
                    }

                    foreach (['look', 'tabs_look', 'tip_look'] as $key) {
                        if (isset($params[$key]) && \in_array($params[$key], ['chaos', 'chaotic'], true)) {
                            $params[$key] = 'cleanchaos';
                            $changed      = true;
                        }
                    }

                    if (!$changed) {
                        return;
                    }

                    $update = $this->query()
                        ->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('params') . ' = ' . $this->db->quote(json_encode($params)))
                        ->where($this->db->quoteName('extension_id') . ' = ' . (int) $row->extension_id);

                    $this->db->setQuery($update)->execute();
                }

                private function query()
                {
                    return method_exists($this->db, 'createQuery') ? $this->db->createQuery() : $this->db->getQuery(true);
                }
            }
        );
    }
};
